<?php

namespace App\Support;

use App\Models\Costing;
use App\Models\CostingItem;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor Excel satu costing, isinya sama dengan cetakannya (kepala, biaya beli
 * per kelas, baris produk, ringkasan). Bisa untuk Draft maupun Locked
 * (permintaan Ayah, 8 Desember 2026): angka Draft adalah hitungan terakhir yang
 * tersimpan, bukan hitungan ulang.
 */
class CostingExcel
{
    public static function download(Costing $record): StreamedResponse
    {
        $record->loadMissing(['boning', 'items.product', 'cattle.cattleClass']);
        $nama = 'costing-'.preg_replace('/[^A-Za-z0-9]+/', '-', (string) $record->costing_number).'.xlsx';

        return response()->streamDownload(function () use ($record) {
            $w = new Writer();
            $w->openToFile('php://output');
            $baris = fn (array $nilai) => $w->addRow(Row::fromValues($nilai));

            $baris(['Costing', $record->costing_number]);
            $baris(['Tanggal', optional($record->costing_date)->format('Y-m-d') ?? '']);
            $baris(['Boning', $record->boning?->doc_no ?? '']);
            $baris(['Status', $record->status]);
            $baris(['Overhead / Kg', (float) $record->overhead_per_kg]);
            $baris([]);

            $baris(['Kelas', 'Jumlah Ekor', 'Berat Terima (Kg)', 'Harga / Kg', 'Jumlah']);
            foreach ($record->cattle as $sapi) {
                $baris([
                    $sapi->cattleClass?->name ?? '',
                    (float) $sapi->head_count,
                    (float) $sapi->received_weight,
                    (float) $sapi->price_per_kg,
                    (float) $sapi->amount,
                ]);
            }
            $baris(['Total Biaya Beli', '', '', '', (float) $record->purchase_cost]);
            $baris([]);

            $baris(['Produk', 'Berat (Kg)', 'Gross', 'Terms %', 'Net', 'Nilai Jual', 'Harga Beli / Kg', 'Overhead / Kg', 'HPP / Kg', 'Catatan']);
            foreach ($record->items->sortBy(fn ($r) => $r->product?->name) as $item) {
                $baris([
                    $item->product?->name ?? '',
                    (float) $item->weight_kg,
                    (float) $item->gross_price,
                    (float) $item->trading_terms_percent,
                    (float) $item->net_price,
                    (float) $item->sales_value,
                    (float) $item->buying_price_per_kg,
                    max(0, (float) $item->hpp_per_kg - (float) $item->buying_price_per_kg),
                    (float) $item->hpp_per_kg,
                    $item->flag === CostingItem::FLAG_NO_PRICE ? 'Belum ada harga' : '',
                ]);
            }
            $baris(['Total', (float) $record->total_kg, '', '', '', (float) $record->total_sales_value]);
            $baris([]);

            $baris(['Biaya Beli', (float) $record->purchase_cost]);
            $baris(['Total Nilai Jual', (float) $record->total_sales_value]);
            $baris(['Faktor modal sapi (k)', (float) $record->ratio_k]);
            $baris(['Margin % (Net)', round($record->marginPercent(), 2)]);
            $baris(['Margin % (Gross)', round($record->marginGrossPercent(), 2)]);
            $baris(['Total Overhead', (float) $record->overhead_total]);
            $baris(['Laba sebelum overhead', (float) $record->profitBeforeOverhead()]);
            $baris(['Laba', (float) $record->profit]);

            $w->close();
        }, $nama);
    }
}
