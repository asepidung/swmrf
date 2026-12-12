<?php

namespace App\Filament\Admin\Resources\TallyResource\Pages;

use App\Filament\Admin\Resources\TallyResource;
use App\Support\PenyiapanBarang;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Url;

/** Penyiapan barang per tanggal kirim: pesan, sudah di-tally, sisa (Ayah, 12 Desember 2026). */
class Preparation extends Page
{
    protected static string $resource = TallyResource::class;

    protected static string $view = 'filament.admin.resources.tally-resource.pages.preparation';

    #[Url]
    public ?string $tanggal = null;

    #[Url]
    public string $per = 'product';

    public function mount(): void
    {
        $this->tanggal ??= now()->addDay()->toDateString();
        $this->per = $this->per === 'customer' ? 'customer' : 'product';
    }

    public function getTitle(): string
    {
        return __('Preparation');
    }

    public function tanggalAman(): string
    {
        try {
            return Carbon::parse($this->tanggal ?: now()->addDay())->toDateString();
        } catch (\Throwable) {
            return now()->addDay()->toDateString();
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function getGroups(): array
    {
        return PenyiapanBarang::kelompok($this->tanggalAman(), $this->per);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')
                ->label(__('Excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(fn () => $this->downloadExcel()),
        ];
    }

    public function downloadExcel()
    {
        $tanggal = $this->tanggalAman();
        $groups = PenyiapanBarang::kelompok($tanggal, $this->per);
        $perCustomer = $this->per === 'customer';

        return response()->streamDownload(function () use ($groups, $tanggal, $perCustomer): void {
            $writer = new \OpenSpout\Writer\XLSX\Writer();
            $writer->openToFile('php://output');
            $row = fn (array $values) => \OpenSpout\Common\Entity\Row::fromValues($values);

            $writer->addRow($row([__('Preparation'), __('Delivery Date'), $tanggal]));
            $writer->addRow($row([
                $perCustomer ? __('Customer') : __('Product'),
                $perCustomer ? __('Product') : __('Customer'),
                __('SO Number'), __('Ordered').' (Kg)', __('Tallied').' (Kg)', __('Remaining').' (Kg)',
            ]));

            $total = ['ordered' => 0.0, 'tallied' => 0.0, 'remaining' => 0.0];
            foreach ($groups as $g) {
                foreach ($g['rows'] as $r) {
                    $writer->addRow($row([$g['name'], $perCustomer ? $r['product'] : $r['customer'], $r['so'], $r['ordered'], $r['tallied'], $r['remaining']]));
                }
                $writer->addRow($row([$g['name'], __('Subtotal'), '', $g['ordered'], $g['tallied'], $g['remaining']]));
                foreach ($total as $k => $v) {
                    $total[$k] = $v + $g[$k];
                }
            }
            $writer->addRow($row([__('Total'), '', '', round($total['ordered'], 2), round($total['tallied'], 2), round($total['remaining'], 2)]));
            $writer->close();
        }, 'Penyiapan_'.$tanggal.'.xlsx');
    }
}
