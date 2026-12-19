<?php

namespace App\Filament\Admin\Resources;

use App\Support\DocumentNumber;

use App\Filament\Admin\Resources\BoningResource\Pages;
use App\Models\Boning;
use App\Models\Carcass;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;

class BoningResource extends Resource
{
    protected static ?string $model = Boning::class;

    protected static ?string $navigationIcon = 'heroicon-o-scissors';
    
    public static function getNavigationGroup(): ?string
    {
        return __('PRODUCTION');
    }

    public static function getNavigationLabel(): string
    {
        return __('Boning');
    }

    public static function getModelLabel(): string
    {
        return __('Boning');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Bonings');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Boning Document'))
                    ->schema([
                        Forms\Components\TextInput::make('doc_no')
                            ->label(__('Batch Number'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->default(function () {
                                $currentYear = date('Y');
                                // Pratinjau nomor berikutnya. Memakai jalur yang SAMA dengan
                                // penyimpanannya, supaya yang ditampilkan tidak pernah
                                // berbeda dari yang akhirnya tersimpan.
                                return DocumentNumber::next(
                                    query: Boning::withTrashed(),
                                    column: 'doc_no',
                                    prefix: 'BN'.date('y'),
                                    padding: 3,
                                );
                            })
                            ->readOnly(),

                        Forms\Components\DatePicker::make('boning_date')
                            ->label(__('Boning Date'))
                            ->required()
                            ->default(now()),

                        // Keputusan Owner, 7 September 2026: autofocus di
                        // tanggal mengganggu -- tanggal sudah terisi default
                        // hari ini, sedangkan Note yang paling sering diisi
                        // manual duluan.
                        Forms\Components\Textarea::make('note')
                            ->label(__('Note'))
                            ->autofocus()
                            ->columnSpanFull(),

                        // Tidak ikut disimpan dari form (`dehydrated(false)`): field
                        // tersembunyi tetap bisa diisi dari browser. Nilai awalnya
                        // datang dari bawaan kolom dan `Boning::booted()` (audit
                        // pra-rilis 14 November 2026, S-04).
                        Forms\Components\Hidden::make('status')
                            ->default('OPEN')
                            ->dehydrated(false),

                        Forms\Components\Hidden::make('created_by')
                            ->default(fn() => Auth::id())
                            ->dehydrated(false),
                    ])->columns(2),

                Forms\Components\Section::make(__('Select Carcasses for Boning'))
                    ->schema([
                        Forms\Components\Repeater::make('carcasses')
                            ->relationship('carcasses')
                            ->disabledOn('edit')
                            ->schema([
                                Forms\Components\Select::make('carcass_id')
                                    ->label(__('Carcass Number'))
                                    ->options(function (\Filament\Forms\Get $get, ?\Illuminate\Database\Eloquent\Model $record) {
                                        $query = Carcass::query();
                                        // Karkas hasil impor legacy dianggap sudah di-boning (keputusan Owner, 22 Oktober 2026).
                                        $query->where('legacy_boned', false);
                                        
                                        $parentBoningId = $get('../../id');

                                        // 1. Saring karkas yang sudah dipakai boning LAIN mana pun (terbuka maupun terkunci), supaya satu karkas
                                        // tidak masuk dua boning (B-01).
                                        $query->whereDoesntHave('boningCarcasses.boning', function ($q) use ($parentBoningId) {
                                            if ($parentBoningId) {
                                                $q->where('id', '!=', $parentBoningId);
                                            }
                                        });

                                        // 2. Batasi hanya karkas dalam 3 hari terakhir (mengakomodasi akhir pekan) agar dropdown bersih
                                        $threeDaysAgo = now()->subDays(3)->startOfDay();
                                        $query->where(function ($q) use ($threeDaysAgo, $record) {
                                            $q->where('kill_date', '>=', $threeDaysAgo);
                                            
                                            // 3. Selalu sertakan karkas yang saat ini sedang dipilih pada baris ini (untuk edit mode)
                                            if ($record && $record->carcass_id) {
                                                $q->orWhere('id', $record->carcass_id);
                                            }
                                        });

                                        return $query->pluck('carcass_number', 'id');
                                    })
                                    ->required()
                                    ->searchable()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            ])
                            ->addActionLabel(__('Add Another Carcass'))
                            ->columns(1)
                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->recordUrl(null)
            ->columns([
                Tables\Columns\TextColumn::make('doc_no')
                    ->label(__('Batch Number'))
                    ->searchable()
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('boning_date')
                    ->label(__('Boning Date'))
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('supplier_names')
                    ->label(__('Supplier'))
                    ->getStateUsing(function (Boning $record) {
                        $carcassIds = $record->carcasses->pluck('carcass_id')->toArray();
                        if (empty($carcassIds)) return '-';
                        $suppliers = DB::table('carcasses')
                            ->whereIn('carcasses.id', $carcassIds)
                            ->join('cattle_weighings', 'carcasses.cattle_weighing_id', '=', 'cattle_weighings.id')
                            ->join('cattle_receivings', 'cattle_weighings.cattle_receiving_id', '=', 'cattle_receivings.id')
                            ->join('suppliers', 'cattle_receivings.supplier_id', '=', 'suppliers.id')
                            ->pluck('suppliers.name');
                        return implode(', ', array_unique($suppliers->toArray()));
                    }),

                Tables\Columns\TextColumn::make('total_cattle')
                    ->label(__('Total Cattle'))
                    ->getStateUsing(function (Boning $record) {
                        $carcassIds = $record->carcasses->pluck('carcass_id')->toArray();
                        if (empty($carcassIds)) return 0;
                        return DB::table('carcass_items')->whereIn('carcass_id', $carcassIds)->count();
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('Created By'))
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('note')
                    ->label(__('Note'))
                    ->limit(50)
                    ->searchable(),
            ])
            ->filters([
                // Silent date filter, standar modul transaksional (rujukan:
                // CashBookResource) -- default bulan berjalan ADA di form,
                // badge cuma tampil kalau user mengubahnya.
                Tables\Filters\Filter::make('boning_date')
                    ->form([
                        Forms\Components\DatePicker::make('boning_from')
                            ->label(__('From Date'))
                            ->default(now()->startOfMonth()),
                        Forms\Components\DatePicker::make('boning_until')
                            // Tanpa batas atas bawaan: boning bertanggal besok (dibuat hari ini) tetap tampil (Owner, 7 Des 2026).
                            ->label(__('Until Date')),
                    ])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        $from = $data['boning_from'] ?? now()->startOfMonth()->toDateString();
                        $until = $data['boning_until'] ?? null;

                        return $query
                            ->when($from, fn($q, $date) => $q->whereDate('boning_date', '>=', $date))
                            ->when($until, fn($q, $date) => $q->whereDate('boning_date', '<=', $date));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $defaultFrom = now()->startOfMonth()->toDateString();

                        if (($data['boning_from'] ?? null) && $data['boning_from'] !== $defaultFrom) {
                            $indicators[] = __('From Date') . ': ' . \Carbon\Carbon::parse($data['boning_from'])->format('d M Y');
                        }
                        if (($data['boning_until'] ?? null) ) {
                            $indicators[] = __('Until Date') . ': ' . \Carbon\Carbon::parse($data['boning_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordUrl(
                fn (Boning $record): ?string => static::getUrl('view', ['record' => $record->id])
            )
            ->actions([
                Tables\Actions\Action::make('reopen_for_costing')
                    ->label(__('Open for costing'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->modalHeading(__('Open this imported boning for costing'))
                    ->modalDescription(__('Imported bonings are kept out of Draft Costing. Use this only for an exceptional case, for example a boning that really needs costing after go-live.'))
                    ->visible(fn (Boning $record): bool => $record->legacy_imported && ! $record->trashed() && (auth()->user()?->hasPermission('reopen_boning_for_costing') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->hasPermission('reopen_boning_for_costing') ?? false)
                    ->form([
                        Forms\Components\Textarea::make('reason')->label(__('Reason'))->required()->maxLength(500),
                    ])
                    ->action(function (Boning $record, array $data): void {
                        $record->reopenForCosting((string) $data['reason']);

                        Notification::make()->title(__('Boning opened for costing'))->success()->send();
                    }),
/* 1. Tombol Lock */
                Tables\Actions\Action::make('lock')
                    // Ikon dan warna menggambarkan KEADAAN, bukan aksinya:
                    // hijau-terbuka berarti dokumen ini masih bisa diubah,
                    // merah-tertutup berarti sudah terkunci. Sama seperti
                    // GR Beef dan GR Material. Menggambarkan aksi justru
                    // menyesatkan -- gembok tertutup merah pada dokumen yang
                    // BELUM terkunci terbaca seolah dokumennya sudah dikunci.
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->iconButton()
                    ->tooltip(__('Lock Data'))
                    ->requiresConfirmation()
                    ->modalHeading(__('Lock Boning Data'))
                    ->modalDescription(__('Are you sure you want to lock this data? Once locked, you cannot modify it.'))
                    ->action(function (Boning $record) {
                        try {
                            $record->lock();
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title(__('Failed'))->body($e->getMessage())->danger()->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('Data locked successfully'))
                            ->success()
                            ->send();

                        return redirect(static::getUrl('index'));
                    })
                    ->hidden(fn(Boning $record) => !auth()->user()->hasPermission('lock_bonings') || $record->kunci),

                /* 2. Tombol Unlock */
                Tables\Actions\Action::make('unlock')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->iconButton()
                    ->tooltip(__('Unlock Data'))
                    ->requiresConfirmation()
                    ->modalHeading(__('Unlock Boning Data'))
                    ->modalDescription(__('Are you sure you want to unlock this data? It will become editable again.'))
                    ->action(function (Boning $record) {
                        try {
                            $record->unlock();
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title(__('Failed'))->body($e->getMessage())->danger()->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('Data unlocked successfully'))
                            ->success()
                            ->send();

                        return redirect(static::getUrl('index'));
                    })
                    ->hidden(fn(Boning $record) => !auth()->user()->hasPermission('lock_bonings') || !$record->kunci || $record->costing?->status === \App\Models\Costing::STATUS_LOCKED),

                /* Tambah karkas susulan ke boning yang belum dikunci */
                Tables\Actions\Action::make('addCarcass')
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->iconButton()
                    ->tooltip(__('Add Carcass'))
                    ->modalHeading(fn (Boning $record): string => __('Add Carcass').' - '.$record->doc_no)
                    ->form(static::addCarcassForm())
                    ->action(fn (Boning $record, array $data) => static::addCarcassTo($record, $data))
                    ->hidden(fn (Boning $record) => ! auth()->user()?->hasPermission('edit_bonings') || $record->kunci),

                /* 3. Tombol Input Material Usage */
                Tables\Actions\Action::make('materialUsage')
                    ->icon('heroicon-o-square-3-stack-3d')
                    ->color('info')
                    ->iconButton()
                    ->tooltip(fn (Boning $record): string => $record->kunci ? __('View Material Usage') : __('Input Material Usage'))
                    ->url(fn(Boning $record): string => static::getUrl('material-usage', ['record' => $record->id])),

                /* 4. Tombol Custom Labeling (Detail Label/Buat Label) */
                Tables\Actions\Action::make('labeling')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip(fn(Boning $record) => $record->kunci ? __('Detail Label') : __('Create Label'))
                    ->url(fn(Boning $record): string => static::getUrl('labeling', ['record' => $record])),

                /* 5. Tombol Hapus */
                Tables\Actions\DeleteAction::make()
                    ->iconButton()
                    ->tooltip(__('Delete Data'))
                    ->hidden(fn(Boning $record) => ! auth()->user()?->hasPermission('delete_bonings')
                        || $record->kunci
                        || $record->items()->exists()),
            ]);
    }

    /** Pilihan karkas = persis yang masih menunggu di Draft Boning. */
    public static function addCarcassForm(): array
    {
        return [
            Forms\Components\Select::make('carcass_ids')
                ->label(__('Carcass Number'))
                ->multiple()
                ->required()
                ->options(fn (): array => Carcass::query()->waitingForBoning()->withCount('items')->orderByDesc('kill_date')->orderByDesc('id')->get()
                    ->mapWithKeys(fn (Carcass $c): array => [$c->id => $c->carcass_number.' - '.$c->kill_date?->format('d M Y').' - '.$c->items_count.' '.__('Head')])
                    ->all())
                // Daftar kosong dulu hanya menampilkan "Start typing to search...", sehingga dikira rusak (16 Desember 2026).
                ->searchPrompt(__('No carcass is waiting. Every carcass is already in a boning, or has not been made yet.'))
                ->helperText(fn (): string => Carcass::query()->waitingForBoning()->exists()
                    ? __('Only carcasses that are still waiting in Draft Boning are listed.')
                    : __('No carcass is waiting. Every carcass is already in a boning, or has not been made yet.')),
        ];
    }

    public static function addCarcassTo(Boning $record, array $data): void
    {
        try {
            $record->addCarcasses($data['carcass_ids'] ?? []);
        } catch (\RuntimeException $e) {
            report($e);
            Notification::make()->title(__('Failed'))->body($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('Carcass added to the boning.'))->success()->send();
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
            'index' => Pages\ListBonings::route('/'),
            'draft' => Pages\DraftBoning::route('/draft'),
            'create' => Pages\CreateBoning::route('/create'),
            'view' => Pages\ViewBoning::route('/{record}'),
            'edit' => Pages\EditBoning::route('/{record}/edit'),
            'labeling' => Pages\LabelingBoning::route('/{record}/labeling'),
            'material-usage' => Pages\MaterialUsageBoning::route('/{record}/material-usage'),
        ];
    }
}
