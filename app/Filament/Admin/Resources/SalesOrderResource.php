<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SalesOrderResource\Pages;
use App\Models\Customer;
use App\Models\CustomerProductSpec;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Support\TrashedRecords;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SalesOrderResource extends Resource
{
    public static function getPluralModelLabel(): string
    {
        return __('Sales Orders');
    }

    public static function getNavigationLabel(): string
    {
        return __('Sales Order');
    }

    protected static ?string $model = SalesOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Order Information'))
                    ->compact()
                    ->schema([
                        \App\Filament\Support\MasterSelect::customer('customer_id')
                            ->label(__('Customer'))
                            ->required()
                            ->live()
                            ->disabled(fn (?SalesOrder $record) => $record?->status === SalesOrder::STATUS_PROCESSING)
                            ->dehydrated()
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                if ($state) {
                                    $customer = Customer::find($state);
                                    if ($customer) {
                                        $set('shipping_address', $customer->alamat1 ?? $customer->address ?? '');
                                    }
                                }

                                // Harga DAN diskon sama-sama disegarkan.
                                // Keduanya milik pelanggan: harga dari price
                                // list grupnya, diskon dari pelanggannya
                                // sendiri. Mengganti pelanggan tanpa ikut
                                // mengganti diskon akan meninggalkan angka
                                // milik pelanggan sebelumnya.
                                $discount = static::customerDefaultDiscount($state);

                                $items = $get('items') ?? [];

                                // Spek tetap milik pasangan customer + produk,
                                // jadi ikut disegarkan seperti harga: satu
                                // kueri untuk semua baris.
                                $specs = CustomerProductSpec::snapshotsFor(
                                    $state,
                                    array_column($items, 'product_id'),
                                );

                                foreach ($items as $key => $item) {
                                    if (!empty($item['product_id'])) {
                                        $newPrice = static::calculateProductPrice($state, $item['product_id']);
                                        $set("items.{$key}.price", number_format($newPrice, 0, '', '.'));
                                        $set("items.{$key}.discount", $discount);
                                        $set("items.{$key}.spec", CustomerProductSpec::encode($specs[$item['product_id']] ?? null));
                                    }
                                }
                            }),

                        Forms\Components\DatePicker::make('delivery_date')
                            ->label(__('Delivery Date'))
                            ->required()
                            ->default(now())
                            ->disabled(fn (?SalesOrder $record) => $record?->status === SalesOrder::STATUS_PROCESSING)
                            ->dehydrated(),

                        Forms\Components\TextInput::make('po_number')
                            ->label(__('PO Number'))
                            ->maxLength(255),

                        Forms\Components\Textarea::make('shipping_address')
                            ->label(__('Shipping Address'))
                            ->rows(2)
                            ->columnSpan(['default' => 1, 'lg' => 2])
                            ->disabled(fn (?SalesOrder $record) => $record?->status === SalesOrder::STATUS_PROCESSING)
                            ->dehydrated(),

                        Forms\Components\Textarea::make('note')
                            ->label(__('Note'))
                            ->rows(2)
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('down_payment')
                            ->label(__('Down Payment (DP)'))
                            ->numeric()
                            ->default(0)
                            // K-05: DP yang sudah terisi (tercatat sebagai pembayaran, atau DP lama) tidak diketik ulang di sini;
                            // membatalkannya lewat tombol Batalkan DP.
                            ->disabled(fn (?SalesOrder $record) => in_array($record?->status, [SalesOrder::STATUS_PROCESSING, ...SalesOrder::STATUS_LOCKED_FOR_EDIT], true) || (float) ($record?->down_payment ?? 0) > 0)
                            ->live(onBlur: true)
                            ->dehydrated()
                            /*
                             * WAJIB, dan ini bukan soal tampilan saja.
                             *
                             * Nilai dari kolom decimal(15,2) berbentuk
                             * "500000.00". Mask uang membuang karakter
                             * non-digit, jadi nol di belakang titik ikut
                             * terhitung dan field menampilkan 50.000.000.
                             * Lalu `stripCharacters('.')` membuang titiknya
                             * saat disimpan -- dan yang TERSIMPAN benar-benar
                             * 50 juta.
                             *
                             * Artinya uang muka pelanggan membengkak seratus
                             * kali lipat setiap kali form dibuka lalu disimpan
                             * ulang, tanpa satu pun error.
                             */
                            ->formatStateUsing(fn ($state): ?string => $state === null
                                ? null
                                : number_format((float) $state, 0, ',', '.'))
                            ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                            ->stripCharacters('.')
                            ->extraInputAttributes(['onfocus' => 'this.select()', 'class' => 'text-right'])
                            ->columnSpan(['default' => 1, 'lg' => 3]),

                        // K-05: DP dicatat sebagai uang masuk ke rekening/kas ini (hanya dipakai saat DP diisi).
                        Forms\Components\Select::make('down_payment_bank_account_id')
                            ->label(__('Account receiving the down payment'))
                            ->options(fn () => \App\Models\BankAccount::where('is_active', true)->get()->mapWithKeys(fn ($a) => [$a->id => trim($a->bank_name.' '.$a->account_number)]))
                            ->searchable()
                            ->rule(\Illuminate\Validation\Rule::exists('bank_accounts', 'id')->where('is_active', true)) // OPT-01
                            ->dehydrated(false)
                            ->visible(fn (Forms\Get $get, ?SalesOrder $record) => (float) str_replace('.', '', (string) ($get('down_payment') ?? 0)) > 0 && (float) ($record?->down_payment ?? 0) <= 0)
                            ->columnSpan(['default' => 1, 'lg' => 3]),

                        Forms\Components\Hidden::make('created_by')
                            ->default(fn() => auth()->id()),
                    ])->columns(3)
                    ->disabled(fn (?SalesOrder $record) => in_array($record?->status, SalesOrder::STATUS_LOCKED_FOR_EDIT, true)),

                Forms\Components\Section::make(__('Products Detail'))
                    ->compact()
                    ->extraAttributes([
                        'x-on:keydown.enter' => '
                            (function(e) {
                                let target = e.target;
                                if (!target) return;
                                
                                let classes = ["so-weight-input-column", "so-price-input-column", "so-discount-input-column", "so-note-input-column"];
                                let foundClass = classes.find(c => target.classList.contains(c));
                                
                                if (foundClass) {
                                    e.preventDefault();
                                    let inputs = Array.from(document.querySelectorAll("." + foundClass));
                                    let idx = inputs.indexOf(target);
                                    if (idx !== -1 && inputs[idx + 1]) {
                                        inputs[idx + 1].focus();
                                        if (typeof inputs[idx + 1].select === "function") {
                                            inputs[idx + 1].select();
                                        }
                                    }
                                } else {
                                    let selectWrapper = target.closest(".so-product-select-column");
                                    if (selectWrapper) {
                                        e.preventDefault();
                                        let wrappers = Array.from(document.querySelectorAll(".so-product-select-column"));
                                        let idx = wrappers.indexOf(selectWrapper);
                                        if (idx !== -1 && wrappers[idx + 1]) {
                                            let nextInput = wrappers[idx + 1].querySelector("input, [role=\"combobox\"]");
                                            if (nextInput) {
                                                nextInput.focus();
                                            }
                                        }
                                    }
                                }
                            })(event)
                        ',
                        'x-on:input' => '
                            (function(e) {
                                let target = e.target;
                                if (!target) return;
                                
                                let classes = ["so-weight-input-column", "so-price-input-column", "so-discount-input-column"];
                                let foundClass = classes.find(c => target.classList.contains(c));
                                
                                if (foundClass) {
                                    let digits = target.value.replace(/[^0-9]/g, "");
                                    let formatted = digits;
                                    if (foundClass !== "so-discount-input-column" && digits !== "") {
                                        formatted = new Intl.NumberFormat("de-DE").format(parseInt(digits, 10));
                                    }
                                    if (target.value !== formatted) {
                                        let selectionStart = target.selectionStart;
                                        let selectionEnd = target.selectionEnd;
                                        let originalLength = target.value.length;
                                        
                                        target.value = formatted;
                                        
                                        let diff = formatted.length - originalLength;
                                        target.setSelectionRange(selectionStart + diff, selectionEnd + diff);
                                        
                                        target.dispatchEvent(new Event("input", { bubbles: true }));
                                    }
                                }
                            })(event)
                        '
                    ])
                    ->headerActions([
                        Forms\Components\Actions\Action::make('add_products')
                            ->label(__('Add Products'))
                            ->icon('heroicon-m-plus')
                            ->visible(fn (?SalesOrder $record) => !in_array($record?->status, SalesOrder::STATUS_LOCKED_FOR_EDIT, true))
                            ->form([
                                \App\Filament\Support\MasterSelect::server(
                                    Forms\Components\Select::make('product_ids')
                                        ->label(__('Select Products'))
                                        ->multiple()
                                        ->extraAttributes([
                                            'style' => 'margin-bottom: 240px;',
                                        ]),
                                    \App\Models\Product::class,
                                    // Produk yang sudah ada di baris item tidak ditawarkan lagi.
                                    scope: function (\Illuminate\Database\Eloquent\Builder $query, $livewire, Get $get): void {
                                        $selectedIds = collect($livewire->data['items'] ?? $get('../../items') ?? [])
                                            ->pluck('product_id')
                                            ->filter()
                                            ->toArray();
                                        $query->whereNotIn('id', $selectedIds);
                                    },
                                    dependsOn: ['data.items.*.product_id'],
                                )->required(),
                            ])
                            ->action(function (array $data, Get $get, Set $set, $livewire) {
                                $customerId = $livewire->data['customer_id'] ?? $get('../../customer_id') ?? null;
                                $selectedProductIds = $data['product_ids'] ?? [];
                                $currentItems = $livewire->data['items'] ?? $get('../../items') ?? [];
                                $specs = CustomerProductSpec::snapshotsFor($customerId, $selectedProductIds);

                                foreach ($selectedProductIds as $productId) {
                                    $existingKey = null;
                                    foreach ($currentItems as $key => $item) {
                                        if (($item['product_id'] ?? null) == $productId) {
                                            $existingKey = $key;
                                            break;
                                        }
                                    }

                                    $price = static::calculateProductPrice($customerId, $productId);

                                    if ($existingKey !== null) {
                                        $currentItems[$existingKey]['price'] = number_format($price, 0, '', '.');
                                    } else {
                                        $newKey = 'item_' . \Illuminate\Support\Str::random(12);
                                        $currentItems[$newKey] = [
                                            'product_id' => $productId,
                                            // Keputusan Owner, 7 September 2026: dibiarkan
                                            // KOSONG, bukan 0. Placeholder "Weight" cuma
                                            // tampil kalau isinya benar-benar kosong --
                                            // angka 0 yang ditaruh di sini dari awal
                                            // membuat field terlihat tanpa label sama
                                            // sekali di HP (headernya sendiri sengaja
                                            // sembunyi di layar sempit, lihat komentar di
                                            // form()). Efek sampingnya malah benar:
                                            // `->required()` sekarang sungguh menahan
                                            // baris berat nol tersimpan tanpa disadari.
                                            'weight' => null,
                                            'price' => number_format($price, 0, '', '.'),
                                            'discount' => static::customerDefaultDiscount($customerId),
                                            'note' => '',
                                            'spec' => CustomerProductSpec::encode($specs[$productId] ?? null),
                                        ];
                                    }
                                }
                                $set('items', $currentItems);
                            })
                    ])
                    ->schema([
                        // Baris judul kolom, hanya untuk layar lebar.
                        //
                        // Keputusan Owner, 7 September 2026: label ini muncul
                        // sebagai daftar tergantung tanpa isi di HP -- wadahnya
                        // (Grid::make(12) angka polos, jadi 1 kolom di
                        // breakpoint default) tidak pernah disembunyikan sama
                        // sekali, tampil di SEMUA ukuran layar. Ditambahkan
                        // `.swm-wide-only` (bukan `hidden md:grid` -- kelas itu
                        // TIDAK PUNYA CSS di panel ini, lihat `agents.md`
                        // sekitar baris 1505-an), pola yang sama yang sudah
                        // terbukti benar di InvoiceResource. Di bawah 1024px
                        // headernya sembunyi total; setiap field baris memakai
                        // placeholder-nya sendiri sebagai pengganti label.
                        Forms\Components\Grid::make(12)
                            ->extraAttributes(['class' => 'swm-wide-only'])
                            ->schema([
                                Forms\Components\Placeholder::make('col_produk')->label(__('Product'))->columnSpan(['default' => 1, 'lg' => 3]),
                                Forms\Components\Placeholder::make('col_berat')->label(__('Weight/Qty'))->columnSpan(['default' => 1, 'lg' => 2]),
                                Forms\Components\Placeholder::make('col_harga')->label(__('Price'))->columnSpan(['default' => 1, 'lg' => 2]),
                                Forms\Components\Placeholder::make('col_diskon')->label(__('Discount (%)'))->columnSpan(['default' => 1, 'lg' => 2]),
                                Forms\Components\Placeholder::make('col_note')->label(__('Note'))->columnSpan(['default' => 1, 'lg' => 3]),
                            ]),

                        Forms\Components\Repeater::make('items')
                            ->hiddenLabel()
                            ->defaultItems(0) // Start empty, force use of modal
                            ->disableItemMovement()
                            ->disableItemCreation() // Disable standard "Add Item" to force modal usage
                            ->disableItemDeletion(fn (?SalesOrder $record) => $record?->status === SalesOrder::STATUS_PROCESSING)
                            // Pesan validasi di bawah sudah ada sejak awal,
                            // tapi minItems(1)-nya sendiri tidak pernah
                            // dipasang -- teksnya mati, dan SO bisa
                            // tersimpan dengan NOL item, mengalir kosong ke
                            // Tally/DO/Invoice.
                            ->minItems(1)
                            ->validationMessages([
                                'min' => __('Sales order cannot be created without any products.'),
                                'minItems' => __('Sales order cannot be created without any products.'),
                            ])
                            // Spek customer per produk (#579) tampil di bar atas
                            // baris, sejajar tombol hapus, sehingga kolom produk
                            // tidak dipersempit.
                            ->itemLabel(function (array $state): ?string {
                                $summary = CustomerProductSpec::summarize($state['spec'] ?? null);

                                return $summary === '' ? null : __('Spec').': '.Str::limit($summary, 140);
                            })
                            ->extraItemActions([static::specAction()])
                            // Penanda untuk CSS area sentuh di HP (missing-color-utilities, #808).
                            ->extraAttributes(['class' => 'swm-so-repeater'])
                            ->columns(12)
                            ->schema([
                                Forms\Components\Hidden::make('id'),

                                // Salinan spek baris ini, sebagai JSON (lihat
                                // CustomerProductSpec::encode()). Inilah yang
                                // disimpan ke sales_order_items.spec.
                                Forms\Components\Hidden::make('spec'),

                                \App\Filament\Support\MasterSelect::product('product_id')
                                    ->hiddenLabel()
                                    ->placeholder(__('Product'))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, $state): void {
                                        // Mengganti produk di sebuah baris juga
                                        // mengganti spek-nya dengan spek tetap
                                        // produk baru itu (atau kosong).
                                        $set('spec', CustomerProductSpec::encode(
                                            CustomerProductSpec::snapshotsFor($get('../../customer_id'), [$state])[$state] ?? null
                                        ));
                                    })
                                    ->disabled(fn (Get $get, ?SalesOrder $record) => $record?->status === SalesOrder::STATUS_PROCESSING && !empty($get('id')))
                                    ->dehydrated()
                                    ->extraAttributes([
                                        'class' => 'so-product-select-column',
                                    ])
                                    ->columnSpan(['default' => 1, 'lg' => 3]),

                                Forms\Components\TextInput::make('weight')
                                    ->hiddenLabel()
                                    ->placeholder(__('Weight'))
                                    ->required()
                                    // Angka bukan-negatif; titik pemisah ribuan boleh (audit pra-rilis 14 November 2026, SO-02).
                                    ->rules(['regex:/^[0-9][0-9.]*$/'])
                                    ->validationMessages(['regex' => __('Enter a number that is not negative.')])
                                    // Click auto select all block as requested
                                    ->extraInputAttributes([
                                        'class' => 'text-right so-weight-input-column',
                                        'onclick' => 'this.select()',
                                        'inputmode' => 'numeric',
                                    ])
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                Forms\Components\TextInput::make('price')
                                    ->hiddenLabel()
                                    ->placeholder(__('Price'))
                                    ->required()
                                    // Angka bukan-negatif; titik pemisah ribuan boleh (audit pra-rilis 14 November 2026, SO-02).
                                    ->rules(['regex:/^[0-9][0-9.]*$/'])
                                    ->validationMessages(['regex' => __('Enter a number that is not negative.')])
                                    ->prefix('Rp')
                                    ->extraInputAttributes([
                                        'class' => 'text-right so-price-input-column',
                                        'onclick' => 'this.select()',
                                        'inputmode' => 'numeric',
                                    ])
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                // Diskon ini PERSEN, dan angkanya dipakai langsung
                                // oleh Invoice sebagai gross * (discount / 100).
                                //
                                // Sebelumnya dijaga dengan ->minValue(0)->maxValue(100),
                                // yang ternyata TIDAK menjaga apa pun. Keduanya hanya
                                // menghasilkan aturan "min:0" dan "max:100" tanpa aturan
                                // numerik, sehingga Laravel memeriksa PANJANG KARAKTER,
                                // bukan nilainya -- "500" lolos karena cuma tiga huruf.
                                // Diskon 500% membuat baris tagihan menjadi minus tanpa
                                // satu pun error di sepanjang jalannya.
                                //
                                // Aturannya ditulis manual, BUKAN dengan ->numeric().
                                // Pemanggilan itu membuat input menjadi type=number
                                // lengkap dengan tombol panah, yang sudah dilarang untuk
                                // kolom uang dan berat karena gampang tergeser.
                                Forms\Components\TextInput::make('discount')
                                    ->hiddenLabel()
                                    ->placeholder(__('Discount'))
                                    ->suffix('%')
                                    ->rules(['integer', 'min:0', 'max:100'])
                                    ->validationMessages([
                                        'integer' => __('Discount must be a whole percent.'),
                                        'min' => __('Discount cannot be negative.'),
                                        'max' => __('Discount cannot be more than 100%.'),
                                    ])
                                    ->extraInputAttributes([
                                        'class' => 'text-right so-discount-input-column',
                                        'onclick' => 'this.select()',
                                        'inputmode' => 'numeric',
                                    ])
                                    ->columnSpan(['default' => 1, 'lg' => 2]),

                                Forms\Components\TextInput::make('note')
                                    ->hiddenLabel()
                                    ->placeholder(__('Note'))
                                    ->maxLength(255)
                                    ->extraInputAttributes([
                                        'class' => 'so-note-input-column',
                                    ])
                                    ->columnSpan(['default' => 1, 'lg' => 3]),
                            ]),
                    ])
                    ->disabled(fn (?SalesOrder $record) => in_array($record?->status, SalesOrder::STATUS_LOCKED_FOR_EDIT, true))
            ]);
    }

    /**
     * Tombol "+ Spek" / "Spek ✓" di bar atas tiap baris item (#579).
     *
     * Modalnya mengisi lima field spek dan menanyakan ke mana disimpan:
     * "spek tetap customer ini" (bawaan, ditulis ke customer_product_specs
     * dan dipakai SO berikutnya) atau "hanya untuk SO ini" (hanya salinan di
     * baris). Salinan di baris selalu ikut ditulis.
     */
    protected static function specAction(): Forms\Components\Actions\Action
    {
        // Isi baris yang dimaksud tombolnya; kosong bila barisnya belum dikenal.
        $rowState = fn (Forms\Components\Repeater $component, array $arguments): array => filled($arguments['item'] ?? null)
            ? ($component->getChildComponentContainer($arguments['item'])->getRawState() ?? [])
            : [];

        return Forms\Components\Actions\Action::make('spec')
            ->label(fn (Forms\Components\Repeater $component, array $arguments): string => filled($rowState($component, $arguments)['spec'] ?? null) ? __('Spec ✓') : __('+ Spec'))
            ->color(fn (Forms\Components\Repeater $component, array $arguments): string => filled($rowState($component, $arguments)['spec'] ?? null) ? 'success' : 'gray')
            ->link()
            ->visible(fn (Forms\Components\Repeater $component, array $arguments, ?SalesOrder $record): bool => filled($rowState($component, $arguments)['product_id'] ?? null)
                && ! in_array($record?->status, SalesOrder::STATUS_LOCKED_FOR_EDIT, true))
            ->modalHeading(__('Customer Spec'))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(__('Save'))
            ->fillForm(fn (Forms\Components\Repeater $component, array $arguments, $livewire): array => (CustomerProductSpec::decode($rowState($component, $arguments)['spec'] ?? null) ?? [])
                + ['save_scope' => static::canSaveFixedSpec($livewire->data['customer_id'] ?? null) ? 'fixed' : 'once'])
            ->form(fn ($livewire): array => [
                Forms\Components\TextInput::make('weight_per_pack')
                    ->label(__('Weight per pack'))
                    ->placeholder('500 gr / pack')
                    ->maxLength(255)
                    ->autofocus(),
                Forms\Components\TextInput::make('cut')
                    ->label(__('Cut'))
                    ->placeholder('slice 1,5 mm')
                    ->maxLength(255),
                Forms\Components\Select::make('condition')
                    ->label(__('Condition'))
                    ->options(CustomerProductSpec::CONDITIONS),
                Forms\Components\TextInput::make('packaging')
                    ->label(__('Packaging'))
                    ->placeholder('vacuum per pcs')
                    ->maxLength(255),
                Forms\Components\Textarea::make('note')
                    ->label(__('Spec Note'))
                    ->rows(2),
                Forms\Components\Radio::make('save_scope')
                    ->hiddenLabel()
                    ->options([
                        'fixed' => __('Save as fixed spec for this customer'),
                        'once' => __('Only for this SO'),
                    ])
                    ->disableOptionWhen(fn (string $value): bool => $value === 'fixed'
                        && ! static::canSaveFixedSpec($livewire->data['customer_id'] ?? null))
                    ->required(),
            ])
            ->action(function (array $data, Forms\Components\Repeater $component, array $arguments, Get $get, Set $set) use ($rowState): void {
                $key = $arguments['item'];
                $customerId = $get('customer_id');
                $productId = $rowState($component, $arguments)['product_id'] ?? null;
                $spec = CustomerProductSpec::normalize($data);

                // Tanpa customer tidak ada pasangan yang bisa disimpan: sisa
                // pilihannya hanya salinan di baris ini.
                if (($data['save_scope'] ?? 'fixed') === 'fixed' && $customerId && $productId) {
                    CustomerProductSpec::saveFixed($customerId, $productId, $spec);

                    \Filament\Notifications\Notification::make()
                        ->title(__('Fixed spec saved'))
                        ->success()
                        ->send();
                }

                $set("items.{$key}.spec", CustomerProductSpec::encode($spec));
            });
    }

    /** Boleh menyimpan spek tetap: customer sudah dipilih, dan user berhak menulisnya. */
    protected static function canSaveFixedSpec(mixed $customerId): bool
    {
        return filled($customerId) && (auth()->user()?->can('create', CustomerProductSpec::class) ?? false);
    }

    /**
     * Diskon awal sebuah baris SO, diambil dari pelanggannya.
     *
     * Sejajar dengan harga: harga datang dari price list grup, diskon datang
     * dari pelanggan itu sendiri. Diskon TIDAK diambil dari grup karena grup
     * LION berisi 29 pelanggan dan hanya tiga Distribution Center-nya yang
     * berhak atas diskon 2%.
     *
     * Yang dikembalikan di sini hanya NILAI AWAL. Begitu tersimpan, angka di
     * SO itulah yang berlaku sampai kapan pun -- Invoice memakainya apa
     * adanya, tanpa menimpa. Karena itu mengubah diskon di master pelanggan
     * tidak menyentuh SO yang sudah dibuat, termasuk yang belum ditagih.
     *
     * Sebelumnya diskon 2% ditentukan dengan mencocokkan POTONGAN NAMA
     * pelanggan di dalam InvoiceResource, dan penggantiannya baru terjadi
     * saat invoice dibuat. Akibatnya SO tertulis 0% sementara invoice menagih
     * 2%: angkanya benar, tapi dokumen yang dipegang pelanggan dan tagihan
     * yang dikirim tidak cocok. Sekarang diskonnya terlihat sejak di SO.
     */
    protected static function customerDefaultDiscount($customerId): int
    {
        if (! $customerId) {
            return 0;
        }

        return (int) (Customer::find($customerId)?->default_discount ?? 0);
    }

    /**
     * Harga awal sebuah baris SO, diambil dari price list grup pelanggan.
     *
     * Mengembalikan 0 bila harganya tidak ditemukan, dan itu DISENGAJA --
     * keputusan Project Owner, 31 Agustus 2026. Saat membuat SO user memang
     * bebas mengubah harga, jadi nol hanyalah titik awal, bukan kegagalan.
     * Jangan diubah menjadi penolakan.
     *
     * Yang justru diperbaiki adalah momennya: grup yang belum punya price
     * list ditawari membuatnya lebih awal, saat pelanggan atau grupnya baru
     * disimpan, supaya harganya sudah siap sebelum SO pertama dibuat.
     */
    protected static function calculateProductPrice($customerId, $productId): int
    {
        if (! $customerId || ! $productId) {
            return 0;
        }

        $customer = Customer::find($customerId);

        if (! $customer?->customer_group_id) {
            return 0;
        }

        $priceList = PriceList::where('customer_group_id', $customer->customer_group_id)->first();

        if (! $priceList) {
            return 0;
        }

        $priceItem = PriceListItem::where('price_list_id', $priceList->id)
            ->where('product_id', $productId)
            ->first();

        return (int) ($priceItem->price ?? 0);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('so_number')
                    ->label(__('SO Number'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    // Nomor SO langsung membuka halaman cetaknya di tab baru, untuk tangkapan layar user (Owner, 2 November 2026).
                    ->color('warning')
                    ->url(fn (SalesOrder $record): string => route('print.salesorder', $record->id))
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('delivery_date')
                    ->label(__('Delivery Date'))
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('po_number')
                    ->label(__('PO Number'))
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('note')
                    ->label(__('Note'))
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    // Peta warnanya dulu BOHONG di dua arah sekaligus.
                    //
                    // 'prepared' tidak pernah ditulis oleh satu baris kode pun
                    // -- warna untuk keadaan yang tidak ada. Sementara
                    // 'on_delivery', keadaan yang justru paling sering
                    // dilihat, TIDAK ADA di sini sama sekali, sehingga Sales
                    // Order yang sedang dikirim tampil tanpa warna dan
                    // terbaca seperti keadaan yang tidak dikenali.
                    ->colors([
                        'gray' => SalesOrder::STATUS_WAITING,
                        'info' => [SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_ON_DELIVERY],
                        'success' => [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_READY],
                        'danger' => SalesOrder::STATUS_CANCELLED,
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('creator.name')
                    ->label(__('Created By'))
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([

                // Silent date filter, standar modul transaksional (rujukan:
                // CashBookResource) -- default bulan berjalan ADA di form,
                // badge cuma tampil kalau user mengubahnya. Batas akhir =
                // yang terjauh antara hari ini dan tanggal kirim SO terjauh
                // (PlanDateFilter), karena SO bersifat plan dan sering untuk
                // hari esok: keputusan Owner 28 Oktober 2026 (pelatihan, SO
                // untuk tanggal 29 tidak muncul), menggantikan "tanggal 1
                // sampai hari ini" 7 September 2026.
                Tables\Filters\Filter::make('delivery_date')
                    ->form([
                        Forms\Components\DatePicker::make('delivery_from')
                            ->label(__('From Date'))
                            ->default(now()->startOfMonth()),
                        Forms\Components\DatePicker::make('delivery_until')
                            ->label(__('Until Date'))
                            ->default(fn () => \App\Support\PlanDateFilter::until(\App\Models\SalesOrder::class, 'delivery_date')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['delivery_from'] ?? now()->startOfMonth()->toDateString();
                        $until = $data['delivery_until'] ?? \App\Support\PlanDateFilter::until(\App\Models\SalesOrder::class, 'delivery_date')->toDateString();

                        return $query
                            ->when(
                                $from,
                                fn(Builder $query, $date): Builder => $query->whereDate('delivery_date', '>=', $date),
                            )
                            ->when(
                                $until,
                                fn(Builder $query, $date): Builder => $query->whereDate('delivery_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $defaultFrom = now()->startOfMonth()->toDateString();
                        $defaultUntil = \App\Support\PlanDateFilter::until(\App\Models\SalesOrder::class, 'delivery_date')->toDateString();

                        if (($data['delivery_from'] ?? null) && $data['delivery_from'] !== $defaultFrom) {
                            $indicators[] = 'From: ' . \Carbon\Carbon::parse($data['delivery_from'])->format('d M Y');
                        }
                        if (($data['delivery_until'] ?? null) && $data['delivery_until'] !== $defaultUntil) {
                            $indicators[] = 'Until: ' . \Carbon\Carbon::parse($data['delivery_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),

                \App\Filament\Support\MasterSelect::filter(
                    Tables\Filters\SelectFilter::make('customer_id')
                        ->label(__('Customer')),
                    \App\Models\Customer::class,
                ),
                Tables\Filters\TrashedFilter::make()
                    ->visible(fn () => auth()->user()->hasPermission('view_deleted_sales_orders')),
            ])
            ->recordClasses(fn (SalesOrder $record) => match (true) {
                $record->trashed() => 'bg-danger-50 dark:bg-danger-900/20',
                default => null,
            })
            ->headerActions([])
            ->actions([
                // Clickable rows handle editing; no action buttons displayed on the index table.
            ])
            ->recordUrl(fn(SalesOrder $record) => !$record->trashed() ? Pages\EditSalesOrder::getUrl([$record->id]) : null)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(\App\Support\GuardedBulkDelete::action(fn ($order) => in_array($order->status, [SalesOrder::STATUS_WAITING, SalesOrder::STATUS_CANCELLED], true))),
                    // tallies.sales_order_id (unique, RESTRICT) dan
                    // invoices.sales_order_id (RESTRICT) -- sama dengan
                    // ForceDeleteAction di EditSalesOrder. Tanpa ini,
                    // force-delete massal yang menabrak salah satu SO
                    // dengan Tally/Invoice berhenti dengan galat SQL
                    // mentah alih-alih notifikasi ramah.
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->action(function (\Illuminate\Support\Collection $records): void {
                            $ditolak = 0;

                            foreach ($records as $record) {
                                if (! \App\Support\MasterDataDeletion::attempt(
                                    fn () => $record->forceDelete(),
                                    __('Sales Order').' '.$record->so_number,
                                )) {
                                    $ditolak++;
                                }
                            }

                            if ($ditolak > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Some sales orders were not deleted'))
                                    ->body(__(':count sales order(s) still have a Tally or Invoice recorded against them.', ['count' => $ditolak]))
                                    ->danger()
                                    ->send();
                            }
                        }),
                ]),
            ])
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
            'index' => Pages\ListSalesOrders::route('/'),
            'create' => Pages\CreateSalesOrder::route('/create'),
            'edit' => Pages\EditSalesOrder::route('/{record}/edit'),
            'detail-list' => Pages\SalesOrderDetailList::route('/detail-list'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return TrashedRecords::visibleTo(
            parent::getEloquentQuery(),
            'view_deleted_sales_orders',
        );
    }

    public static function getNavigationGroup(): ?string
    {
        return __('SALES');
    }
}
