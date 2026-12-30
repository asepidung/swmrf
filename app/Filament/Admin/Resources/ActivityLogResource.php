<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ActivityLogResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function getNavigationGroup(): ?string
    {
        return __('SYSTEM');
    }

    public static function getNavigationLabel(): string
    {
        return __('Activity Log');
    }

    public static function getModelLabel(): string
    {
        return __('Activity Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Activity Logs');
    }

    public static function getSubjectLabel(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        // Dokumen yang nomornya ada di tabel lain, atau tidak punya nomor sendiri (permintaan Owner, 2 November 2026:
        // kolom Target dulu banyak berisi angka id yang tidak terbaca).
        $turunan = match (true) {
            // Invoice juga menyimpan nomor DO-nya; yang ditampilkan nomor invoicenya sendiri.
            $subject instanceof \App\Models\Invoice => $subject->invoice_number,
            $subject instanceof \App\Models\Receivable => $subject->invoice?->invoice_number,
            $subject instanceof \App\Models\RepackValuation => $subject->repack?->doc_no,
            $subject instanceof \App\Models\SalesOrderItem => trim(($subject->salesOrder?->so_number ?? '').' · '.($subject->product?->name ?? ''), ' ·'),
            $subject instanceof \App\Models\DeliveryPlan => trim(($subject->customer?->name ?? '').' · '.($subject->delivery_date ? \Carbon\Carbon::parse($subject->delivery_date)->format('d M Y') : ''), ' ·'),
            $subject instanceof \App\Models\CustomerProductSpec => trim(($subject->customer?->name ?? '').' · '.($subject->product?->name ?? ''), ' ·'),
            $subject instanceof \App\Models\SalesReturnPlanItem => trim(($subject->plan?->plan_number ?? '').' · '.($subject->product?->name ?? ''), ' ·'),
            $subject instanceof \App\Models\BeefStock, $subject instanceof \App\Models\BeefStockMovement,
            $subject instanceof \App\Models\RepackResult, $subject instanceof \App\Models\RepackMaterial,
            $subject instanceof \App\Models\BarcodeCost => trim(($subject->barcode ?? '').' · '.($subject->product?->name ?? ''), ' ·'),
            default => null,
        };

        if (! empty($turunan)) {
            return $turunan;
        }

        // Try common naming fields in order of preference
        foreach (['weighing_number', 'expense_number', 'return_number', 'plan_number', 'mutation_number', 'costing_number', 'payment_number', 'document_number', 'receiving_number', 'doc_no', 'so_number', 'tally_number', 'delivery_order_number', 'receipt_number', 'invoice_number', 'po_number', 'carcass_number', 'cow_number', 'rfid_tag', 'name', 'username', 'bank_name', 'account_number', 'title', 'initial'] as $field) {
            if (!empty($subject->{$field})) {
                return $subject->{$field};
            }
        }

        return (string) $subject->getKey();
    }

    /** Kolom nomor/nama yang dicari tiap jenis data (sama dengan yang dipakai kolom Target). */
    private const KOLOM_LABEL = ['weighing_number', 'expense_number', 'return_number', 'plan_number', 'mutation_number', 'costing_number', 'payment_number', 'document_number', 'receiving_number', 'doc_no', 'so_number', 'tally_number', 'delivery_order_number', 'receipt_number', 'invoice_number', 'po_number', 'carcass_number', 'cow_number', 'rfid_tag', 'name', 'username', 'bank_name', 'account_number', 'title', 'initial'];

    /**
     * @return array<class-string<Model>, array<int, string>>  jenis data yang ada di log => kolom yang dicari
     */
    public static function kolomCariPerJenis(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('activity_log.kolom_cari', 600, function (): array {
            $hasil = [];

            foreach (\Spatie\Activitylog\Models\Activity::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type') as $type) {
                if (! is_string($type) || ! class_exists($type) || ! is_subclass_of($type, Model::class)) {
                    continue;
                }

                $tabel = (new $type)->getTable();
                $kolom = array_values(array_filter(self::KOLOM_LABEL, fn (string $k): bool => \Illuminate\Support\Facades\Schema::hasColumn($tabel, $k)));

                if ($kolom !== []) {
                    $hasil[$type] = $kolom;
                }
            }

            return $hasil;
        });
    }

    public static function getSubjectLabelFromRecord($record): ?string
    {
        if (!$record) {
            return null;
        }

        if ($record->subject) {
            return static::getSubjectLabel($record->subject);
        }

        // Fallback for soft-deleted models or unloaded relations
        if ($record->subject_type && $record->subject_id) {
            $type = $record->subject_type;
            if (class_exists($type)) {
                try {
                    $query = $type::query();
                    if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($type))) {
                        $query->withTrashed();
                    }
                    $model = $query->find($record->subject_id);
                    if ($model) {
                        return static::getSubjectLabel($model);
                    }
                } catch (\Exception $e) {
                    // Ignore query or database errors
                }
            }
        }

        // Data yang sudah terhapus permanen: ambil nomornya dari isi log (data lama/baru) sebelum menyerah ke id.
        $isi = array_merge($record->properties['attributes'] ?? [], $record->properties['old'] ?? []);

        foreach (['barcode', 'expense_number', 'return_number', 'plan_number', 'mutation_number', 'costing_number', 'payment_number', 'weighing_number', 'invoice_number', 'so_number', 'tally_number', 'delivery_order_number', 'receipt_number', 'doc_no', 'name'] as $kolom) {
            if (! empty($isi[$kolom]) && is_string($isi[$kolom])) {
                return $isi[$kolom];
            }
        }

        return $record->subject_id;
    }

    public static function resolveIdToName(string $key, $value): ?string
    {
        $relation = str_replace('_id', '', $key);
        
        // Map causer/user/idusers to User model
        if ($relation === 'causer' || $relation === 'user' || $relation === 'idusers') {
            $fullModelClass = "App\\Models\\User";
        } else {
            $modelName = Str::studly($relation);
            $fullModelClass = "App\\Models\\{$modelName}";
        }

        if (class_exists($fullModelClass)) {
            try {
                $query = $fullModelClass::query();
                if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($fullModelClass))) {
                    $query->withTrashed();
                }
                $model = $query->find($value);
                if ($model) {
                    return static::getSubjectLabel($model) . " (ID: {$value})";
                }
            } catch (\Exception $e) {
                // Ignore query or database errors
            }
        }
        return null;
    }

    public static function formatProperties(array $properties): array
    {
        $formatted = [];
        foreach ($properties as $key => $value) {
            // Humanize the key name (e.g. supplier_id -> Supplier)
            $humanKey = str_replace('_', ' ', $key);
            $humanKey = Str::title($humanKey);
            
            // Translate the key label if translation is available
            $humanKey = __($humanKey);

            if (is_null($value)) {
                $formatted[$humanKey] = '-';
                continue;
            }

            // If it's a foreign key ID, resolve it to a friendly name
            if (str_ends_with($key, '_id') && is_numeric($value)) {
                $resolved = static::resolveIdToName($key, $value);
                if ($resolved) {
                    $formatted[$humanKey] = $resolved;
                    continue;
                }
            }

            if (is_array($value) || is_object($value)) {
                $formatted[$humanKey] = json_encode($value);
            } elseif (is_bool($value)) {
                $formatted[$humanKey] = $value ? __('Yes') : __('No');
            } else {
                $formatted[$humanKey] = (string) $value;
            }
        }
        return $formatted;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Log Information'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Placeholder::make('created_at')
                            ->label(__('Timestamp'))
                            ->content(fn ($record) => $record?->created_at?->format('d-M-Y H:i:s')),
                        Forms\Components\Placeholder::make('causer')
                            ->label(__('User/Triggered By'))
                            ->content(fn ($record) => $record?->causer?->name ?? 'System'),
                        Forms\Components\Placeholder::make('description')
                            ->label(__('Event/Action'))
                            ->content(fn ($record) => $record?->description),
                        Forms\Components\Placeholder::make('log_name')
                            ->label(__('Log Name'))
                            ->content(fn ($record) => $record?->log_name),
                        Forms\Components\Placeholder::make('subject_type')
                            ->label(__('Subject Type'))
                            ->content(fn ($record) => class_basename($record?->subject_type)),
                        Forms\Components\Placeholder::make('subject_label')
                            ->label(__('Target / Document No'))
                            ->content(fn ($record) => static::getSubjectLabelFromRecord($record)),
                    ]),

                Forms\Components\Section::make(__('Data Changes'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\KeyValue::make('properties.old')
                            ->label(__('Old Data'))
                            ->keyLabel(__('Field'))
                            ->valueLabel(__('Value'))
                            ->disabled()
                            ->afterStateHydrated(function (Forms\Components\KeyValue $component, $state) {
                                $component->state(static::formatProperties($state ?? []));
                            })
                            ->visible(fn ($record) => !empty($record?->properties['old']))
                            ->columnSpan(['default' => 1, 'lg' => fn ($record) => empty($record?->properties['attributes']) ? 2 : 1]),
                        Forms\Components\KeyValue::make('properties.attributes')
                            ->label(__('New Data'))
                            ->keyLabel(__('Field'))
                            ->valueLabel(__('Value'))
                            ->disabled()
                            ->afterStateHydrated(function (Forms\Components\KeyValue $component, $state) {
                                $component->state(static::formatProperties($state ?? []));
                            })
                            ->visible(fn ($record) => !empty($record?->properties['attributes']))
                            ->columnSpan(['default' => 1, 'lg' => fn ($record) => empty($record?->properties['old']) ? 2 : 1]),
                    ])
                    ->visible(fn ($record) => !empty($record?->properties['old']) || !empty($record?->properties['attributes'])),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Timestamp'))
                    ->dateTime('d-M-Y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('causer.name')
                    ->label(__('User'))
                    ->default('System')
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('Event'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label(__('Subject'))
                    ->formatStateUsing(fn ($state) => class_basename($state))
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject_label')
                    ->label(__('Target / Document No'))
                    ->getStateUsing(fn ($record) => static::getSubjectLabelFromRecord($record))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        // Semua jenis data yang pernah tercatat dicari lewat nomor dokumen/namanya (30 Desember 2026: nomor Surat Jalan,
                        // SO, Invoice dan sebagainya dulu tidak ketemu karena daftarnya hanya data master).
                        $kolomPerJenis = static::kolomCariPerJenis();

                        return $query->where(function ($q) use ($search, $kolomPerJenis) {
                            $q->where('subject_id', 'like', "%{$search}%");

                            if ($kolomPerJenis === []) {
                                return;
                            }

                            $q->orWhereHasMorph('subject', array_keys($kolomPerJenis), function (Builder $morphQuery, string $type) use ($search, $kolomPerJenis) {
                                if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($type))) {
                                    $morphQuery->withTrashed();
                                }

                                $morphQuery->where(function (Builder $cari) use ($search, $kolomPerJenis, $type): void {
                                    foreach ($kolomPerJenis[$type] as $kolom) {
                                        $cari->orWhere($kolom, 'like', "%{$search}%");
                                    }
                                });
                            });
                        });
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(
                fn (Model $record): string => Pages\ViewActivityLog::getUrl([$record->getKey()]),
            )
            ->filters([
                // Silent date filter, standar modul transaksional (rujukan:
                // CashBookResource) -- default bulan berjalan ADA di form,
                // badge cuma tampil kalau user mengubahnya. Sebelumnya
                // indicateUsing() tidak ada sama sekali, jadi badge SELALU
                // tampil sejak halaman dibuka -- terlihat seperti filter
                // sudah dipilih user, padahal itu cuma nilai bawaan.
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label(__('From Date'))
                            ->default(now()->startOfMonth()),
                        Forms\Components\DatePicker::make('created_until')
                            ->label(__('Until Date'))
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $defaultFrom = now()->startOfMonth()->toDateString();
                        $defaultUntil = now()->toDateString();

                        if (($data['created_from'] ?? null) && $data['created_from'] !== $defaultFrom) {
                            $indicators[] = __('From Date').': '.\Carbon\Carbon::parse($data['created_from'])->format('d M Y');
                        }
                        if (($data['created_until'] ?? null) && $data['created_until'] !== $defaultUntil) {
                            $indicators[] = __('Until Date').': '.\Carbon\Carbon::parse($data['created_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
                Tables\Filters\SelectFilter::make('description')
                    ->label(__('Event'))
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                    ]),
            ])
            ->actions([
                // Clean UI: Clickable rows instead of action buttons
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
            'view' => Pages\ViewActivityLog::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            // Kolom subject_label membaca $record->subject (morphTo) per
            // baris tanpa ini -- sampai N query tambahan per halaman.
            ->with(['subject', 'causer'])
            ->whereNotIn('subject_type', [
                'App\Models\PurchaseCattleItem',
                'App\Models\CattleReceivingItem',
            ])
            // Riwayat akun programmer (yang dilakukannya, dan yang dilakukan terhadap akunnya) hanya terlihat oleh
            // pemiliknya sendiri; lihat HideProgrammerAccounts.
            ->when($hidden = \App\Models\Scopes\HideProgrammerAccounts::hiddenIds(), fn (Builder $query) => $query
                ->where(fn (Builder $q) => $q->whereNull('causer_id')
                    ->orWhere('causer_type', '!=', \App\Models\User::class)
                    ->orWhereNotIn('causer_id', $hidden))
                ->where(fn (Builder $q) => $q->whereNull('subject_id')
                    ->orWhere('subject_type', '!=', \App\Models\User::class)
                    ->orWhereNotIn('subject_id', $hidden)));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()->isProgrammer() || auth()->user()->hasPermission('view_activity_logs');
    }
}
