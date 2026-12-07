<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MaterialResource\Pages;
use App\Filament\Admin\Resources\MaterialResource\RelationManagers;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaterialResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('Material Item');
    }

    public static function getNavigationLabel(): string
    {
        return __('Material Items');
    }

    protected static ?string $model = Material::class;

    protected static ?string $cluster = \App\Filament\Clusters\Materials::class;

    protected static \Filament\Pages\SubNavigationPosition $subNavigationPosition = \Filament\Pages\SubNavigationPosition::Top;

    protected static ?string $navigationIcon = 'heroicon-o-cube';
    

    protected static ?int $navigationSort = 1;


    /**
     * Satu aturan, satu rumah untuk halaman Create dan Edit: material yang
     * tidak masuk daftar stok tidak punya stok minimum, jadi disimpan 0
     * (kolomnya wajib terisi; field-nya disembunyikan dan tidak ikut dikirim).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normaliseStockData(array $data): array
    {
        if (! ($data['show_in_stock'] ?? true)) {
            $data['min_stock'] = 0;
        }

        return $data;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Logistic Item Information'))
                    ->schema([
                        Forms\Components\TextInput::make('code')->unique(ignoreRecord: true)
                            ->label(fn() => __('Item Code'))
                            ->placeholder(__('Auto-generated'))
                            ->visibleOn('view')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('name')->warnIfSimilar(\App\Models\Material::class)->unique(ignoreRecord: true)
                            ->label(fn() => __('Item Name'))
                            ->autofocus()
                            ->required()
                            ->maxLength(255)
                            ->extraInputAttributes(['style' => 'text-transform:uppercase'])
                            ->dehydrateStateUsing(fn ($state) => strtoupper($state)),
                        Forms\Components\Select::make('material_unit_id')
                            ->label(fn() => __('Unit'))
                            ->relationship('unit', 'name')
                            ->required()
                            ->createOptionForm(\App\Filament\Support\QuickCreate::schema('materialUnit'))
                            ->createOptionAction(\App\Filament\Support\QuickCreate::action('materialUnit')),
                        Forms\Components\TextInput::make('content_per_unit')
                            ->label(fn() => __('Content per Unit'))
                            ->helperText(__('How many usage units (e.g. pcs) one purchase unit holds. Example: 1 Box of plastic holds 1,000 pcs, so enter 1000. Used to value waste and when a request is filled per pcs; stock and receiving stay in the purchase unit.'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        Forms\Components\Select::make('material_category_id')
                            ->label(fn() => __('Category'))
                            ->relationship('category', 'name')
                            ->required()
                            ->createOptionForm(\App\Filament\Support\QuickCreate::schema('materialCategory'))
                            ->createOptionAction(\App\Filament\Support\QuickCreate::action('materialCategory')),
                        // Stok minimum hanya berarti bagi material yang masuk daftar
                        // stok. Mesin, kulkas, stiker, materai tidak punya batas
                        // minimum, jadi isiannya muncul hanya bila toggle di atasnya
                        // menyala (Owner, 7 Oktober 2026). Bila mati, nilainya
                        // disimpan 0 -- lihat `normaliseStockData()`.
                        Forms\Components\Toggle::make('show_in_stock')
                            ->label(fn() => __('Show in Stock List?'))
                            ->helperText(__('Turn OFF for non-inventory items like Office Supplies.'))
                            ->default(true)
                            ->live()
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_auxiliary')
                            ->label(fn() => __('Auxiliary Material'))
                            ->helperText(__('Turn ON for auxiliary materials (plastic, boxes, labels). Only these appear when filling a Bill of Material or Material Waste.'))
                            ->default(false)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('min_stock')
                            ->label(fn() => __('Min. Stock'))
                            // Bukan type=number: panah naik-turun dan roda tetikus mengubah angkanya tanpa sengaja.
                            // Keyboard angka tetap muncul (inputmode), dan nilai awal 0 terpilih semua saat difokus
                            // sehingga langsung bisa diketik (Owner, 22 Oktober 2026; pola yang sama dengan TOP dan diskon customer).
                            ->extraInputAttributes(['inputmode' => 'numeric', 'class' => 'text-right', 'onfocus' => 'this.select()'])
                            ->rules(['integer', 'min:0'])
                            ->default(0)
                            ->visible(fn (Get $get): bool => (bool) $get('show_in_stock'))
                            ->required(fn (Get $get): bool => (bool) $get('show_in_stock')),
                        Forms\Components\Toggle::make('is_active')
                            ->label(fn() => __('Is Active'))
                            ->default(true)
                            ->columnSpanFull()
                            ->visibleOn('edit'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(fn() => __('Item Code'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(fn() => __('Item Name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label(fn() => __('Category'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('unit.name')
                    ->label(fn() => __('Unit'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('content_per_unit')
                    ->label(fn() => __('Content per Unit'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('min_stock')
                    ->label(fn() => __('Min. Stock'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(fn() => __('Active'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('show_in_stock')
                    ->label(fn() => __('Show in Stock'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_auxiliary')
                    ->label(fn() => __('Auxiliary'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('material_category_id')
                    ->relationship('category', 'name')
                    ->label(fn() => __('Category')),
                Tables\Filters\TernaryFilter::make('show_in_stock')
                    ->label(fn() => __('Show In Stock')),
            ])
            ->defaultSort('name')
            ->actions([
                //
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_excel')
                    ->label(fn() => __('Excel'))
                    ->color('success')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function ($livewire) {
                        $records = $livewire->getFilteredTableQuery()->get();
                        return response()->streamDownload(function () use ($records) {
                            $writer = new \OpenSpout\Writer\XLSX\Writer();
                            $writer->openToFile('php://output');
                            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Item Code', 'Item Name', 'Category', 'Unit', 'Min. Stock', 'Active', 'Show in Stock']));
                            foreach ($records as $record) {
                                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                    $record->code ?? '',
                                    $record->name ?? '',
                                    $record->category?->name ?? '',
                                    $record->unit?->name ?? '',
                                    $record->min_stock ?? 0,
                                    $record->is_active ? 'Yes' : 'No',
                                    $record->show_in_stock ? 'Yes' : 'No',
                                ]));
                            }
                            $writer->close();
                        }, 'Materials.xlsx');
                    }),
            ])
            ->recordUrl(
                fn (\Illuminate\Database\Eloquent\Model $record): string => Pages\EditMaterial::getUrl([$record->id])
            )
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Jalur bulk sebelumnya tidak dijaga sama sekali, beda
                    // dari Delete tunggal di EditMaterial yang sudah
                    // dibungkus MasterDataDeletion. Material yang masih
                    // dipakai (PO, GR, pemakaian) tidak punya satu relasi
                    // tunggal yang murah diperiksa lebih dulu seperti
                    // kategori/satuan -- jadi tiap baris langsung dicoba
                    // lewat MasterDataDeletion::attempt(), yang menampilkan
                    // notifikasinya sendiri per baris yang tertahan.
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            foreach ($records as $record) {
                                \App\Support\MasterDataDeletion::attempt(
                                    fn () => $record->delete(),
                                    __('Material').' '.$record->name,
                                );
                            }
                        }),
                ]),
            ]);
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
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}

