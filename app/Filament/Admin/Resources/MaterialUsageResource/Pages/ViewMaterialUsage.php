<?php

namespace App\Filament\Admin\Resources\MaterialUsageResource\Pages;

use App\Filament\Admin\Resources\MaterialUsageResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Model;
use Filament\Actions;
use Filament\Notifications\Notification;
use App\Models\MaterialAdjustment;

class ViewMaterialUsage extends ViewRecord
{
    protected static string $resource = MaterialUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('cancel')
                ->label(__('Cancel'))
                ->url(fn() => static::getResource()::getUrl('index'))
                ->color('gray'),
            Actions\Action::make('print')
                ->label(__('Print'))
                ->color('warning')
                ->icon('heroicon-o-printer')
                ->url(fn ($record): string => route('material-usage.print', ['id' => $record->id]))
                ->openUrlInNewTab(),
            // Batalkan pemakaian MANUAL (MA#) saja; pemakaian lain dibatalkan lewat dokumen asalnya (Ayah, 9 Des 2026).
            Actions\Action::make('cancel_usage')
                ->label(__('Cancel usage'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn ($record): bool => $record->usageable instanceof MaterialAdjustment && ! $record->usageable->isCancelled())
                ->authorize(fn (): bool => auth()->user()?->isProgrammer() || (auth()->user()?->hasPermission('delete_material_usages') ?? false))
                ->requiresConfirmation()
                ->modalDescription(__('The stock of every material in this document is returned. The document stays, marked as cancelled.'))
                ->form([
                    \Filament\Forms\Components\TextInput::make('reason')
                        ->label(__('Reason'))
                        ->required()
                        ->maxLength(255),
                ])
                ->action(function ($record, array $data) {
                    $galat = $record->usageable->cancel($data['reason']);

                    if ($galat) {
                        Notification::make()->title(__('Failed'))->body($galat)->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('Usage cancelled, stock returned'))->success()->send();
                    $this->redirect(static::getResource()::getUrl('view', ['record' => $record]));
                }),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make(__('Process Details'))
                    ->schema([
                        Infolists\Components\TextEntry::make('usageable_type')
                            ->label(__('Process Type'))
                            ->formatStateUsing(fn ($state) => class_basename($state))
                            ->badge()
                            ->color(fn ($state) => match (class_basename($state)) {
                                'Boning' => 'info',
                                'Repack' => 'warning',
                                'MaterialAdjustment' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('usageable.doc_no')
                            ->label(__('Document Number'))
                            ->default(fn (Model $record) => $record->usageable_id),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label(__('Usage Date'))
                            ->date('d M Y H:i'),
                        Infolists\Components\TextEntry::make('material_count')
                            ->label(__('Material Items Count')),
                        Infolists\Components\TextEntry::make('total_qty')
                            ->label(__('Total Qty')),
                        Infolists\Components\TextEntry::make('cancelled_info')
                            ->label(__('Cancelled'))
                            ->color('danger')
                            ->weight('bold')
                            ->visible(fn (Model $record): bool => (bool) $record->is_cancelled)
                            ->state(function (Model $record): string {
                                $doc = $record->usageable;

                                if (! $doc instanceof MaterialAdjustment || ! $doc->isCancelled()) {
                                    return __('Cancelled');
                                }

                                return $doc->cancelled_at?->format('d M Y H:i').' - '.($doc->cancelledBy?->name ?? '-').': '.$doc->cancel_reason;
                            })
                            ->columnSpanFull(),
                    ])->columns(3),
                    
                Infolists\Components\Section::make(__('Material Usage Details'))
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('usages')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('material.name')
                                    ->label(__('Material')),
                                Infolists\Components\TextEntry::make('qty')
                                    ->label(__('Qty'))
                                    ->color('danger'),
                                Infolists\Components\TextEntry::make('note')
                                    ->label(__('Note')),
                            ])
                            ->columns(3)
                    ])
            ]);
    }
}
