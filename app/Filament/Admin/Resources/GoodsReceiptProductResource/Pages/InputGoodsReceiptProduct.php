<?php

namespace App\Filament\Admin\Resources\GoodsReceiptProductResource\Pages;

use App\Filament\Admin\Resources\GoodsReceiptProductResource;
use App\Models\GoodsReceiptProduct;
use Filament\Resources\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Forms;
use Filament\Actions;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;

class InputGoodsReceiptProduct extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = GoodsReceiptProductResource::class;

    protected static string $view = 'filament.admin.resources.goods-receipt-product-resource.pages.input-goods-receipt-product';

    public GoodsReceiptProduct $record;
    public ?array $data = [];

    public function mount(GoodsReceiptProduct $record): void
    {
        $this->record = $record;

        $this->form->fill([
            'receive_date' => $record->receive_date ?? now()->format('Y-m-d'),
            'supplier_name' => $record->supplier->name ?? '-',
            'sj_number' => $record->sj_number,
            'po_number' => $record->purchaseProduct->po_number ?? '-',
            'note' => $record->note,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\DatePicker::make('receive_date')
                            ->label(__('Receiving Date'))
                            ->required()
                            ->disabled(fn () => $this->record->is_locked),
                        Forms\Components\TextInput::make('supplier_name')
                            ->label(__('Supplier Name'))
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('sj_number')
                            ->label(__('Delivery Number'))
                            ->placeholder(__('Leave it empty if there is none'))
                            ->disabled(fn () => $this->record->is_locked),
                        Forms\Components\TextInput::make('po_number')
                            ->label(__('PO Number'))
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('note')
                            ->label(__('Note for this goods receipt'))
                            ->placeholder(__('Note for this goods receipt'))
                            ->columnSpanFull()
                            ->disabled(fn () => $this->record->is_locked),
                    ])
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('Back'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn () => GoodsReceiptProductResource::getUrl('index')),


            Actions\Action::make('print')
                ->tooltip(__('Print'))
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->hiddenLabel()
                ->hidden(fn () => ! $this->record->items()->exists())
                // Belum dikunci: tombol tetap bisa diklik, tapi hanya memberi tahu kenapa belum bisa dicetak (Ayah, 18 Desember 2026).
                ->url(fn () => $this->record->is_locked ? route('goods-receipt-product.print', $this->record) : null)
                ->openUrlInNewTab()
                ->action(fn () => Notification::make()
                    ->title(__('GR not locked yet'))
                    ->body(__('The data cannot be confirmed yet, so it cannot be printed. Lock this goods receipt first.'))
                    ->warning()
                    ->send()),

            Actions\Action::make('delete')
                ->tooltip(__('Delete'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->hiddenLabel()
                ->requiresConfirmation()
                ->modalHeading(__('Delete Goods Receipt'))
                ->modalDescription(__('Delete this goods receipt?'))
                ->hidden(fn () => $this->record->items()->exists())
                // Izinnya SUDAH ADA dan sudah di-seed sejak awal --
                // `delete_goods_receipt_products` -- hanya tidak pernah
                // diperiksa di sini. Yang tercentang di form Hak Akses karena
                // itu tidak berpengaruh apa-apa pada tombol ini.
                ->visible(fn (): bool => auth()->user()?->isProgrammer()
                    || (auth()->user()?->hasPermission('delete_goods_receipt_products') ?? false))
                ->action(fn () => $this->deleteGr()),
        ];
    }

    public function saveGr(): void
    {
        if (! (auth()->user()?->isProgrammer() || (auth()->user()?->hasPermission('edit_goods_receipt_products') ?? false))) {
            Notification::make()->title(__('You do not have permission to do this.'))->danger()->send();
            return;
        }

        if ($this->record->is_locked) {
            Notification::make()->title(__('This goods receipt is locked, so it cannot be saved.'))->warning()->send();
            return;
        }

        $this->validate();

        $formData = $this->form->getState();

        DB::beginTransaction();
        try {
            $this->record->update([
                'receive_date' => $formData['receive_date'],
                'sj_number' => $formData['sj_number'],
                'note' => $formData['note'] ?? null,
            ]);

            if ($this->record->purchaseProduct) {
                $this->record->purchaseProduct->update(['status' => 'completed']);
            }

            DB::commit();

            Notification::make()->title(__('Goods receipt header saved'))->success()->send();
            $this->record->refresh();
            $this->dispatch('open-modal', id: 'next-step-modal');
        } catch (\Exception $e) {
            report($e);
            DB::rollBack();
            Notification::make()->title('Error: ' . $e->getMessage())->danger()->send();
        }
    }

    public function lockGr(): void
    {
        // Sebelumnya method ini nol pemeriksaan izin -- bukan cuma
        // longgar, method Livewire publik biasa yang bisa dipanggil
        // langsung terlepas dari tombol "Lock" di tabel Resource yang
        // sudah benar mensyaratkan `lock_goods_receipt_products`.
        if (! (auth()->user()?->isProgrammer() || (auth()->user()?->hasPermission('lock_goods_receipt_products') ?? false))) {
            Notification::make()->title(__('You do not have permission to do this.'))->danger()->send();
            return;
        }

        if ($this->record->is_locked) {
            return;
        }

        DB::beginTransaction();
        try {
            // Baris GR dikunci dan dibaca ULANG sebelum ditulis -- tanpa
            // ini, scan()/create() yang sedang berjalan bersamaan bisa
            // menyelipkan item SESUDAH Payable-nya dihitung dari baris
            // ini, membuat nominal utang ke supplier tidak lagi cocok
            // dengan isi GR yang sebenarnya.
            $locked = GoodsReceiptProduct::whereKey($this->record->id)->lockForUpdate()->first();

            if (! $locked || $locked->is_locked) {
                DB::rollBack();

                return;
            }

            $locked->update(['is_locked' => true]);
            $this->record->is_locked = true;

            // Generate account payable
            \App\Models\Payable::generateForGoodsReceiptProduct($locked);

            DB::commit();

            Notification::make()->title(__('Goods Receipt locked'))->success()->send();
            $this->redirect(GoodsReceiptProductResource::getUrl('index'));
        } catch (\Exception $e) {
            report($e);
            DB::rollBack();
            Notification::make()->title('Error: ' . $e->getMessage())->danger()->send();
        }
    }

    public function deleteGr(): void
    {
        // Tombol header-nya sudah benar mensyaratkan
        // `delete_goods_receipt_products`, tapi method di baliknya sendiri
        // tidak -- bisa dipanggil langsung terlepas dari tombolnya.
        if (! (auth()->user()?->isProgrammer() || (auth()->user()?->hasPermission('delete_goods_receipt_products') ?? false))) {
            Notification::make()->title(__('You do not have permission to do this.'))->danger()->send();
            return;
        }

        if ($this->record->items()->exists()) {
            Notification::make()->title(__('This goods receipt already has items, so it cannot be deleted.'))->warning()->send();
            return;
        }

        DB::beginTransaction();
        try {
            if ($this->record->purchaseProduct) {
                $this->record->purchaseProduct->update(['status' => 'pending']);
            }

            $this->record->forceDelete();

            DB::commit();

            Notification::make()->title(__('Goods receipt deleted; its purchase order is pending again.'))->success()->send();
            $this->redirect(GoodsReceiptProductResource::getUrl('index'));
        } catch (\Exception $e) {
            report($e);
            DB::rollBack();
            Notification::make()->title('Error: ' . $e->getMessage())->danger()->send();
        }
    }

    public function goScan(): void
    {
        $this->redirect(GoodsReceiptProductResource::getUrl('scan', ['record' => $this->record->id]));
    }

    public function goLabel(): void
    {
        $this->redirect(GoodsReceiptProductResource::getUrl('labeling', ['record' => $this->record->id]));
    }

    public function getPoItemsWithReceiptProperty()
    {
        $poItems = $this->record->purchaseProduct->items()->with('product')->get();
        
        $receivedData = $this->record->items()
            ->select('product_id', DB::raw('SUM(weight) as total_weight'), DB::raw('SUM(qty_pcs) as total_pcs'))
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        return $poItems->map(function ($poItem) use ($receivedData) {
            $received = $receivedData->get($poItem->product_id);
            return [
                'product_name' => $poItem->product->name,
                'order_qty' => $poItem->qty,
                'receive_weight' => $received ? $received->total_weight : 0,
                'receive_pcs' => $received ? $received->total_pcs : 0,
            ];
        });
    }

    public function getTableTotalsProperty()
    {
        $poItemsWithReceipt = $this->poItemsWithReceipt;
        return [
            'total_order_qty' => $poItemsWithReceipt->sum('order_qty'),
            'total_receive_weight' => $poItemsWithReceipt->sum('receive_weight'),
            'total_receive_pcs' => $poItemsWithReceipt->sum('receive_pcs'),
        ];
    }

    public function getHasItemsProperty(): bool
    {
        return $this->record->items()->exists();
    }
}
