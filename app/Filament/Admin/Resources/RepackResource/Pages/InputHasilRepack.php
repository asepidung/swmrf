<?php

namespace App\Filament\Admin\Resources\RepackResource\Pages;

use App\Filament\Admin\Resources\RepackResource;
use App\Models\Repack;
use App\Models\RepackResult;
use App\Models\BeefStock;
use App\Models\BeefStockMovement;
use App\Models\Product;
use App\Models\Grade;
use App\Support\BarcodeUsage;
use Filament\Resources\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Contracts\HasTable;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Forms;
use Filament\Tables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Filament\Support\Enums\MaxWidth;
use Filament\Notifications\Notification;
use Carbon\Carbon;

class InputHasilRepack extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;
    use \App\Filament\Concerns\ConfirmsAbnormalLabelWeight;

    protected static string $resource = RepackResource::class;

    protected static string $view = 'filament.resources.repack-resource.pages.input-hasil-repack';

    /**
     * Halaman ini MENCIPTAKAN STOK HASIL (BeefStock baru) -- satu-satunya
     * gerbang sebelumnya `view_repacks` (via `canViewAny()` Resource).
     * Sekelas persis dengan LabelingBoning sebelum diperbaiki.
     */
    public static function canAccess(array $parameters = []): bool
    {
        return auth()->user()?->isProgrammer()
            || (auth()->user()?->hasPermission('edit_repacks') ?? false);
    }

    public function getMaxContentWidth(): MaxWidth | string | null
    {
        return MaxWidth::Full;
    }

    public function getHeading(): string
    {
        return '';
    }

    public Repack $record;
    public ?array $data = [];

    public function mount(Repack $record): void
    {
        $this->record = $record;

        $defaultPackDate = now()->format('Y-m-d');
        $defaultGrade = 1;

        /* Inisialisasi nilai awal untuk form */
        $this->form->fill([
            'origin' => session('last_origin_' . $this->record->id, '2'),
            'warehouse_id' => session('last_warehouse_' . $this->record->id, 1),
            'pack_date' => $defaultPackDate,
            'grade_id' => $defaultGrade,
            'ph_level' => session('last_ph_' . $this->record->id),
            'show_exp' => session('show_exp_session', false),
            'exp_date' => Carbon::parse($defaultPackDate)->addMonths(3)->format('Y-m-d'),
        ]);
    }

    /* Menghitung tanggal kedaluwarsa berdasarkan grade_id */
    /**
     * Aturannya satu rumah: `ShelfLife`.
     *
     * Sebelumnya berkas ini memuat salinannya sendiri, dan keempat salinan di
     * aplikasi ini tidak sama isinya -- satu karton grade A bisa mendapat
     * tanggal kedaluwarsa berbeda semata karena pintu mana yang dilewatinya.
     *
     * Dipertahankan sebagai pembungkus tipis karena namanya sudah dipanggil
     * dari beberapa berkas, termasuk lintas modul.
     */
    public static function calculateExpiry($packDate, $gradeId, callable $set)
    {
        \App\Support\ShelfLife::fill($packDate, $gradeId, $set);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Select::make('warehouse_id')
                            ->hiddenLabel()
                            ->placeholder(__('Warehouse'))
                            ->options(\App\Models\Warehouse::where('is_active', true)->pluck('name', 'id'))
                            ->required()
                            ->extraAttributes(['tabindex' => '-1'])
                            ->extraInputAttributes(['tabindex' => '-1']),

                        Forms\Components\Select::make('origin')
                            ->hiddenLabel()
                            ->placeholder(__('Pick the repack it came from'))
                            ->options([
                                '2' => 'Repack Stock',
                                '3' => 'Repack Import',
                                '4' => 'Repack Return',
                                '5' => 'Repack Trading',
                            ])
                            ->in(['2', '3', '4', '5'])
                            ->required()
                            ->extraAttributes(['tabindex' => '-1'])
                            ->extraInputAttributes(['tabindex' => '-1']),

                        \App\Filament\Support\MasterSelect::product('product_id')
                            ->hiddenLabel()
                            ->placeholder(__('Product'))
                            ->required()
                            ->autofocus()
                            ->extraAttributes(['class' => 'product-select-container', 'tabindex' => '1'])
                            ->extraInputAttributes(['tabindex' => '1']),

                        Forms\Components\Select::make('grade_id')
                            ->hiddenLabel()
                            ->placeholder(__('Grade'))
                            ->options(Grade::where('is_active', true)->pluck('name', 'id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn($state, callable $set, callable $get) => self::calculateExpiry($get('pack_date'), $state, $set))
                            ->extraAttributes(['tabindex' => '3'])
                            ->extraInputAttributes(['tabindex' => '3']),

                        Forms\Components\DatePicker::make('pack_date')
                            ->hiddenLabel()
                            ->placeholder(__('Pack Date'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn($state, callable $set, callable $get) => self::calculateExpiry($state, $get('grade_id'), $set))
                            ->extraAttributes(['tabindex' => '-1'])
                            ->extraInputAttributes(['tabindex' => '-1']),

                        Forms\Components\Hidden::make('exp_date'),

                        Forms\Components\Checkbox::make('show_exp')
                            ->label(__('Show the expiry date on the label?'))
                            ->default(false)
                            ->dehydrated(false)
                            ->extraAttributes(['tabindex' => '-1']),

                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('qty_pcs_combined')
                                ->hiddenLabel()
                                ->placeholder(__('Weight/Pcs (e.g. 22.5/8)'))
                                ->required()
                                ->extraInputAttributes([
                                    'id' => 'qty_input_field',
                                    'tabindex' => '2',
                                    'class' => 'text-2xl font-black text-center text-primary-600',
                                    'oninput' => "this.value = this.value.replace(/,/g, '.');",
                                    'onkeydown' => "if(event.key === 'Enter') { event.preventDefault(); document.getElementById('submit_btn_label').click(); }"
                                ]),

                            Forms\Components\TextInput::make('ph_level')
                                ->hiddenLabel()
                                /*
                                 * Tanpa komponen angka bawaan. Rentang pH cuma
                                 * 5,4-5,7 dengan langkah 0,1, jadi satu
                                 * sentuhan panah menggeser nilainya tanpa
                                 * terasa -- dan pH ikut masuk ke barcode 26
                                 * karakter, sehingga digit yang salah berarti
                                 * barcode yang salah arti. Sama seperti di
                                 * Boning.
                                 */
                                ->extraInputAttributes(['inputmode' => 'decimal'])
                                ->rules(['numeric', 'min:5.4', 'max:5.7'])
                                ->validationMessages([
                                    'min' => __('pH must be between :min and :max.', ['min' => '5.4', 'max' => '5.7']),
                                    'max' => __('pH must be between :min and :max.', ['min' => '5.4', 'max' => '5.7']),
                                ])
                                ->placeholder(__('PH (5.4 - 5.7)'))
                                ->extraInputAttributes([
                                    'tabindex' => '4',
                                    'onkeydown' => "if(event.key === ','){ event.preventDefault(); this.value = this.value + '.'; } else if(event.key === 'Enter'){ event.preventDefault(); document.getElementById('submit_btn_label').click(); }"
                                ]),
                        ]),
                    ])->columns(1)
            ])
            ->disabled(fn () => $this->record->kunci == 1)
            ->statePath('data');
    }

    /** Cari menurut barcode, nama barang, atau qty (Kg). */
    protected function applyGlobalSearchToTableQuery(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return \App\Filament\Support\CariBarang::terapkan($query, (string) $this->getTableSearch());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(RepackResult::query()->where('repack_id', $this->record->id))
            ->searchPlaceholder(__('Barcode, product, or qty'))
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50]) // tanpa 'semua': layar ini dirender ulang tiap scan/cetak, ratusan baris membuatnya lambat (boning, Desember 2026)
            ->columns([
                Tables\Columns\TextColumn::make('barcode')
                    ->label(__('Barcode'))
                    ->weight('bold')
                    ->size('sm')
                    ->alignCenter()
                    ->searchable(),

                Tables\Columns\TextColumn::make('product.name')
                    ->label(__('Product'))
                    ->size('sm')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable()
                    ->url(fn($record) => route('repack.label', ['id' => $record->id, 'show_exp' => 1]))
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('weight')
                    ->label(__('Qty'))
                    ->size('sm')
                    ->alignCenter()
                    ->formatStateUsing(fn($state) => number_format((float) $state, 2, '.', '')),

                Tables\Columns\TextColumn::make('grade.name')->formatStateUsing(fn ($state) => \App\Models\Grade::initial($state))
                    ->label(__('Grade'))
                    ->alignCenter()
                    ->badge()
                    ->color(fn($state) => str_contains(strtolower($state), 'chill') ? 'info' : 'danger'),

                Tables\Columns\TextColumn::make('qty_pcs')
                    ->label(__('Pcs'))
                    ->size('sm')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Time'))
                    ->time('H:i:s')
                    ->size('sm')
                    ->alignCenter(),
            ])
            ->actions([
                Tables\Actions\Action::make('repack_status')
                    ->label('R')
                    ->color('warning')
                    ->tooltip(__('This item is already a repack input'))
                    ->visible(fn (RepackResult $record) => in_array('R', BarcodeUsage::marks($record->barcode), true))
                    ->disabled(),
                Tables\Actions\Action::make('tally_status')
                    ->label('T')
                    ->color('info')
                    ->tooltip(__('This item is already on a tally'))
                    ->visible(fn (RepackResult $record) => in_array('T', BarcodeUsage::marks($record->barcode), true))
                    ->disabled(),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip(__('Delete data'))
                    ->requiresConfirmation()
                    ->hidden(fn (RepackResult $record) => $this->record->kunci == 1 || BarcodeUsage::marks($record->barcode) !== [])
                    ->action(function ($record, $livewire) {
                        try {
                            DB::transaction(function () use ($record) {
                                $repackKini = \App\Models\Repack::whereKey($record->repack_id)->lockForUpdate()->first();
                                if (! $repackKini || $repackKini->kunci) {
                                    throw new \RuntimeException('Repack is locked.');
                                }

                                /* Pengaman ganda: barang yang sudah jadi bahan repack atau masuk tally tidak boleh dibatalkan */
                                if (BarcodeUsage::marks($record->barcode) !== []) {
                                    throw new \RuntimeException('Barcode already used downstream.');
                                }

                                /* 1. Mencatat pengurangan stok dari hasil produksi yang dibatalkan */
                                BeefStockMovement::create([
                                    'product_id' => $record->product_id,
                                    'warehouse_id' => $record->warehouse_id ?? 1,
                                    'condition' => $record->grade_id,
                                    'barcode' => $record->barcode,
                                    'transaction_type' => 'VOID_IN_REPACK',
                                    'reference_document' => $record->repack->doc_no ?? 'DELETED',
                                    'weight_in' => -$record->weight, // Nilai minus karena batal masuk
                                    'pcs_in' => -$record->qty_pcs, // Nilai minus karena batal masuk
                                    'created_by' => Auth::id(),
                                ]);

                                /* 2. Menghapus data stok hasil dari gudang dan rekaman hasil produksi */
                                \App\Services\WarehouseFreezeService::check(); // pembekuan opname tidak lewat hapus massal lewat query (FZ-01)
                                BeefStock::where('barcode', $record->barcode)->get()->each->delete(); // FZ-01: lewat model supaya pembekuan opname berlaku
                                $record->delete();
                            });
                        } catch (\Throwable $e) {
                            // Sebelumnya tidak ada try/catch sama sekali di
                            // sini.
                            report($e);
                            Notification::make('scan-toast')
                                ->title(__('Failed'))
                                ->body(__('This item could not be voided. It may have already been removed.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make('scan-toast')
                            ->title(__('The output has been deleted'))
                            ->success()
                            ->send();

                        /* Memanggil event livewire untuk memfokuskan kembali inputan */
                        $livewire->dispatch('refreshTable');
                    }),
            ]);
    }

    public function create(bool $confirmed = false): void
    {
        if ($this->record->kunci == 1) {
            Notification::make('scan-toast')
                ->title(__('Failed'))
                ->body(__('This repack is locked.'))
                ->danger()
                ->send();
            return;
        }

        $showExp = $this->data['show_exp'] ?? false;
        $formData = $this->form->getState();

        /* Menyimpan state form ke session */
        session(['show_exp_session' => $showExp]);
        session(['last_origin_' . $this->record->id => $formData['origin']]);
        session(['last_warehouse_' . $this->record->id => $formData['warehouse_id']]);

        if (isset($formData['ph_level'])) {
            session(['last_ph_' . $this->record->id => $formData['ph_level']]);
        }

        $combinedInput = $formData['qty_pcs_combined'];
        $parts = explode('/', $combinedInput);
        $weight = (float) trim($parts[0]);
        $pcs = isset($parts[1]) && trim($parts[1]) !== '' ? (int) trim($parts[1]) : 1;

        // Berat nol atau negatif tidak boleh jadi hasil repack (audit pra-rilis 14 November 2026, L-05).
        if ($weight <= 0) {
            Notification::make('scan-toast')->title(__('That weight is not valid.'))->danger()->send();

            return;
        }

        // Berat di atas batas wajar produknya: konfirmasi dulu (#486).
        if ($this->abnormalLabelWeight($formData['product_id'] ?? null, $weight, $confirmed)) {
            return;
        }

        try {
            $insertedItem = DB::transaction(function () use ($formData, $weight, $pcs) {
                // Status kunci dibaca ULANG dengan baris terkunci (audit pra-rilis 14 November 2026, L-06),
                // sama seperti Repack::lock(): hasil tidak boleh menyelip sementara penilaian dihitung.
                $repackKini = \App\Models\Repack::whereKey($this->record->id)->lockForUpdate()->first();
                if (! $repackKini || $repackKini->kunci) {
                    throw new \Exception(__('This repack is already locked.'));
                }

                /* Proses pembuatan kode barcode */
                $origin = $formData['origin'];
                $dateStr = Carbon::parse($formData['pack_date'])->format('dmy');
                
                $product = Product::find($formData['product_id']);
                $productCode = $product->code ?? '000000';
                
                // standardise product code to length of 6 if shorter, otherwise leave as is
                if (strlen($productCode) > 6) {
                    $productCode = substr($productCode, 0, 6);
                } else {
                    $productCode = str_pad($productCode, 6, '0', STR_PAD_LEFT);
                }

                $gradeId = $formData['grade_id'];
                $weightStr = \App\Support\BarcodeSegments::weight($weight);
                $pcsStr = \App\Support\BarcodeSegments::pcs($pcs);
                $phStr = isset($formData['ph_level']) ? str_pad(round($formData['ph_level'] * 10), 2, '0', STR_PAD_LEFT) : '00';

                $prefix = $origin . $dateStr;
                // Urutannya satu rumah di `BarcodeSequence`. Bentuk lamanya
                // memakai panjang barcode sebagai penanda sah dan membaca
                // baris TERAKHIR menurut id, bukan urutan TERBESAR.
                //
                // BeefStock ikut dikunci di sini -- barcode-nya SAMA dengan
                // RepackResult (dibuat sepasang, baris di bawah), dan
                // `beef_stocks.barcode` yang punya unique index-nya, bukan
                // `repack_results.barcode` (tidak diindeks sama sekali).
                // Tanpa BeefStock ikut dikunci, dua scan bersamaan bisa
                // menghitung urutan yang sama dan baru ditangkap belakangan
                // sebagai tabrakan unique constraint.
                $counterStr = \App\Support\BarcodeSequence::nextPadded($prefix, [
                    RepackResult::withTrashed()->lockForUpdate(),
                    BeefStock::query()->lockForUpdate(),
                ]);

                $barcode = $origin . $dateStr . $productCode . $gradeId . $weightStr . $pcsStr . $phStr . $counterStr;

                /* Menyimpan data hasil repack */
                $item = RepackResult::create([
                    'repack_id' => $this->record->id,
                    'product_id' => $formData['product_id'],
                    'warehouse_id' => $formData['warehouse_id'],
                    'grade_id' => $formData['grade_id'],
                    'weight' => $weight,
                    'qty_pcs' => $pcs,
                    'ph_level' => $formData['ph_level'] ?? null,
                    'pack_date' => $formData['pack_date'],
                    'exp_date' => $formData['exp_date'],
                    'barcode' => $barcode,
                    'batch_no' => $this->record->doc_no,
                ]);

                /* Memasukkan barang hasil repack ke dalam stok */
                BeefStock::create([
                    'barcode' => $barcode,
                    'batch_no' => $this->record->doc_no,
                    'product_id' => $formData['product_id'],
                    'warehouse_id' => $formData['warehouse_id'],
                    'grade_id' => $formData['grade_id'],
                    'weight' => $weight,
                    'qty_pcs' => $pcs,
                    'ph_level' => $formData['ph_level'] ?? null,
                    'pack_date' => $formData['pack_date'],
                    'exp_date' => $formData['exp_date'],
                    'origin' => \App\Helpers\BarcodeHelper::getOrigin($barcode),
                    'status' => 'IN_STOCK',
                ]);

                /* Mencatat pergerakan stok masuk */
                BeefStockMovement::create([
                    'product_id' => $formData['product_id'],
                    'warehouse_id' => $formData['warehouse_id'],
                    'condition' => $formData['grade_id'],
                    'barcode' => $barcode,
                    'transaction_type' => 'IN_REPACK',
                    'reference_document' => $this->record->doc_no,
                    'weight_in' => $weight,
                    'pcs_in' => $pcs,
                    'created_by' => Auth::id(),
                ]);

                return $item;
            });

            Notification::make('scan-toast')->title(__('Successfully Added'))->success()->send();

            /* Mengembalikan state form setelah sukses input */
            $this->form->fill([
                'warehouse_id' => $formData['warehouse_id'],
                'origin' => $formData['origin'],
                'product_id' => $formData['product_id'],
                'grade_id' => $formData['grade_id'],
                'pack_date' => $formData['pack_date'],
                'exp_date' => $formData['exp_date'],
                'ph_level' => $formData['ph_level'] ?? null,
                'qty_pcs_combined' => null,
                'show_exp' => session('show_exp_session'),
            ]);

            $this->dispatch('refreshTable');

            if ($insertedItem) {
                // Memicu cetak label
                $printUrl = route('repack.label', [
                    'id' => $insertedItem->id,
                    'show_exp' => $showExp ? 1 : 0
                ]);
                // Label dikirim sebagai HTML ke halaman ini dan dicetak lewat iframe tersembunyi: tanpa tab baru dan tanpa
                // permintaan halaman kedua (keluhan kecepatan user, 2 November 2026). Url tetap dikirim sebagai cadangan.
                $this->dispatch(
                    'auto-print',
                    url: $printUrl,
                    htmls: [view('print.repack-label', ['item' => $insertedItem->load(['product', 'repack', 'grade']), 'showExp' => (bool) $showExp, 'embedded' => true])->render()],
                );
            }
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Dua scan bersamaan yang menghitung urutan barcode yang sama
            // (kombinasi produk/grade/tanggal/berat/pcs/pH yang sama persis)
            // sebelumnya sampai ke pengguna sebagai galat SQL mentah
            // ("SQLSTATE[23000]: ... Duplicate entry ..."). Sekarang
            // diberi tahu ramah -- kuncinya di atas menutup kasus umumnya,
            // ini jaring pengaman untuk sisa race yang genuinely butuh dua
            // proses bersamaan.
            report($e);
            Notification::make('scan-toast')
                ->title(__('Barcode collision, please try again'))
                ->body(__('Someone else just added an item with the exact same barcode sequence. Nothing was lost -- submit the form again.'))
                ->danger()
                ->send();
        } catch (\Exception $e) {
            if (app()->runningUnitTests()) {
                throw $e;
            }
            Notification::make('scan-toast')->title(__('Error!'))->body($e->getMessage())->danger()->send();
        }
    }
}
