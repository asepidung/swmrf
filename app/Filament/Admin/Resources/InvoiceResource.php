<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InvoiceResource\Pages;
use App\Models\Customer;
use App\Models\Invoice;
use App\Support\InvoiceTotals;
use App\Support\TrashedRecords;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function getNavigationGroup(): ?string
    {
        return __('FINANCE');
    }

    public static function getNavigationLabel(): string
    {
        return __('Invoices');
    }

    public static function getModelLabel(): string
    {
        return __('Invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Invoices');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Invoice Header'))
                    ->schema([
                        Forms\Components\Hidden::make('delivery_order_receipt_id')
                            ->default(fn () => request()->query('delivery_order_receipt_id')),
                        Forms\Components\Hidden::make('sales_order_id')
                            ->default(fn () => \App\Models\DeliveryOrderReceipt::find(request()->query('delivery_order_receipt_id'))?->sales_order_id),

                        \App\Filament\Support\MasterSelect::customer('customer_id', activeOnly: false)
                            ->label(__('Customer'))
                            ->required()
                            ->disabled()
                            ->dehydrated(true)
                            ->live()
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                            ->default(fn () => \App\Models\DeliveryOrderReceipt::find(request()->query('delivery_order_receipt_id'))?->customer_id),

                        Forms\Components\DatePicker::make('invoice_date')
                            ->label(__('Invoice Date'))
                            ->required()
                            ->default(now()),

                        Forms\Components\TextInput::make('po_number')
                            ->label(__('PO Number'))
                            ->maxLength(255)
                            ->default(fn () => \App\Models\DeliveryOrderReceipt::find(request()->query('delivery_order_receipt_id'))?->po_number),

                        Forms\Components\TextInput::make('delivery_order_number')
                            ->label(__('DO Number'))
                            ->maxLength(255)
                            ->default(fn () => \App\Models\DeliveryOrderReceipt::find(request()->query('delivery_order_receipt_id'))?->deliveryOrder?->delivery_order_number),

                        // Keputusan Owner, 7 September 2026: autofocus dipindah
                        // dari invoice_date (sudah terisi default(now()), dan
                        // tanggal bukan yang paling sering diketik ulang) ke
                        // sini -- pola yang sama dengan BoningResource.
                        Forms\Components\Textarea::make('note')
                            ->label(__('Note'))
                            ->autofocus()
                            ->columnSpanFull(),
                    ])->columns(4),

                Forms\Components\Section::make(__('Products List'))
                    ->schema([
                        // Baris judul kolom, hanya untuk layar lebar.
                        //
                        // Di layar sempit repeaternya menumpuk satu kolom, dan
                        // judul yang berjajar di atasnya kehilangan seluruh
                        // maknanya -- yang tersisa lima label menggantung tanpa
                        // isi. Di sana fieldnya memakai label sendiri.
                        Forms\Components\Grid::make(['default' => 1, 'lg' => 12])
                            ->extraAttributes(['class' => 'swm-wide-only'])
                            ->schema([
                                Forms\Components\Placeholder::make('h_product')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white">Product</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 3]),

                                Forms\Components\Placeholder::make('h_weight')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white text-right">Weight (Kg)</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                Forms\Components\Placeholder::make('h_price')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white text-right">Price (Rp)*</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                Forms\Components\Placeholder::make('h_disc_pct')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white text-right">Disc %</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 1]),

                                Forms\Components\Placeholder::make('h_disc_rp')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white text-right">Disc Rp</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                Forms\Components\Placeholder::make('h_amount')
                                    ->label('')
                                    ->content(new \Illuminate\Support\HtmlString('<div class="text-sm font-medium text-gray-950 dark:text-white text-right">Amount (Rp)</div>'))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                            ]),
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                \App\Filament\Support\MasterSelect::product('product_id', activeOnly: false)
                                    ->hiddenLabel()
                                    ->placeholder(__('Product'))
                                    ->required()
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->columnSpan(['default' => 'full', 'lg' => 3]),

                                Forms\Components\TextInput::make('weight')
                                    ->hiddenLabel()
                                    ->placeholder(__('Weight (Kg)'))
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->extraInputAttributes(['class' => 'text-right'])
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                static::money('price')
                                    ->hiddenLabel()
                                    ->placeholder(__('Price (Rp)'))
                                    ->required()
                                    ->rules(['numeric', 'gte:0'])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->extraInputAttributes(['class' => 'text-right', 'inputmode' => 'numeric', 'onfocus' => 'this.select()'])
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                Forms\Components\TextInput::make('discount_percent')
                                    ->hiddenLabel()
                                    ->placeholder(__('Disc %'))
                                    ->numeric()
                                    ->default(0)
                                    // Persen bulat, mengikuti seluruh sistem. Aturan
                                    // numeric-nya disebut eksplisit: `min`/`max` tanpa
                                    // itu memeriksa PANJANG TEKS, bukan besar angkanya.
                                    ->rules(['numeric', 'min:0', 'max:100'])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->extraInputAttributes(['class' => 'text-right', 'onfocus' => 'this.select()'])
                                    ->columnSpan(['default' => 'full', 'lg' => 1]),

                                static::money('discount_rp')
                                    ->hiddenLabel()
                                    ->placeholder(__('Disc Rp'))
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),

                                static::money('amount')
                                    ->hiddenLabel()
                                    ->placeholder(__('Amount (Rp)'))
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),
                             ])
                             ->columns(['default' => 1, 'lg' => 12])
                            ->disableItemCreation()
                            ->disableItemDeletion()
                            ->disableItemMovement()
                            ->hiddenLabel()
                            ->default(fn () => static::billableLines(
                                request()->query('delivery_order_receipt_id'),
                            )),

                        // Total tepat di bawah kolomnya masing-masing (Ayah, 10 Desember 2026).
                        Forms\Components\Placeholder::make('items_total')
                            ->hiddenLabel()
                            ->content(fn (Forms\Get $get) => static::totalRow(static::sumLines($get('items') ?? [], 'weight'), __('Weight'), ' Kg')),
                    ]),

                Forms\Components\Section::make(__('Other Charges (Shipping, etc.)'))
                    ->schema([
                        Forms\Components\Repeater::make('additionalCharges')
                            ->relationship('additionalCharges')
                            ->hiddenLabel()
                            ->addActionLabel(__('Add to additional charges'))
                            ->schema([
                                Forms\Components\Select::make('name')
                                    ->hiddenLabel()
                                    ->placeholder(__('Charge name'))
                                    ->options(fn ($state): array => static::chargeNameOptions($state))
                                    ->required()
                                    ->columnSpan(['default' => 'full', 'lg' => 3]),
                                Forms\Components\TextInput::make('qty')
                                    ->hiddenLabel()
                                    ->placeholder(__('Qty'))
                                    ->numeric()
                                    ->required()
                                    ->default(1)
                                    ->extraInputAttributes(['class' => 'text-right', 'onfocus' => 'this.select()'])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),
                                static::money('price')
                                    ->hiddenLabel()
                                    ->placeholder(__('Price (Rp)'))
                                    ->required()
                                    ->rules(['numeric', 'gte:0'])
                                    ->extraInputAttributes(['class' => 'text-right', 'inputmode' => 'numeric', 'onfocus' => 'this.select()'])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),
                                Forms\Components\TextInput::make('discount_percent')
                                    ->hiddenLabel()
                                    ->placeholder(__('Disc %'))
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->extraInputAttributes(['class' => 'text-right'])
                                    ->columnSpan(['default' => 'full', 'lg' => 1]),
                                static::money('discount_rp')
                                    ->hiddenLabel()
                                    ->placeholder(__('Disc Rp'))
                                    ->default(0)
                                    ->disabled()
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),
                                static::money('amount')
                                    ->hiddenLabel()
                                    ->placeholder(__('Amount (Rp)'))
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->columnSpan(['default' => 'full', 'lg' => 2]),
                            ])
                            ->columns(['default' => 1, 'lg' => 12])
                            ->default([])
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set)),

                        Forms\Components\Placeholder::make('charges_total')
                            ->hiddenLabel()
                            ->visible(fn (Forms\Get $get): bool => count($get('additionalCharges') ?? []) > 0)
                            ->content(fn (Forms\Get $get) => static::totalRow(static::sumLines($get('additionalCharges') ?? [], 'qty'))),
                    ]),

                // Kolom total yang tersimpan. Tidak tampil: angkanya sudah terbaca di baris TOTAL tiap tabel, dan server
                // menghitungnya ulang saat disimpan (K-03).
                Forms\Components\Hidden::make('total_weight')
                    ->default(fn () => \App\Models\DeliveryOrderReceipt::find(request()->query('delivery_order_receipt_id'))?->total_weight ?? 0.0),
                // subtotal = barang saja, sesudah diskon barisnya.
                Forms\Components\Hidden::make('subtotal')->default(fn () => static::initialTotal('subtotal')),
                Forms\Components\Hidden::make('charge')->default(0),
                Forms\Components\Hidden::make('total_discount')->default(fn () => static::initialTotal('total_discount')),
                // balance TIDAK dikirim ke basis data: kolom itu milik Invoice::recalculate(), yang juga memperhitungkan
                // pembayaran pelanggan. Selama form ikut menulisnya, menyunting invoice menghapus pembayarannya.
                Forms\Components\Hidden::make('balance')
                    ->dehydrated(false)
                    ->default(fn () => static::initialTotal('balance')),

                Forms\Components\Section::make()
                    ->schema([
                        // Hanya yang BISA DIISI yang berbentuk kotak (Ayah, 10 Desember 2026). Letak kanannya memakai
                        // columnStart, bukan placeholder kosong yang di layar sempit menjadi baris kosong.
                        Forms\Components\Grid::make(['default' => 1, 'lg' => 12])
                            ->schema([
                                // Potongan rupiah: bukan uang masuk, jadi tidak boleh dititipkan ke DP.
                                static::money('deduction')
                                    ->hiddenLabel()
                                    ->prefix(__('Deduction'))
                                    ->default(0)
                                    ->dehydrateStateUsing(fn ($state): int => (int) round(InvoiceTotals::number($state)))
                                    ->rules([
                                        'numeric',
                                        'gte:0',
                                        fn (Forms\Get $get, ?Invoice $record): \Closure => function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                                            $batas = static::sumLines($get('items') ?? [], 'weight')['amount']
                                                + static::sumLines($get('additionalCharges') ?? [], 'qty')['amount']
                                                - InvoiceTotals::number($get('down_payment'))
                                                - (float) ($record?->returnedAmount() ?? 0);

                                            if ((float) $value > 0 && (float) $value > $batas) {
                                                $fail(__('The deduction cannot be more than the bill (Rp :max).', ['max' => number_format(max($batas, 0), 0, ',', '.')]));
                                            }
                                        },
                                    ])
                                    ->extraInputAttributes(['class' => 'text-right', 'inputmode' => 'numeric', 'onfocus' => 'this.select()'])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->columnSpan(['default' => 'full', 'lg' => 5])
                                    ->columnStart(['lg' => 8]),

                                Forms\Components\TextInput::make('deduction_reason')
                                    ->hiddenLabel()
                                    ->prefix(__('Reason'))
                                    ->validationAttribute(__('Reason'))
                                    ->visible(fn (Forms\Get $get): bool => InvoiceTotals::number($get('deduction')) > 0)
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 'full', 'lg' => 5])
                                    ->columnStart(['lg' => 8]),

                                static::money('down_payment')
                                    ->hiddenLabel()
                                    ->prefix('DP')
                                    ->rules(['numeric', 'gte:0'])
                                    ->extraInputAttributes(['class' => 'text-right', 'inputmode' => 'numeric', 'onfocus' => 'this.select()'])
                                    ->default(fn () => (float) (\App\Models\DeliveryOrderReceipt::find(
                                        request()->query('delivery_order_receipt_id')
                                    )?->salesOrder?->down_payment ?? 0))
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (callable $get, callable $set) => self::updateTotals($get, $set))
                                    ->columnSpan(['default' => 'full', 'lg' => 5])
                                    ->columnStart(['lg' => 8]),

                                Forms\Components\Placeholder::make('total_billed')
                                    ->hiddenLabel()
                                    ->content(fn (Forms\Get $get) => new \Illuminate\Support\HtmlString(
                                        '<div class="font-bold" style="display:flex;justify-content:space-between;gap:1rem;border-top:2px solid currentColor;padding:.75rem .75rem 0;font-size:1.25rem">'
                                        .'<span>'.e(__('Total Billed')).'</span><span>'.number_format((float) $get('balance'), 0, ',', '.').'</span></div>'
                                    ))
                                    ->columnSpan(['default' => 'full', 'lg' => 5])
                                    ->columnStart(['lg' => 8]),
                            ]),
                    ]),

                // Issue #451 langkah 5 (susulan 13 Sep, #387): badge +
                // bagian retur di layar Invoice, supaya sisa tagihan yang
                // sudah berkurang tidak terbaca sebagai galat oleh siapa
                // pun yang membuka invoice ini tanpa tahu ada retur di
                // baliknya.
                Forms\Components\Section::make(__('Reduced by Sales Returns'))
                    ->visible(fn (?\App\Models\Invoice $record): bool => (bool) $record?->returnedAmount())
                    ->schema([
                        Forms\Components\Repeater::make('reducingSalesReturns')
                            ->label('')
                            ->schema([
                                Forms\Components\TextInput::make('return_number')->label(__('Return No.'))->disabled(),
                                Forms\Components\TextInput::make('amount')->label(__('Amount'))->disabled(),
                            ])
                            ->columns(2)
                            ->deletable(false)
                            ->addable(false)
                            ->dehydrated(false)
                            ->default(fn (?\App\Models\Invoice $record) => $record
                                ? $record->returnedItems()
                                    ->with('salesReturn')
                                    ->get()
                                    ->groupBy('sales_return_id')
                                    ->map(fn ($items) => [
                                        'return_number' => $items->first()->salesReturn?->return_number,
                                        'amount' => 'Rp '.number_format((float) $items->sum('line_amount'), 0, ',', '.'),
                                    ])
                                    ->values()
                                    ->all()
                                : []),
                    ]),
            ]);
    }

    /**
     * Satu field uang, diformat sama di seluruh halaman ini.
     *
     * Sebelumnya tidak ada satu pun mask uang di form Invoice -- fieldnya cuma
     * `->numeric()`, jadi angkanya tampil polos tanpa pemisah ribuan dan
     * bertombol panah. Padahal `updateTotals()` sudah membuang titik dari
     * harga seolah titik itu pemisah ribuan yang dipasang mask. Pembersih yang
     * menunggu mask yang tidak pernah ada: ketik `1234.56` dan tagihannya
     * seratus kali lipat.
     *
     * Sekarang masknya benar-benar ada, jadi pembersihannya benar, angkanya
     * terbaca, dan koma desimal tidak mungkin lagi masuk.
     *
     * `formatStateUsing` WAJIB. Nilai dari kolom decimal(15,2) berbentuk
     * "1200000.00", dan mask $money membuang seluruh karakter non-digit --
     * dua nol di belakang titik ikut terbaca sebagai digit dan angkanya
     * membengkak seratus kali setiap form dibuka lalu disimpan ulang.
     */
    protected static function money(string $name): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make($name)
            ->formatStateUsing(fn ($state): ?string => $state === null || $state === ''
                ? null
                : number_format((float) $state, 0, ',', '.'))
            ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
            ->stripCharacters('.')
            ->extraInputAttributes(['class' => 'text-right', 'inputmode' => 'numeric']);
    }

    /**
     * Jumlah seluruh baris (barang atau biaya tambahan) dari isi form.
     *
     * @param  array<int|string, mixed>  $rows
     * @return array{quantity: float, discount_rp: float, amount: float}
     */
    protected static function sumLines(array $rows, string $quantityKey): array
    {
        $jumlah = ['quantity' => 0.0, 'discount_rp' => 0.0, 'amount' => 0.0];

        foreach ($rows as $row) {
            $quantity = InvoiceTotals::quantity($row[$quantityKey] ?? 0);
            $line = InvoiceTotals::line($quantity, InvoiceTotals::number($row['price'] ?? 0), InvoiceTotals::percent($row['discount_percent'] ?? 0));

            $jumlah['quantity'] += $quantity;
            $jumlah['discount_rp'] += $line['discount_rp'];
            $jumlah['amount'] += $line['amount'];
        }

        return $jumlah;
    }

    /**
     * Baris TOTAL yang sejajar dengan kolom repeater di atasnya (3-2-2-1-2-2 dari 12, jarak dan bantalan sama dengan kartu
     * repeater Filament). Di layar sempit kolomnya bertumpuk, jadi tampil sebagai teks berlabel.
     *
     * @param  array{quantity: float, discount_rp: float, amount: float}  $total
     */
    protected static function totalRow(array $total, ?string $quantityLabel = null, string $unit = ''): \Illuminate\Support\HtmlString
    {
        $rp = fn (float $nilai): string => number_format($nilai, 0, ',', '.');
        $quantity = $quantityLabel ? number_format($total['quantity'], 2, ',', '.').$unit : '';
        $sel = fn (int $lebar, string $isi): string => '<div style="grid-column:span '.$lebar.' / span '.$lebar.';text-align:right;padding-right:.75rem">'.$isi.'</div>';

        $lebar = '<div class="swm-wide-only font-bold text-sm" style="grid-template-columns:repeat(12,minmax(0,1fr));gap:1.5rem;padding:0 1rem">'
            .'<div style="grid-column:span 3 / span 3;padding-left:.75rem">'.e(strtoupper(__('Total'))).'</div>'
            .$sel(2, e($quantity)).$sel(2, '').$sel(1, '').$sel(2, $rp($total['discount_rp'])).$sel(2, $rp($total['amount']))
            .'</div>';

        $sempit = collect([
            $quantityLabel ? e($quantityLabel).' '.e($quantity) : null,
            $total['discount_rp'] > 0 ? e(__('Disc Rp')).' '.$rp($total['discount_rp']) : null,
            e(__('Total')).' '.$rp($total['amount']),
        ])->filter()->implode(' &middot; ');

        return new \Illuminate\Support\HtmlString($lebar.'<div class="lg:hidden font-bold text-sm">'.$sempit.'</div>');
    }

    /**
     * Baris biaya lain yang tidak punya kolom qty sama sekali bukan baris yang ditambahkan lewat tombol (baris asli selalu
     * lahir dengan qty bawaan): itu "baris hantu" yang hidup lagi lewat permintaan terlambat setelah barisnya dihapus
     * (Owner, 2 November 2026).
     *
     * @param  array<int|string, mixed>  $biaya
     * @return array<int|string, mixed>
     */
    public static function withoutGhostCharges(array $biaya): array
    {
        return array_filter($biaya, fn ($baris) => is_array($baris) && array_key_exists('qty', $baris));
    }

    /**
     * Hitung ulang di SERVER kepala dan total invoice dari baris-barisnya (K-03).
     *
     * Field berat/jumlah/total di form `disabled()` tetapi tetap dikirim (dehydrated), jadi browser bisa mengisinya
     * sesukanya. Di sini berat tiap baris dipaksa mengikuti baris bukti terima (dicocokkan per produk), lalu discount_rp,
     * amount, dan semua total diturunkan dari berat, harga, dan persen diskon.
     *
     * @param  array<string, mixed>  $state  isi form ($this->data)
     * @return array<string, mixed>
     */
    public static function recomputeFromState(array $state, \App\Models\DeliveryOrderReceipt $receipt): array
    {
        $antrian = [];
        foreach ($receipt->items as $baris) {
            $antrian[$baris->product_id][] = (float) $baris->weight;
        }

        $totalWeight = 0.0;
        $subtotal = 0.0;
        $totalDiscount = 0.0;

        foreach (($state['items'] ?? []) as $key => $item) {
            $productId = $item['product_id'] ?? null;
            $weight = isset($antrian[$productId]) && $antrian[$productId] !== []
                ? array_shift($antrian[$productId])
                : 0.0;
            $price = InvoiceTotals::number($item['price'] ?? 0);
            $baris = InvoiceTotals::line($weight, $price, InvoiceTotals::percent($item['discount_percent'] ?? 0));

            $state['items'][$key]['weight'] = $weight;
            $state['items'][$key]['discount_rp'] = $baris['discount_rp'];
            $state['items'][$key]['amount'] = $baris['amount'];

            $totalWeight += $weight;
            $totalDiscount += $baris['discount_rp'];
            $subtotal += $baris['amount'];
        }

        $charge = 0.0;

        foreach (($state['additionalCharges'] ?? []) as $key => $item) {
            $baris = InvoiceTotals::line(
                InvoiceTotals::quantity($item['qty'] ?? 1),
                InvoiceTotals::number($item['price'] ?? 0),
                InvoiceTotals::percent($item['discount_percent'] ?? 0),
            );

            $state['additionalCharges'][$key]['discount_rp'] = $baris['discount_rp'];
            $state['additionalCharges'][$key]['amount'] = $baris['amount'];
            $charge += $baris['amount'];
        }

        $state['total_weight'] = round($totalWeight, 2);
        $state['subtotal'] = $subtotal;
        $state['total_discount'] = $totalDiscount;
        $state['charge'] = $charge;
        $state['balance'] = round($subtotal + $charge - InvoiceTotals::number($state['deduction'] ?? 0) - InvoiceTotals::number($state['down_payment'] ?? 0), 0);

        return $state;
    }

    public static function updateTotals(callable $get, callable $set): void
    {
        $items = $get('items');

        if ($items === null) {
            // Dipanggil dari dalam sebuah baris repeater: naik dua tingkat
            // untuk sampai ke state form-nya.
            $rootGet = fn (string $path) => $get('../../'.$path);
            $rootSet = fn (string $path, $val) => $set('../../'.$path, $val);
            $items = $rootGet('items') ?? [];
        } else {
            $rootGet = $get;
            $rootSet = $set;
        }

        $totalWeight = 0.0;
        $subtotal = 0.0;
        $totalDiscount = 0.0;

        foreach ($items as $key => $item) {
            $weight = InvoiceTotals::quantity($item['weight'] ?? 0);
            $price = InvoiceTotals::number($item['price'] ?? 0);
            $discount = InvoiceTotals::percent($item['discount_percent'] ?? 0);

            $baris = InvoiceTotals::line($weight, $price, $discount);

            $totalWeight += $weight;
            $totalDiscount += $baris['discount_rp'];
            $subtotal += $baris['amount'];

            $rootSet("items.{$key}.discount_rp", $baris['discount_rp']);
            $rootSet("items.{$key}.amount", $baris['amount']);
        }

        $charge = 0.0;

        foreach ($rootGet('additionalCharges') ?? [] as $key => $item) {
            $qty = InvoiceTotals::quantity($item['qty'] ?? 1);
            $price = InvoiceTotals::number($item['price'] ?? 0);
            $discount = InvoiceTotals::percent($item['discount_percent'] ?? 0);

            $baris = InvoiceTotals::line($qty, $price, $discount);

            $charge += $baris['amount'];

            $rootSet("additionalCharges.{$key}.discount_rp", $baris['discount_rp']);
            $rootSet("additionalCharges.{$key}.amount", $baris['amount']);
        }

        $downPayment = InvoiceTotals::number($rootGet('down_payment'));

        // subtotal berisi BARANG saja, charge berisi biaya tambahan, dan
        // balance yang menjumlahkan keduanya. Dulu subtotal diisi jumlah
        // keduanya di sini sementara nilai awalnya diisi barang saja, jadi
        // satu kolom berarti dua hal tergantung ada tidaknya yang mengetik.
        $rootSet('total_weight', round($totalWeight, 2));
        $rootSet('subtotal', $subtotal);
        $rootSet('total_discount', $totalDiscount);
        $rootSet('charge', $charge);

        // Hanya untuk ditampilkan. Field balance tidak dikirim ke basis data,
        // karena angka sebenarnya juga memperhitungkan pembayaran pelanggan --
        // dan form tidak tahu apa-apa tentang itu.
        $rootSet('balance', round($subtotal + $charge - InvoiceTotals::number($rootGet('deduction')) - $downPayment, 0));
    }

    /**
     * Pilihan nama biaya tambahan.
     *
     * Invoice hasil impor legacy menyimpan nama lain (mis. "STYROFOAM BESAR GARUDA", "DELIVERY COST"). Kalau nama yang
     * tersimpan tidak ada di pilihan, kotaknya menampilkan teks cadangan seolah kosong, padahal isinya ada. Nama yang
     * sudah tersimpan karenanya ikut jadi pilihan.
     *
     * @return array<string, string>
     */
    public static function chargeNameOptions(mixed $current = null): array
    {
        $options = [
            'Ice Gell' => 'Ice Gell',
            'Styrofoam' => 'Styrofoam',
            'Delivery Cost' => 'Delivery Cost',
        ];

        if (is_string($current) && trim($current) !== '' && ! array_key_exists($current, $options)) {
            $options[$current] = $current;
        }

        return $options;
    }

    /**
     * Baris tagihan yang berasal dari satu bukti terima.
     *
     * Dipakai sebagai nilai awal repeater DAN sebagai dasar nilai awal semua
     * kolom totalnya, supaya tidak ada lagi empat salinan rumus yang sama
     * yang bisa berjalan sendiri-sendiri.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function billableLines(?int $receiptId): array
    {
        if (! $receiptId) {
            return [];
        }

        $receipt = \App\Models\DeliveryOrderReceipt::with('items')->find($receiptId);

        if (! $receipt) {
            return [];
        }

        // Harga dan diskon Sales Order diambil sekali untuk seluruh baris.
        // Sebelumnya setiap salinan rumus menembakkan satu kueri per baris,
        // jadi membuka satu invoice dua puluh baris berarti puluhan kueri.
        $soItems = \App\Models\SalesOrderItem::query()
            ->where('sales_order_id', $receipt->sales_order_id)
            ->get()
            ->keyBy('product_id');

        $lines = [];

        foreach ($receipt->items as $item) {
            $soItem = $soItems->get($item->product_id);

            $price = (float) ($soItem->price ?? 0);

            // Diskonnya diambil apa adanya dari Sales Order dan TIDAK ditimpa
            // di sini.
            //
            // Dulu berkas ini memberi 2% kepada pelanggan yang NAMANYA
            // mengandung DCA, DCB, atau DCC, di empat tempat terpisah.
            // Aturannya benar secara bisnis -- tiga Distribution Center Lion
            // Superindo memang disepakati mendapat diskon itu -- tetapi
            // tempatnya keliru, dengan dua akibat:
            //
            //  - SO tertulis 0% sementara invoice menagih 2%, sehingga dokumen
            //    yang dipegang pelanggan tidak cocok dengan tagihan yang
            //    dikirim;
            //  - mengganti nama pelanggan diam-diam mengubah harganya, dan
            //    pelanggan baru yang namanya kebetulan memuat huruf itu ikut
            //    mendapat diskon.
            //
            // Sekarang diskonnya berasal dari kolom customers.default_discount,
            // terisi sendiri saat SO dibuat, dan terlihat di sana. Jangan
            // mengembalikan penggantian di tempat ini.
            $discount = (float) ($soItem->discount ?? 0);

            // Yang ditagih adalah berat pada DO Receipt APA ADANYA, tanpa
            // dibandingkan dengan berat PO.
            //
            // Keputusan bisnis Project Owner: kalau barang yang datang lebih
            // berat daripada PO, penyesuaiannya dilakukan MANUSIA di DO
            // Receipt -- angkanya diturunkan ke berat PO, dan selisihnya
            // tercatat sebagai Financial Loss lewat perbandingan berat kirim
            // lawan berat terima.
            //
            // Membatasinya otomatis di sini justru merusak: penyesuaiannya
            // hilang dari pandangan, dan kerugiannya tidak pernah tercatat.
            // Jangan dipasang lagi.
            $baris = InvoiceTotals::line((float) $item->weight, $price, $discount);

            $lines[] = [
                'product_id' => $item->product_id,
                'box' => $item->box,
                'weight' => $item->weight,
                'price' => $price,
                'discount_percent' => $discount,
                'discount_rp' => $baris['discount_rp'],
                'amount' => $baris['amount'],
            ];
        }

        return $lines;
    }

    /** Nilai awal satu kolom total, dihitung dari baris yang sama. */
    protected static function initialTotal(string $key): float
    {
        $lines = static::billableLines(request()->query('delivery_order_receipt_id'));

        if ($key === 'total_discount') {
            return round(array_sum(array_column($lines, 'discount_rp')), 0);
        }

        $subtotal = round(array_sum(array_column($lines, 'amount')), 0);

        if ($key === 'subtotal') {
            return $subtotal;
        }

        // balance. Biaya tambahan selalu kosong saat form baru dibuka, jadi
        // tidak ada yang perlu dijumlahkan di sini.
        $downPayment = (float) (\App\Models\DeliveryOrderReceipt::find(
            request()->query('delivery_order_receipt_id')
        )?->salesOrder?->down_payment ?? 0);

        return round($subtotal - $downPayment, 0);
    }

    /**
     * Tampilan "belum tukar faktur": daftar dibuka dengan filter belum_tukar_faktur aktif (dari halaman ringkasan per
     * customer). Di sana customer, nomor DO, dan pembuat disembunyikan, dan lencana TTF (tombol tukar faktur) justru hanya
     * tampil di sini, bukan di daftar biasa (Owner, 2 November 2026).
     */
    protected static function tampilanTukarFaktur($livewire): bool
    {
        return (bool) data_get($livewire->tableFilters ?? [], 'belum_tukar_faktur.isActive');
    }

    protected static function tukarFakturAction(string $name): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->modalHeading(__('Invoice exchange'))
            ->visible(fn () => auth()->user()->hasPermission('tukar_faktur'))
            ->authorize(fn (): bool => auth()->user()?->hasPermission('tukar_faktur') ?? false)
            ->form([
                Forms\Components\DatePicker::make('invoice_exchange_date')
                    ->label(__('Invoice exchange date'))
                    ->required()
                    ->default(now()),
                Forms\Components\TextInput::make('exchange_by')
                    ->label(__('Handed over by (PIC)'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('exchange_note')
                    ->label(__('Description (waybill number, courier, and so on)'))
                    ->required()
                    ->maxLength(255),
            ])
            ->action(function (Invoice $record, array $data) {
                // Status WAJIB ikut berpindah ke 'Sudah TF'. Hook saving()
                // di model Invoice bercabang pada status: selama masih
                // 'Belum TF' ia memaksa due_date kembali null, sehingga
                // jatuh tempo yang diisi di sini akan terhapus lagi.
                //
                // due_date sengaja tidak dihitung di sini. Cabang
                // 'Sudah TF' pada hook itulah yang menghitungnya dari
                // invoice_exchange_date + term_of_payment, jadi rumusnya
                // cukup hidup di satu tempat.
                //
                // Baris invoice dikunci sebelum ditulis: tukar faktur
                // memaksa `status` menjadi EXCHANGED tanpa membaca
                // `balance` sama sekali, jadi kalau baris ini bersamaan
                // ditulis oleh pelunasan yang sedang berjalan
                // (ReceivePayment mengunci baris yang sama), salah satu
                // harus menunggu -- bukan sama-sama menimpa `status`
                // dengan kebenaran yang berbeda.
                \Illuminate\Support\Facades\DB::transaction(function () use ($record, $data) {
                    Invoice::whereKey($record->id)->lockForUpdate()->first();
    
                    $record->update([
                        'status' => Invoice::STATUS_EXCHANGED,
                        'invoice_exchange_date' => $data['invoice_exchange_date'],
                        'exchange_by' => $data['exchange_by'],
                        'exchange_note' => $data['exchange_note'],
                    ]);
                });
            })
            ->disabled(fn (Invoice $record) => !($record->customer?->invoice_exchange && is_null($record->invoice_exchange_date)) || $record->trashed());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'deliveryOrderReceipt:id,delivery_order_id',
                'deliveryOrderReceipt.deliveryOrder:id',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label(__('Invoice Number'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    // Nomor invoice membuka halaman cetak langsung (keputusan Owner 27 Oktober 2026), tanpa
                    // lewat halaman edit; barisnya yang lain tetap membuka edit/lihat.
                    ->url(fn (Invoice $record): string => route('print.invoice', $record->id))
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->searchable()
                    ->sortable()
                    ->hidden(fn ($livewire): bool => static::tampilanTukarFaktur($livewire)),

                Tables\Columns\TextColumn::make('invoice_date')
                    ->extraHeaderAttributes(['class' => 'swm-hide-phone'])
                    ->extraCellAttributes(['class' => 'swm-hide-phone'])
                    ->label(__('Invoice Date'))
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('po_number')
                    ->extraHeaderAttributes(['class' => 'swm-hide-phone'])
                    ->extraCellAttributes(['class' => 'swm-hide-phone'])
                    ->label(__('PO Number'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('delivery_order_number')
                    ->extraHeaderAttributes(['class' => 'swm-hide-phone'])
                    ->extraCellAttributes(['class' => 'swm-hide-phone'])
                    ->label(__('DO Number'))
                    ->searchable()
                    ->sortable()
                    ->hidden(fn ($livewire): bool => static::tampilanTukarFaktur($livewire))
                    // Dipendekkan menjadi enam digit terakhir atas permintaan
                    // Project Owner; kolomnya jadi terbaca sekilas.
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return __('-');
                        }

                        preg_match_all('/\d+/', $state, $matches);
                        $digits = implode('', $matches[0]);

                        return strlen($digits) >= 6 ? substr($digits, -6) : $state;
                    })
                    // Dan bisa diklik langsung ke halaman cetak surat jalannya,
                    // supaya penagih tidak perlu mencarinya di modul lain.
                    ->url(function (Invoice $record): ?string {
                        $deliveryOrder = $record->deliveryOrderReceipt?->deliveryOrder;

                        return $deliveryOrder
                            ? route('print.delivery-order', $deliveryOrder->id)
                            : null;
                    })
                    ->openUrlInNewTab()
                    ->color(fn (Invoice $record): ?string => $record->deliveryOrderReceipt?->deliveryOrder
                        ? 'primary'
                        : null)
                    ->tooltip(fn (Invoice $record): ?string => $record->deliveryOrderReceipt?->deliveryOrder
                        ? __('Open the delivery order print page')
                        : null),

                // Daftar invoice menampilkan NILAI invoice (keputusan Ayah, 31 Oktober 2026), bukan sisa tagihan: lunas atau belum,
                // angkanya tetap. Sisa tagihan dan buka-kembali ada di modul Piutang.
                // Retur jual yang sudah disetujui ikut mengurangi nilainya (Ayah, 9 November 2026, sama dengan cetakan),
                // dan besarnya ditulis di bawah angka supaya tidak terbaca sebagai salah hitung.
                Tables\Columns\TextColumn::make('subtotal')
                    ->label(__('Invoice Amount'))
                    ->getStateUsing(fn (Invoice $record): float => $record->documentAmountAfterReturns())
                    ->description(fn (Invoice $record): ?string => collect([
                        ($retur = $record->returnedAmount()) > 0 ? __('Reduced by Return').': -'.number_format($retur, 0, ',', '.') : null,
                        $record->deduction > 0 ? __('Deduction').': -'.number_format($record->deduction, 0, ',', '.') : null,
                    ])->filter()->implode(' · ') ?: null)
                    ->numeric(0, ',', '.')
                    ->sortable()
                    ->alignEnd(),

                Tables\Columns\TextColumn::make('creator.name')
                    ->extraHeaderAttributes(['class' => 'swm-hide-phone'])
                    ->extraCellAttributes(['class' => 'swm-hide-phone'])
                    ->label(__('Created By'))
                    ->searchable()
                    ->sortable()
                    ->hidden(fn ($livewire): bool => static::tampilanTukarFaktur($livewire)),

                Tables\Columns\TextColumn::make('tukar_faktur')
                    ->label(__('TTF'))
                    ->getStateUsing(function (Invoice $record) {
                        if ($record->customer?->invoice_exchange && is_null($record->invoice_exchange_date) && $record->status !== Invoice::STATUS_PAID) {
                            return __('TTF');
                        }
                        return null;
                    })
                    ->badge()
                    ->colors([
                        'danger' => 'TTF',
                    ])
                    ->visible(fn ($livewire): bool => static::tampilanTukarFaktur($livewire))
                    ->action(static::tukarFakturAction('tukar_faktur')),
            ])
            ->filters([

                // Silent date filter, standar modul transaksional (rujukan:
                // CashBookResource) -- default bulan berjalan ADA di form,
                // badge cuma tampil kalau user mengubahnya.
                Tables\Filters\Filter::make('invoice_date')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label(__('From Date'))
                            ->default(now()->startOfMonth()),
                        Forms\Components\DatePicker::make('date_until')
                            ->label(__('Until Date'))
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['date_from'] ?? now()->startOfMonth()->toDateString();
                        $until = $data['date_until'] ?? now()->toDateString();

                        return $query
                            ->when($from, fn(Builder $query, $date): Builder => $query->whereDate('invoice_date', '>=', $date))
                            ->when($until, fn(Builder $query, $date): Builder => $query->whereDate('invoice_date', '<=', $date));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $defaultFrom = now()->startOfMonth()->toDateString();
                        $defaultUntil = now()->toDateString();

                        if (($data['date_from'] ?? null) && $data['date_from'] !== $defaultFrom) {
                            $indicators[] = 'From: ' . \Carbon\Carbon::parse($data['date_from'])->format('d M Y');
                        }
                        if (($data['date_until'] ?? null) && $data['date_until'] !== $defaultUntil) {
                            $indicators[] = 'Until: ' . \Carbon\Carbon::parse($data['date_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),

                \App\Filament\Support\MasterSelect::filter(
                    Tables\Filters\SelectFilter::make('customer_id')
                        ->label(__('Customer')),
                    \App\Models\Customer::class,
                ),

                Tables\Filters\Filter::make('belum_tukar_faktur')
                    ->label(__('Invoice not exchanged yet'))
                    ->toggle()
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder => $query->where('status', '!=', Invoice::STATUS_PAID)->whereNull('invoice_exchange_date')->whereHas('customer', fn($q) => $q->where('invoice_exchange', true))),
                Tables\Filters\TrashedFilter::make()
                    ->visible(fn () => auth()->user()->hasPermission('view_deleted_invoices')),
            ])
            ->actions([])
            ->headerActions([
                // Ekspor Excel atas baris yang sedang tampil: filter tanggal/pelanggan, pencarian, dan urutan ikut.
                Tables\Actions\Action::make('excel')
                    ->label(__('Excel'))
                    ->icon('heroicon-o-document-text')
                    ->color('success')
                    ->action(function ($livewire) {
                        $query = $livewire->getFilteredSortedTableQuery()->with(['customer:id,name', 'creator:id,name']);

                        return response()->streamDownload(function () use ($query) {
                            $writer = new \OpenSpout\Writer\XLSX\Writer();
                            $writer->openToFile('php://output');
                            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                __('Invoice Number'), __('Customer'), __('Invoice Date'), __('PO Number'), __('DO Number'),
                                __('Subtotal'), __('Charges'), __('Deduction'), __('Returns'), __('Invoice Amount'), __('Status'), __('Created By'),
                            ]));

                            $totals = [0.0, 0.0, 0.0, 0.0, 0.0];

                            foreach ($query->lazy(200) as $invoice) {
                                $retur = $invoice->returnedAmount();
                                $nilai = $invoice->documentAmountAfterReturns();
                                $totals[0] += (float) $invoice->subtotal;
                                $totals[1] += (float) $invoice->charge;
                                $totals[2] += (float) $invoice->deduction;
                                $totals[3] += $retur;
                                $totals[4] += $nilai;

                                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                    $invoice->invoice_number,
                                    $invoice->customer?->name ?? '',
                                    $invoice->invoice_date?->format('Y-m-d') ?? '',
                                    $invoice->po_number ?? '',
                                    $invoice->delivery_order_number ?? '',
                                    (float) $invoice->subtotal,
                                    (float) $invoice->charge,
                                    (float) $invoice->deduction,
                                    $retur,
                                    $nilai,
                                    Invoice::statusLabel($invoice->status),
                                    $invoice->creator?->name ?? '',
                                ]));
                            }

                            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                __('Total'), '', '', '', '', $totals[0], $totals[1], $totals[2], $totals[3], $totals[4],
                            ]));
                            $writer->close();
                        }, 'invoice_'.now()->format('Ymd_His').'.xlsx');
                    }),
            ])
            ->bulkActions([])
            ->recordUrl(function (Invoice $record) {
                if ($record->trashed()) {
                    return Pages\ViewInvoice::getUrl([$record->id]);
                }
                return Pages\EditInvoice::getUrl([$record->id]);
            })
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'detail_list' => Pages\InvoiceDetailList::route('/detail-list'),
            'draft' => Pages\DraftInvoices::route('/draft'),
            'unexchanged' => Pages\UnexchangedInvoices::route('/unexchanged'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return TrashedRecords::visibleTo(
            parent::getEloquentQuery(),
            'view_deleted_invoices',
        );
    }
}
