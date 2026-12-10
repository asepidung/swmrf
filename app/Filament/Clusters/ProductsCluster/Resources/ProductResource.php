<?php

namespace App\Filament\Clusters\ProductsCluster\Resources;

use App\Filament\Clusters\ProductsCluster;
use App\Filament\Clusters\ProductsCluster\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Pages\SubNavigationPosition;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    // Sub-menu cluster wajib di atas, bukan di samping.
    protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static ?string $cluster = ProductsCluster::class;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('Beef');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Beef');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Basic Information'))
                    ->schema([
                        Forms\Components\Radio::make('structure_type')
                            ->label(fn() => __('Product Structure'))
                            ->options([
                                'main' => __('Main Beef'),
                                'sub' => __('Sub Beef / Variant'),
                            ])
                            ->default('main')
                            ->live()
                            ->disabled(fn ($context) => $context === 'edit')
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                                if ($get('structure_type') === 'main') {
                                    $set('parent_id', null);
                                }
                                static::updateCode($set, $get);
                            }),

                        \App\Filament\Support\MasterSelect::server(
                            Forms\Components\Select::make('parent_id')
                                ->label(fn() => __('Parent Beef')),
                            \App\Models\Product::class,
                            // Hanya produk induk (yang bukan varian dari produk lain).
                            scope: fn (Builder $query) => $query->whereNull('parent_id'),
                            dependsOn: [],
                        )
                            ->live()
                            ->disabled(fn ($context) => $context === 'edit')
                            ->visible(fn (Forms\Get $get) => $get('structure_type') === 'sub')
                            ->required(fn (Forms\Get $get) => $get('structure_type') === 'sub')
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if ($state) {
                                    $parent = Product::find($state);
                                    if ($parent) {
                                        $set('category_id', $parent->category_id);
                                    }
                                }
                                static::updateCode($set, $get);
                            }),

                        Forms\Components\Select::make('category_id')
                            ->label(fn() => __('Category'))
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (Forms\Get $get, $context) => $context === 'edit' || $get('structure_type') === 'sub')
                            ->dehydrated()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                                static::updateCode($set, $get);
                            })
                            ->createOptionForm(\App\Filament\Support\QuickCreate::schema('productCategory'))
                            ->createOptionAction(fn (Forms\Components\Actions\Action $action) => (\App\Filament\Support\QuickCreate::action('productCategory'))($action)->color('warning')),

                        Forms\Components\TextInput::make('name')->warnIfSimilar(\App\Models\Product::class)
                            ->label(fn() => __('Product Name'))
                            ->autofocus()
                            ->required()
                            ->unique(ignorable: fn ($record) => $record)
                            ->validationMessages([
                                'unique' => __('This name is already registered. Use another one.'),
                            ])
                            ->maxLength(255)
                            ->extraInputAttributes(['style' => 'text-transform:uppercase']),

                        Forms\Components\TextInput::make('code')
                            ->label(fn() => __('Beef Code'))
                            ->required()
                            ->disabled()
                            ->dehydrated()
                            ->unique(ignorable: fn ($record) => $record),

                        Forms\Components\TextInput::make('max_label_weight')
                            ->label(fn() => __('Usual maximum weight per label (kg)'))
                            ->helperText(fn() => __('Above this the operator is asked to confirm the weight. Leave empty for 30 kg.'))
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(\App\Support\BarcodeSegments::BERAT_MAKS)
                            ->placeholder('30'),

                        Forms\Components\TextInput::make('fallback_cost_per_kg')
                            ->label(fn() => __('Fallback cost per kg'))
                            ->helperText(fn() => __('Used only for sales returns and stock take findings when the product has no valued stock to average. Leave empty if unknown.'))
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp'),

                        Forms\Components\Toggle::make('is_active')
                            ->label(fn() => __('Set Active'))
                            ->default(true)
                            ->visibleOn('edit'),

                        // Offal dan kulit tidak ikut menanggung overhead costing (Owner, 15 Oktober 2026). Dulu tanda ini
                        // hanya bisa diisi lewat migrasi, sehingga produk yang dibuat belakangan tidak pernah bertanda.
                        Forms\Components\Toggle::make('excluded_from_overhead')
                            ->label(fn() => __('Excluded from overhead'))
                            ->helperText(fn() => __('Turn ON for offal and hides: costing does not add overhead per kg to these products.'))
                            ->default(false),
                    ])->columns(2),

                // BOM sebagai baris-baris di form ini (#507), bukan panel modal.
                ProductResource\Forms\BillOfMaterialSection::make(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(fn() => __('Beef Code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(fn() => __('Product Name'))
                    ->searchable()
                    ->sortable()
                    ->description(function (Product $record) {
                        if ($record->structure_type === 'main') {
                            return __('Main Beef');
                        }
                        if ($record->structure_type === 'sub' && $record->parent) {
                            return __('Variant of') . ': ' . $record->parent->name;
                        }
                        return null;
                    }),

                Tables\Columns\TextColumn::make('category.name')
                    ->label(fn() => __('Category'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label(fn() => __('Set Active'))
                    // Sakelar menulis langsung ke basis data; izin LIHAT tidak cukup (PRD-01).
                    ->disabled(fn () => ! (auth()->user()?->hasPermission('edit_products') ?? false)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label(fn() => __('Category')),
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
                            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Beef Code', 'Product Name', 'Structure', 'Category', 'Active']));
                            foreach ($records as $record) {
                                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                    $record->code ?? '',
                                    $record->name ?? '',
                                    $record->structure_type === 'main' ? 'Main' : 'Variant of: ' . ($record->parent?->name ?? ''),
                                    $record->category?->name ?? '',
                                    $record->is_active ? 'Yes' : 'No',
                                ]));
                            }
                            $writer->close();
                        }, 'Beefs.xlsx');
                    }),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('billOfMaterials'))
            ->defaultSort('name')
            ->actions([
                // Baris yang bisa diklik tetap membuka halaman Edit. Satu-satunya
                // tombol: BOM (Owner, 7 Oktober 2026), supaya bahan produk bisa
                // diisi dari daftar tanpa membuka tiap produk.
                ProductResource\Forms\BillOfMaterialSection::tableAction(),
            ])
            ->recordUrl(
                fn (Product $record): string => Pages\EditProduct::getUrl([$record->id])
            )
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Kembar dengan MaterialResource -- lihat penjelasan di sana.
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            foreach ($records as $record) {
                                \App\Support\MasterDataDeletion::attempt(
                                    fn () => $record->delete(),
                                    __('Product').' '.$record->name,
                                );
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    public static function updateCode(callable $set, callable $get): void
    {
        $structureType = $get('structure_type');

        if ($structureType === 'main') {
            $categoryId = $get('category_id');
            if (!$categoryId) {
                $set('code', null);
                return;
            }

            $category = \App\Models\ProductCategory::find($categoryId);
            if (!$category || !$category->prefix) {
                $set('code', null);
                return;
            }

            $prefix = (string) $category->prefix;
            $prefixLen = strlen($prefix);

            $maxUrut = Product::where('category_id', $categoryId)
                ->whereNull('parent_id')
                ->get()
                ->map(function ($product) use ($prefix, $prefixLen) {
                    $code = $product->code;
                    if (str_starts_with($code, $prefix) && str_ends_with($code, '00') && strlen($code) === ($prefixLen + 5)) {
                        return (int) substr($code, $prefixLen, 3);
                    }
                    return 0;
                })
                ->max() ?? 0;

            $nomorUrut = $maxUrut + 1;
            // e.g. prefix 1, urut 1 -> 100100 (prefix + 001 + 00)
            $code = $prefix . sprintf('%03d', $nomorUrut) . '00';
            $set('code', $code);
        } elseif ($structureType === 'sub') {
            $parentId = $get('parent_id');
            if (!$parentId) {
                $set('code', null);
                return;
            }

            $parent = Product::find($parentId);
            if (!$parent || !$parent->code) {
                $set('code', null);
                return;
            }

            $parentCode = (int) $parent->code;
            $count = Product::where('parent_id', $parentId)->count();

            $nextCode = (string) ($parentCode + $count + 1);

            // Collision check
            while (Product::where('code', $nextCode)->exists()) {
                $count++;
                $nextCode = (string) ($parentCode + $count + 1);
            }

            $set('code', $nextCode);
        } else {
            $set('code', null);
        }
    }
}

