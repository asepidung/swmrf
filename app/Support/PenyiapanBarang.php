<?php

namespace App\Support;

use App\Models\SalesOrder;
use App\Models\Tally;
use Illuminate\Support\Facades\DB;

/**
 * Daftar penyiapan barang per tanggal kirim (Ayah, 12 Desember 2026): yang dipesan di Sales Order, yang sudah di-tally,
 * dan sisanya. SO yang dibatalkan tidak dihitung; barang yang di-tally di luar pesanan ikut tampil dengan pesan 0.
 */
class PenyiapanBarang
{
    /**
     * @return array<int, array{customer: string, so: string, product: string, ordered: float, tallied: float, remaining: float}>
     */
    public static function baris(string $tanggal): array
    {
        $so = SalesOrder::query()
            ->whereDate('delivery_date', $tanggal)
            ->where('status', '!=', SalesOrder::STATUS_CANCELLED)
            ->with('customer:id,name')
            ->get(['id', 'so_number', 'customer_id']);

        if ($so->isEmpty()) {
            return [];
        }

        $pesan = DB::table('sales_order_items')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->whereIn('sales_order_id', $so->pluck('id'))
            ->groupBy('sales_order_id', 'product_id', 'products.name')
            ->get(['sales_order_id', 'product_id', 'products.name', DB::raw('SUM(sales_order_items.weight) as kg')]);

        $tally = DB::table('tally_items')
            ->join('tallies', 'tallies.id', '=', 'tally_items.tally_id')
            ->join('products', 'products.id', '=', 'tally_items.product_id')
            ->whereIn('tallies.sales_order_id', $so->pluck('id'))
            ->where('tallies.status', '!=', Tally::STATUS_CANCELLED)
            ->whereNull('tallies.deleted_at')
            ->groupBy('tallies.sales_order_id', 'tally_items.product_id', 'products.name')
            ->get(['tallies.sales_order_id', 'tally_items.product_id', 'products.name', DB::raw('SUM(tally_items.weight) as kg')]);

        $gabung = [];
        foreach ([['ordered', $pesan], ['tallied', $tally]] as [$kolom, $data]) {
            foreach ($data as $r) {
                $kunci = $r->sales_order_id.'|'.$r->product_id;
                $gabung[$kunci] ??= ['so_id' => $r->sales_order_id, 'product' => $r->name, 'ordered' => 0.0, 'tallied' => 0.0];
                $gabung[$kunci][$kolom] += (float) $r->kg;
            }
        }

        $soPerId = $so->keyBy('id');

        return collect($gabung)
            ->map(fn (array $b): array => [
                'customer' => $soPerId[$b['so_id']]->customer?->name ?? '-',
                'so' => $soPerId[$b['so_id']]->so_number,
                'product' => $b['product'],
                'ordered' => round($b['ordered'], 2),
                'tallied' => round($b['tallied'], 2),
                'remaining' => round(max(0, $b['ordered'] - $b['tallied']), 2),
            ])
            ->values()
            ->all();
    }

    /**
     * Dikelompokkan per barang atau per customer, urut nama.
     *
     * @return array<int, array{name: string, ordered: float, tallied: float, remaining: float, rows: array<int, array<string, mixed>>}>
     */
    public static function kelompok(string $tanggal, string $per): array
    {
        $kunci = $per === 'customer' ? 'customer' : 'product';
        $isi = $per === 'customer' ? 'product' : 'customer';

        return collect(self::baris($tanggal))
            ->sortBy([[$kunci, 'asc'], [$isi, 'asc'], ['so', 'asc']])
            ->groupBy($kunci)
            ->map(fn ($rows, $name): array => [
                'name' => (string) $name,
                'ordered' => round($rows->sum('ordered'), 2),
                'tallied' => round($rows->sum('tallied'), 2),
                'remaining' => round($rows->sum('remaining'), 2),
                'rows' => $rows->values()->all(),
            ])
            ->values()
            ->all();
    }
}
