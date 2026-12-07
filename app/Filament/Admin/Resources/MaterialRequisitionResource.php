<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MaterialRequisitionResource\Pages;
use App\Models\MaterialRequisition;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Support\RawJs;
class MaterialRequisitionResource extends Resource
{
    protected static ?string $model = MaterialRequisition::class;
    protected static ?int $navigationSort = 11;
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    public static function parseNumber($value): float
    {
        if (blank($value)) return 0.0;
        $val = (string) $value;

        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $val)) {
            return (float) $val;
        }

        $val = str_replace('.', '', $val);
        $val = str_replace(',', '.', $val);
        return (float) $val;
    }

    /**
     * Qty permintaan material wajib BILANGAN BULAT.
     *
     * Keputusan Owner, 5 September 2026: "material itu gak ada qty
     * koma-komaan", dipertegas 6 September: "barang pasti seperti plastik
     * karton dan lain-lain". Barangnya memang dihitung per lembar, per pcs,
     * per roll -- tidak ada setengah karton.
     *
     * Ditolak, bukan dibulatkan diam-diam. Kalau koma dibiarkan lewat lalu
     * basis datanya yang membulatkan, yang mengetik tidak pernah tahu
     * angkanya berubah.
     *
     * Bentuknya metode tersendiri supaya bisa DIJALANKAN di uji, bukan
     * ditulis ulang di sana. Aturan yang disalin ke tempat kedua selalu
     * berakhir berbeda dari yang pertama.
     */
    public static function aturanQtyBulat(): \Closure
    {
        return function (string $attribute, $value, \Closure $fail): void {
            $qty = self::parseNumber($value);

            if ($qty <= 0) {
                $fail(__('Qty is required and cannot be zero.'));

                return;
            }

            if (fmod($qty, 1.0) !== 0.0) {
                $fail(__('Qty must be a whole number.'));
            }
        };
    }

    /** Isi satu satuan beli dalam pcs (`content_per_unit`); 1 bila tidak diketahui. */
    public static function isiPerSatuan($materialId): int
    {
        if (blank($materialId)) {
            return 1;
        }

        return max(1, (int) (\App\Models\Material::find($materialId)?->content_per_unit ?? 1));
    }

    /** Pilihan "isi per pcs" hanya masuk akal bila satu satuan beli berisi lebih dari 1 pcs. */
    public static function bisaPerPcs($materialId): bool
    {
        return self::isiPerSatuan($materialId) > 1;
    }

    /**
     * Jumlah pcs wajib habis dibagi isi per satuan beli (keputusan Ayah,
     * 7 Desember 2026): stok, GR, dan hutang tetap di satuan beli dan tidak
     * mengenal setengah ikat.
     */
    public static function aturanKelipatanIsi(Forms\Get $get): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) use ($get): void {
            if ($get('order_unit') !== 'pcs') {
                return;
            }

            $isi = self::isiPerSatuan($get('material_id'));
            $pcs = (int) self::parseNumber($value);

            if ($isi > 1 && $pcs > 0 && $pcs % $isi !== 0) {
                $fail(__('Pcs must be a multiple of :content (one :unit).', [
                    'content' => $isi,
                    'unit' => \App\Models\Material::find($get('material_id'))?->unit?->name ?? '',
                ]));
            }
        };
    }

    /**
     * Isi form -> kolom baris request. Satu tempat untuk keempat halaman
     * (buat, ubah, review, approve finance).
     *
     * Baris per pcs disimpan dalam SATUAN BELI (qty = pcs / isi, harga =
     * harga pcs x isi; subtotalnya sama persis), plus pcs-nya untuk tampilan
     * dan cetak PO.
     */
    public static function itemAttributes(array $item): array
    {
        $qty = self::parseNumber($item['qty'] ?? 0);
        $price = self::parseNumber($item['price'] ?? 0);
        $isi = self::isiPerSatuan($item['material_id'] ?? null);
        $perPcs = ($item['order_unit'] ?? null) === 'pcs' && $isi > 1;

        return [
            'material_id' => $item['material_id'],
            'qty' => $perPcs ? intdiv((int) $qty, $isi) : $qty,
            'price' => $perPcs ? $price * $isi : $price,
            'subtotal' => $qty * $price,
            'note' => $item['note'] ?? null,
            'pcs_qty' => $perPcs ? (int) $qty : null,
            'pcs_price' => $perPcs ? $price : null,
        ];
    }

    /** Baris request -> isi form, menampilkan kembali apa yang diketik (pcs atau satuan beli). */
    public static function itemFormState(\App\Models\MaterialRequisitionItem $item, bool $berformat = true): array
    {
        $perPcs = $item->dipesanPerPcs();
        $qty = $perPcs ? (int) $item->pcs_qty : (float) $item->qty;
        $price = $perPcs ? (float) $item->pcs_price : (float) $item->price;
        $fmt = fn (float $n): string => number_format($n, 0, ',', '.');

        return [
            'material_id' => $item->material_id,
            'order_unit' => $perPcs ? 'pcs' : 'unit',
            'qty' => $berformat ? $fmt($qty) : $qty,
            'price' => $berformat ? $fmt($price) : $price,
            'item_total' => $berformat ? $fmt($qty * $price) : $qty * $price,
            'note' => $item->note,
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(fn() => __('Header Information'))
                    ->schema([
                        Forms\Components\DatePicker::make('due_date')
                            ->label(fn() => __('Due Date'))
                            ->required()
                            ->default(now())
                            ->disabled(fn($record) => $record && $record->status !== 'Requested')
                            ->columnSpan(['default' => 1, 'lg' => 6]),

                        // Supplier nonaktif dikeluarkan dari daftar pilihan --
                        // sebelumnya toggle "Active/Non-Aktif" di
                        // SupplierResource tidak berfungsi sebagai dinding
                        // penahan seperti dijanjikan dokumentasi modul.
                        \App\Filament\Support\MasterSelect::supplier('supplier_id')
                            ->label(fn() => __('Supplier'))
                            ->required()
                            ->live()
                            ->columnSpan(['default' => 1, 'lg' => 6]),

                        Forms\Components\Textarea::make('note')
                            ->label(fn() => __('Note'))
                            ->columnSpan(['default' => 1, 'lg' => 12]),

                        Forms\Components\Hidden::make('user_id')->default(fn() => Auth::id()),
                        Forms\Components\Hidden::make('total_amount'),
                        Forms\Components\Hidden::make('tax_amount')->default(0),
                    ])->columns(12),

                Forms\Components\Section::make(fn() => __('Item Details'))
                    // Pemisah ribuan hidup saat mengetik.
                    //
                    // Listener sengaja dipasang di Section ini, BUKAN di tiap input
                    // di dalam baris Repeater. Alpine jadi tidak pernah menempel ke
                    // elemen baris, sehingga saat sebuah baris dihapus tidak ada yang
                    // perlu di-teardown dan bug "baris zombie" tidak pernah terjadi.
                    // Pola yang sama sudah lama dipakai di modul Sales Order dan
                    // Request Beef.
                    ->extraAttributes([
                        // Papan ketik angka sebagian perangkat mengeluarkan '.' sebagai
                        // tombol desimal, sementara pemformat di bawah hanya menerima ','.
                        // Tanpa ini, mengetik 300.5 di HP tersebut menjadi 3005.
                        // Titik yang diketik pengguna diubah menjadi koma di sini, supaya
                        // pemformat cukup mengenal satu bentuk desimal saja.
                        'x-on:keydown' => '
                            (function (e) {
                                let target = e.target;
                                if (!target || !target.classList.contains("qty-input")) return;
                                if (e.key !== "." && e.key !== ",") return;

                                e.preventDefault();
                                if (target.value.includes(",")) return;

                                let start = target.selectionStart;
                                let end = target.selectionEnd;
                                target.value = target.value.slice(0, start) + "," + target.value.slice(end);
                                target.setSelectionRange(start + 1, start + 1);
                                target.dispatchEvent(new Event("input", { bubbles: true }));
                            })(event)
                        ',
                        'x-on:input' => '
                            (function (e) {
                                let target = e.target;
                                if (!target) return;

                                let isQty = target.classList.contains("qty-input");
                                let isPrice = target.classList.contains("price-input");
                                if (!isQty && !isPrice) return;

                                let raw = target.value;
                                let cleaned = raw.replace(/[^0-9,]/g, "");
                                let parts = cleaned.split(",");
                                let intPart = parts.shift().replace(/^0+(?=\d)/, "");
                                let decPart = parts.length ? parts.join("").slice(0, 2) : null;

                                let formatted = "";
                                if (intPart !== "") {
                                    formatted = new Intl.NumberFormat("de-DE").format(parseInt(intPart, 10));
                                }
                                if (decPart !== null) {
                                    formatted = (formatted === "" ? "0" : formatted) + "," + decPart;
                                }

                                if (target.value === formatted) return;

                                let selectionStart = target.selectionStart;
                                let originalLength = target.value.length;
                                target.value = formatted;
                                let diff = formatted.length - originalLength;
                                target.setSelectionRange(selectionStart + diff, selectionStart + diff);
                                target.dispatchEvent(new Event("input", { bubbles: true }));
                            })(event)
                        ',
                    ])
                    ->schema([
                        // Clean Repeater Header UI
                        Forms\Components\Grid::make(12)
                            ->schema([
                                Forms\Components\Placeholder::make('col_material')
                                    ->label(fn() => __('Material'))
                                    ->columnSpan(['default' => 1, 'lg' => fn ($livewire) => ($livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord) ? 4 : 3]),
                                Forms\Components\Placeholder::make('col_order_unit')
                                    ->label(fn() => __('Fill per'))
                                    ->columnSpan(['default' => 1, 'lg' => 1]),
                                Forms\Components\Placeholder::make('col_qty')
                                    ->label(fn() => __('Qty'))
                                    ->columnSpan(['default' => 1, 'lg' => 2]),
                                Forms\Components\Placeholder::make('col_price')
                                    ->label(fn() => __('Price'))
                                    ->columnSpan(['default' => 1, 'lg' => 2]),
                                Forms\Components\Placeholder::make('col_item_total')
                                    ->label(fn() => __('Subtotal'))
                                    ->columnSpan(['default' => 1, 'lg' => 2])
                                    ->hidden(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord),
                                Forms\Components\Placeholder::make('col_note')
                                    ->label(fn() => __('Notes'))
                                    ->columnSpan(['default' => 1, 'lg' => fn ($livewire) => ($livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord) ? 3 : 2]),
                            ])
                            ->extraAttributes(['class' => 'hidden lg:grid']),

                        Forms\Components\Repeater::make('items')
                            ->hiddenLabel()
                            // Request tanpa item tidak boleh tersimpan (temuan pelatihan 28 Oktober 2026): halaman
                            // membuang baris kosong SEBELUM validasi, jadi form yang hanya berisi baris kosong lolos.
                            ->required()
                            ->minItems(1)
                            ->validationMessages([
                                'required' => __('Add at least one item.'),
                                'min' => __('Add at least one item.'),
                            ])
                            ->reorderableWithDragAndDrop(false)
                            ->schema([
                                \App\Filament\Support\MasterSelect::material('material_id')
                                    ->required()
                                    ->hiddenLabel()
                                    ->placeholder(fn() => __('Pick a material...'))
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->distinct()
                                    ->validationMessages(['distinct' => __('This item is already in the list.')])
                                    ->columnSpan(['default' => 1, 'lg' => fn ($livewire) => ($livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord) ? 4 : 3])
                                    ->live(),

                                // Isi per satuan beli (IKAT/BOX) atau per PCS -- Ayah, 7 Desember 2026.
                                Forms\Components\Select::make('order_unit')
                                    ->hiddenLabel()
                                    ->options(fn (Forms\Get $get): array => [
                                        'unit' => \App\Models\Material::find($get('material_id'))?->unit?->name ?? __('Unit'),
                                        'pcs' => 'PCS',
                                    ])
                                    ->default('unit')
                                    ->selectablePlaceholder(false)
                                    ->live()
                                    ->visible(fn (Forms\Get $get): bool => self::bisaPerPcs($get('material_id')))
                                    ->columnSpan(['default' => 1, 'lg' => 1]),

                                Forms\Components\TextInput::make('qty')
                                    ->required()
                                    ->rules([fn (): \Closure => self::aturanQtyBulat(), fn (Forms\Get $get): \Closure => self::aturanKelipatanIsi($get)])
                                    ->live(onBlur: true)
                                    ->helperText(function (Forms\Get $get): ?string {
                                        if ($get('order_unit') !== 'pcs' || ! self::bisaPerPcs($get('material_id'))) {
                                            return null;
                                        }

                                        $isi = self::isiPerSatuan($get('material_id'));
                                        $pcs = (int) self::parseNumber($get('qty'));
                                        $satuan = \App\Models\Material::find($get('material_id'))?->unit?->name ?? '';

                                        return $pcs > 0 && $pcs % $isi === 0
                                            ? '= '.number_format(intdiv($pcs, $isi), 0, ',', '.').' '.$satuan
                                            : __('1 :unit = :content pcs', ['unit' => $satuan, 'content' => $isi]);
                                    })
                                    ->hiddenLabel()
                                    ->placeholder(fn() => __('Qty'))
                                    ->default(0)
                                    ->suffix(function (Forms\Get $get) {
                                        if ($get('order_unit') === 'pcs' && self::bisaPerPcs($get('material_id'))) {
                                            return 'PCS';
                                        }
                                        if ($get('material_id')) {
                                            return \App\Models\Material::find($get('material_id'))?->unit?->name;
                                        }
                                        return null;
                                    })
                                    // Masking numerik bawaan Filament SENGAJA dilepas dari field ini.
                                    // Field itu jadi <input type="number">, yang menolak pemisah
                                    // ribuan sehingga tampil kosong.
                                    ->extraInputAttributes(['x-on:focus' => '$el.select()', 'class' => 'qty-input text-right', 'inputmode' => 'numeric', 'x-on:keydown.enter.prevent' => 'let inputs = Array.from(document.querySelectorAll(".qty-input")); let idx = inputs.indexOf($el); if(idx !== -1 && idx + 1 < inputs.length) { inputs[idx + 1].focus(); }'])
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                Forms\Components\TextInput::make('price')
                                    ->hiddenLabel()
                                    ->placeholder(fn() => __('Price'))
                                    ->prefix('Rp')
                                    ->suffix(fn (Forms\Get $get): ?string => $get('order_unit') === 'pcs' && self::bisaPerPcs($get('material_id')) ? '/pcs' : null)
                                    ->default(0)
                                    ->extraInputAttributes(['x-on:focus' => '$el.select()', 'class' => 'price-input text-right', 'inputmode' => 'numeric', 'x-on:keydown.enter.prevent' => 'let inputs = Array.from(document.querySelectorAll(".price-input")); let idx = inputs.indexOf($el); if(idx !== -1 && idx + 1 < inputs.length) { inputs[idx + 1].focus(); }'])
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                Forms\Components\TextInput::make('item_total')
                                    ->hiddenLabel()
                                    ->placeholder(fn() => __('Subtotal'))
                                    ->prefix('Rp')
                                    ->readOnly()
                                    ->extraInputAttributes(['class' => 'text-right'])
                                    ->hidden(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord)
                                    ->afterStateHydrated(function ($component, $get) {
                                        $qty = self::parseNumber($get('qty'));
                                        $price = self::parseNumber($get('price'));
                                        $component->state(number_format($qty * $price, 0, ',', '.'));
                                    })
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                Forms\Components\TextInput::make('note')
                                    ->hiddenLabel()
                                    ->placeholder(fn() => __('Notes'))
                                    ->extraInputAttributes(['class' => 'note-input', 'x-on:keydown.enter.prevent' => 'let inputs = Array.from(document.querySelectorAll(".note-input")); let idx = inputs.indexOf($el); if(idx !== -1 && idx + 1 < inputs.length) { inputs[idx + 1].focus(); }'])
                                    ->columnSpan(['default' => 1, 'lg' => fn ($livewire) => ($livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord) ? 3 : 2]),
                            ])
                            ->columns(12),
                    ]),

                Forms\Components\Section::make(fn() => __('Summary'))
                    ->hidden(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord || $livewire instanceof \Filament\Resources\Pages\EditRecord)
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Placeholder::make('subtotal_display')
                                    ->label(fn() => __('Subtotal'))
                                    ->content(function ($get) {
                                        $items = $get('items') ?? [];
                                        $total = 0;
                                        foreach ($items as $item) {
                                            $total += self::parseNumber($item['qty'] ?? 0) * self::parseNumber($item['price'] ?? 0);
                                        }
                                        return 'Rp ' . number_format($total, 0, ',', '.');
                                    }),

                                Forms\Components\Placeholder::make('tax_display')
                                    ->label(fn() => __('Tax / PPN (11%)'))
                                    ->content(function ($get) {
                                        $supplierId = $get('supplier_id');
                                        $supplier = \App\Models\Supplier::find($supplierId);
                                        if (! $supplier?->isPkp()) return 'Rp 0 (Non-PKP)';

                                        $items = $get('items') ?? [];
                                        $total = 0;
                                        foreach ($items as $item) {
                                            $total += self::parseNumber($item['qty'] ?? 0) * self::parseNumber($item['price'] ?? 0);
                                        }

                                        return 'Rp ' . number_format($supplier->ppnAtas($total), 0, ',', '.');
                                    }),

                                Forms\Components\Placeholder::make('grand_total_display')
                                    ->label(fn() => __('Grand Total'))
                                    ->content(function ($get) {
                                        $supplierId = $get('supplier_id');
                                        $supplier = \App\Models\Supplier::find($supplierId);
                                        $items = $get('items') ?? [];
                                        $total = 0;
                                        foreach ($items as $item) {
                                            $total += self::parseNumber($item['qty'] ?? 0) * self::parseNumber($item['price'] ?? 0);
                                        }

                                        $grandTotal = $total + ($supplier?->ppnAtas($total) ?? 0);

                                        return 'Rp ' . number_format($grandTotal, 0, ',', '.');
                                    })
                                    ->extraAttributes(['class' => 'font-bold text-lg text-primary-600']),
                            ])
                            ->columnSpan(['default' => 1, 'lg' => 12]),
                    ])->columns(12),

                Forms\Components\Section::make(fn() => __('Rejection Info'))
                    ->description(__('Why this request was rejected or sent back for revision.'))
                    ->aside()
                    ->schema([
                        Forms\Components\Placeholder::make('reject_note')
                            ->label(fn() => __('Reason'))
                            ->content(fn($record) => $record ? $record->reject_note : '-')
                            ->extraAttributes(['class' => 'text-danger-600 font-bold px-4 py-3 bg-danger-50 border border-danger-300 rounded-lg']),
                    ])
                    ->visible(fn($record) => $record && in_array($record->status, ['Rejected', 'Returned to Purchasing']))
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->recordAction(null)
            ->recordUrl(function ($record) {
                $user = auth()->user();

                // Pemohon selalu boleh membuka dokumennya sendiri, apa pun statusnya.
                // Sebelum ini baris berstatus Rejected tidak bisa diklik sama sekali oleh pemohon.
                $canView = $user->isProgrammer()
                    || $record->user_id === $user->id
                    || $user->hasPermission('review_material_requisitions')
                    || $user->hasPermission('approve_material_requisitions')
                    || in_array($record->status, ['Pending Finance', 'Returned to Purchasing', 'PO Created']);

                return $canView ? static::getUrl('view', ['record' => $record]) : null;
            })
            ->columns([
                Tables\Columns\TextColumn::make('document_number')
                    ->label(fn() => __('No.'))
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(fn() => __('Request Date'))
                    ->date('d-M-Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label(fn() => __('Requester')),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label(fn() => __('Supplier')),

                Tables\Columns\TextColumn::make('note')
                    ->label(fn() => __('Note'))
                    ->limit(50)
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Requested' => 'gray',
                        'Pending Finance' => 'warning',
                        'Returned to Purchasing' => 'danger',
                        'PO Created' => 'success',
                        'Rejected' => 'danger',
                        default => 'info',
                    }),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label(fn() => __('From Date'))
                            ->default(now()->startOfMonth()),
                        Forms\Components\DatePicker::make('created_until')
                            ->label(fn() => __('Until Date'))
                            ->default(now()),
                    ])
                    // Request yang masih menunggu tindakan (review, persetujuan Finance, atau kembali ke Purchasing) SELALU
                    // tampil, juga yang dibuat di bulan lain; filter tanggal hanya menyaring yang sudah selesai (Owner,
                    // 3 November 2026: yang menggantung di bulan lalu tidak terlihat oleh reviewer/approver).
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        if (empty($data['created_from']) && empty($data['created_until'])) {
                            return $query;
                        }

                        return $query->where(fn ($q) => $q
                            ->whereIn('status', ['Requested', 'Pending Finance', 'Returned to Purchasing'])
                            ->orWhere(fn ($q) => $q
                                ->when($data['created_from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                                ->when($data['created_until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date))));
                    }),
                \App\Filament\Support\MasterSelect::filter(
                    Tables\Filters\SelectFilter::make('supplier_id')
                        ->label(fn() => __('Supplier')),
                    \App\Models\Supplier::class,
                ),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label(fn() => __('Requester'))
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'Requested' => 'Requested',
                        'Pending Finance' => 'Pending Finance',
                        'Returned to Purchasing' => 'Returned to Purchasing',
                        'PO Created' => 'PO Created',
                        'Rejected' => 'Rejected',
                    ]),
            ])
            ->headerActions([
                \Filament\Tables\Actions\Action::make('detail')
                    ->label(fn() => __('Detail'))
                    ->icon('heroicon-o-list-bullet')
                    ->color('info')
                    ->url(fn() => static::getUrl('detail-list')),
            ])
            ->actions([
                // Clean UI: Actions moved to View Page
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterialRequisitions::route('/'),
            'create' => Pages\CreateMaterialRequisition::route('/create'),
            'detail-list' => Pages\ListMaterialRequisitionDetails::route('/detail-list'),
            'view' => Pages\ViewMaterialRequisition::route('/{record}'),
            'review' => Pages\ReviewMaterialRequisition::route('/{record}/review'),
            'approve-finance' => Pages\ApproveFinanceMaterialRequisition::route('/{record}/finance-approval'),
            'edit' => Pages\EditMaterialRequisition::route('/{record}/edit'),
        ];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('REQUEST');
    }

    public static function getModelLabel(): string
    {
        return __('Material Request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Material Requests');
    }

    public static function getNavigationLabel(): string
    {
        return __('Material Requests');
    }
}
