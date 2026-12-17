<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Cari baris barang (hasil atau bahan) menurut nama barang, barcode, atau qty (Kg). Kalimatnya tidak dipecah per kata,
 * supaya "FQ 85 CL" dicari utuh. Dipakai daftar Repack dan tabel Bahan/Output di dalamnya (17 Desember 2026).
 */
class CariBarang
{
    public static function terapkan(Builder $item, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $item;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $angka = str_replace(',', '.', $term);

        return $item->where(function (Builder $q) use ($term, $like, $angka): void {
            $q->whereHas('product', fn (Builder $p) => $p->where('name', 'like', $like));

            if (ctype_digit($term) && strlen($term) >= 8) {
                $q->orWhere('barcode', 'like', $like);

                return;
            }

            // Empat sampai tujuh digit: ujung barcode (nomor urutnya).
            if (ctype_digit($term) && strlen($term) >= 4) {
                $q->orWhere('barcode', 'like', '%'.$term);
            }

            if (is_numeric($angka)) {
                $q->orWhere('weight', (float) $angka);
            } else {
                $q->orWhere('barcode', 'like', $like);
            }
        });
    }
}
