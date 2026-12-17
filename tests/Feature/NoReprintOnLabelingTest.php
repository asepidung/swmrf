<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Keputusan Ayah, 17 Desember 2026: cetak ulang label hanya ada di Tally dan Stock Opname. Di layar labeling (Boning,
 * hasil Repack, GR Beef) klik nama barang dulu membuka label dan mencetaknya lagi, sehingga satu barcode bisa tertempel
 * dua kali. Label di layar itu hanya keluar otomatis saat barang diinput.
 */
class NoReprintOnLabelingTest extends TestCase
{
    public function test_the_labeling_screens_have_no_link_that_prints_a_label_again(): void
    {
        foreach ([
            'BoningResource/Pages/LabelingBoning.php',
            'RepackResource/Pages/InputHasilRepack.php',
            'GoodsReceiptProductResource/Pages/LabelingGoodsReceiptProduct.php',
        ] as $halaman) {
            $kode = file_get_contents(app_path('Filament/Admin/Resources/'.$halaman));

            $this->assertStringNotContainsString('openUrlInNewTab', substr($kode, strpos($kode, 'function table(')), $halaman);
        }
    }
}
