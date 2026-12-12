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

        // Data polos tanpa baris Subtotal/Total, supaya bisa langsung di-pivot di Excel
        // (baris Subtotal ikut terjumlah dan totalnya jadi dobel -- Ayah, 12 Desember 2026).
        return response()->streamDownload(function () use ($groups, $tanggal): void {
            $writer = new \OpenSpout\Writer\XLSX\Writer();
            $writer->openToFile('php://output');
            $row = fn (array $values) => \OpenSpout\Common\Entity\Row::fromValues($values);

            $writer->addRow($row([
                __('Delivery Date'), __('Customer'), __('Product'), __('SO Number'),
                __('Ordered').' (Kg)', __('Tallied').' (Kg)', __('Remaining').' (Kg)',
            ]));

            foreach ($groups as $g) {
                foreach ($g['rows'] as $r) {
                    $writer->addRow($row([$tanggal, $r['customer'], $r['product'], $r['so'], $r['ordered'], $r['tallied'], $r['remaining']]));
                }
            }
            $writer->close();
        }, 'Penyiapan_'.$tanggal.'.xlsx');
    }
}
