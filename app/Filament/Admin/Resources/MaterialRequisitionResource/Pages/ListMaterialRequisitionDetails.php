<?php

namespace App\Filament\Admin\Resources\MaterialRequisitionResource\Pages;

use App\Filament\Admin\Resources\MaterialRequisitionResource;
use App\Models\MaterialRequisitionItem;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;

class ListMaterialRequisitionDetails extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = MaterialRequisitionResource::class;

    protected static string $view = 'filament.admin.resources.product-requisition-resource.pages.list-product-requisition-details'; // we can reuse the same empty view

    public function getTitle(): string | \Illuminate\Contracts\Support\Htmlable
    {
        return __('Detail Request Material List');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                MaterialRequisitionItem::query()
                    ->with(['requisition.supplier', 'requisition.user', 'material'])
                    ->whereHas('requisition')
            )
            ->defaultSort('material_requisition_id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('requisition.created_at')
                    ->label(__('Request Date'))
                    ->date('d-M-y')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('requisition.document_number')
                    ->label(__('No. Request'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('requisition.supplier.name')
                    ->label(__('Supplier'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('material.name')
                    ->label(__('Item Name'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('qty')
                    ->label(__('Qty'))
                    ->formatStateUsing(fn ($state, \App\Models\MaterialRequisitionItem $record): string => number_format($record->qtyTampil(), 0, ',', '.').' '.$record->satuanTampil())
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label(__('Price (Rp)'))
                    ->formatStateUsing(fn ($state, \App\Models\MaterialRequisitionItem $record): string => number_format($record->hargaTampil(), 0, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('requisition.status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Draft' => 'gray',
                        'Request' => 'warning',
                        'Waiting' => 'info',
                        'Ordering' => 'primary',
                        'PO Created' => 'success',
                        default => 'secondary',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('requisition.user.name')
                    ->label(__('User'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('note')
                    ->label(__('Notes'))
                    ->limit(50),
            ])
            ->filters([
                // Silent date filter, standar modul transaksional (rujukan:
                // CashBookResource) -- default bulan berjalan ADA di form,
                // badge cuma tampil kalau user mengubahnya. `->when()` wajib
                // di sini: sebelumnya `whereDate(..., $from)` dipanggil
                // langsung tanpa penjaga, jadi begitu field dikosongkan lewat
                // GUI, `whereDate(..., null)` tidak pernah cocok dan SEMUA
                // baris hilang, bukan cuma bulan lain.
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')->label(__('Period start'))->default(now()->startOfMonth()),
                        DatePicker::make('created_until')->label(__('Period end'))->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['created_from'] ?? now()->startOfMonth()->toDateString();
                        $until = $data['created_until'] ?? now()->toDateString();

                        return $query->whereHas('requisition', function ($q) use ($from, $until) {
                            $q->when($from, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                              ->when($until, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                        });
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $defaultFrom = now()->startOfMonth()->toDateString();
                        $defaultUntil = now()->toDateString();

                        if (($data['created_from'] ?? null) && $data['created_from'] !== $defaultFrom) {
                            $indicators[] = 'From: ' . \Carbon\Carbon::parse($data['created_from'])->format('d M Y');
                        }
                        if (($data['created_until'] ?? null) && $data['created_until'] !== $defaultUntil) {
                            $indicators[] = 'Until: ' . \Carbon\Carbon::parse($data['created_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
                SelectFilter::make('supplier')
                    ->label(__('Supplier'))
                    ->relationship('requisition.supplier', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                \Filament\Tables\Actions\Action::make('back')
                    ->label(__('Back'))
                    ->icon('heroicon-o-arrow-left')
                    ->color('secondary')
                    ->url(static::getResource()::getUrl('index')),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('pdf')
                        ->label(fn() => __('PDF'))
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('danger')
                        ->action(function ($livewire) {
                            $records = $livewire->getFilteredTableQuery()->get();
                            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.material-requisition-details-pdf', ['records' => $records]);
                            return response()->streamDownload(fn () => print($pdf->output()), 'Detail_Material' . '_' . now()->format('Y-m-d') . '.pdf');
                        }),
                    \Filament\Tables\Actions\Action::make('excel')
                        ->label(fn() => __('Excel'))
                        ->color('success')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(function ($livewire) {
                            $records = $livewire->getFilteredTableQuery()->get();
                            return response()->streamDownload(function () use ($records) {
                                $writer = new \OpenSpout\Writer\XLSX\Writer();
                                $writer->openToFile('php://output');
                                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Request Date', 'No Request', 'Supplier', 'Item Name', 'Qty', 'Unit', 'Price', 'Status', 'User']));
                                foreach ($records as $record) {
                                    $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                        $record->requisition->created_at ? $record->requisition->created_at->format('Y-m-d') : '',
                                        $record->requisition->document_number ?? '',
                                        $record->requisition->supplier->name ?? '',
                                        $record->material->name ?? '',
                                        (string) $record->qtyTampil(),
                                        $record->satuanTampil(),
                                        (string) $record->hargaTampil(),
                                        $record->requisition->status ?? '',
                                        $record->requisition->user->name ?? '',
                                    ]));
                                }
                                $writer->close();
                            }, 'Detail_Material' . '_' . now()->format('Y-m-d') . '.xlsx');
                        }),
                ])
                ->label(__('Export Data'))
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('success'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('pdf_bulk')
                        ->label(fn() => __('PDF'))
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('danger')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.material-requisition-details-pdf', ['records' => $records]);
                            return response()->streamDownload(fn () => print($pdf->output()), 'Detail_Material' . '_' . now()->format('Y-m-d') . '.pdf');
                        }),
                                        \Filament\Tables\Actions\BulkAction::make('excel_bulk')
                        ->label(fn() => __('Excel'))
                        ->icon('heroicon-o-document-text')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            return response()->streamDownload(function () use ($records) {
                                $writer = new \OpenSpout\Writer\XLSX\Writer();
                                $writer->openToFile('php://output');
                                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Request Date', 'No Request', 'Supplier', 'Item Name', 'Qty', 'Unit', 'Price', 'Status', 'User']));
                                foreach ($records as $record) {
                                    $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                                        $record->requisition->created_at ? $record->requisition->created_at->format('Y-m-d') : '',
                                        $record->requisition->document_number ?? '',
                                        $record->requisition->supplier->name ?? '',
                                        $record->material->name ?? '',
                                        (string) $record->qtyTampil(),
                                        $record->satuanTampil(),
                                        (string) $record->hargaTampil(),
                                        $record->requisition->status ?? '',
                                        $record->requisition->user->name ?? '',
                                    ]));
                                }
                                $writer->close();
                            }, 'Detail_Material' . '_' . now()->format('Y-m-d') . '.xlsx');
                        }),
                ]),
            ]);
    }
}
