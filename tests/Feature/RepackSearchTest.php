<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\RepackResource\Pages\InputBahanRepack;
use App\Filament\Admin\Resources\RepackResource\Pages\InputHasilRepack;
use App\Filament\Admin\Resources\RepackResource\Pages\ListRepacks;
use App\Models\Grade;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Repack;
use App\Models\RepackMaterial;
use App\Models\RepackResult;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Pencarian daftar Repack menurut barcode, nama barang, dan qty (17 Desember 2026). */
class RepackSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_repacks_are_found_by_barcode_product_name_or_quantity_in_materials_and_results(): void
    {
        $user = User::factory()->create(['role' => 'programmer', 'is_active' => true]);
        $this->actingAs($user);

        $gudang = Warehouse::create(['code' => 'JGL', 'name' => 'JONGGOL', 'is_active' => true]);
        $grade = Grade::create(['name' => 'CHILL', 'is_active' => true]);
        $kategori = ProductCategory::create(['name' => 'MEAT', 'prefix' => 1, 'is_active' => true]);
        $barang = fn (string $nama, string $kode) => Product::create(['name' => $nama, 'code' => $kode, 'category_id' => $kategori->id, 'structure_type' => 'main', 'is_active' => true]);
        $fq = $barang('FQ 85 CL', 'MT001');
        $rump = $barang('RUMP', 'MT002');

        $data = fn (Repack $r, Product $p, string $barcode, float $kg) => [
            'repack_id' => $r->id, 'product_id' => $p->id, 'warehouse_id' => $gudang->id, 'grade_id' => $grade->id,
            'barcode' => $barcode, 'weight' => $kg, 'qty_pcs' => 1, 'pack_date' => now()->toDateString(), 'origin' => '1', 'status' => 'IN_STOCK',
        ];

        $a = Repack::create(['repack_date' => now()->toDateString(), 'created_by' => $user->id]);
        RepackMaterial::create($data($a, $fq, '1131226700100200200002540824', 20));
        $b = Repack::create(['repack_date' => now()->toDateString(), 'created_by' => $user->id]);
        RepackResult::create($data($b, $rump, '2171226700200200175001540999', 17.55));

        $halaman = Livewire::test(ListRepacks::class);

        foreach (['1131226700100200200002540824' => $a, '0824' => $a, 'FQ 85 CL' => $a, '20' => $a, 'rump' => $b, '17,55' => $b, '17.55' => $b, $b->doc_no => $b] as $cari => $ketemu) {
            $halaman->searchTable((string) $cari)
                ->assertCanSeeTableRecords([$ketemu])
                ->assertCanNotSeeTableRecords([$ketemu->is($a) ? $b : $a]);
        }
    }

    public function test_the_output_and_material_tables_inside_a_repack_are_searched_the_same_way(): void
    {
        $user = User::factory()->create(['role' => 'programmer', 'is_active' => true]);
        $this->actingAs($user);

        $gudang = Warehouse::create(['code' => 'JGL', 'name' => 'JONGGOL', 'is_active' => true]);
        $grade = Grade::create(['name' => 'CHILL', 'is_active' => true]);
        $kategori = ProductCategory::create(['name' => 'MEAT', 'prefix' => 1, 'is_active' => true]);
        $oxtail = Product::create(['name' => 'OXTAIL', 'code' => 'MT003', 'category_id' => $kategori->id, 'structure_type' => 'main', 'is_active' => true]);
        $r = Repack::create(['repack_date' => now()->toDateString(), 'created_by' => $user->id]);
        $data = fn (string $barcode, float $kg) => [
            'repack_id' => $r->id, 'product_id' => $oxtail->id, 'warehouse_id' => $gudang->id, 'grade_id' => $grade->id,
            'barcode' => $barcode, 'weight' => $kg, 'qty_pcs' => 1, 'pack_date' => now()->toDateString(), 'origin' => '1', 'status' => 'IN_STOCK',
        ];

        foreach ([[InputHasilRepack::class, RepackResult::class, '214'], [InputBahanRepack::class, RepackMaterial::class, '314']] as [$page, $model, $awal]) {
            $kecil = $model::create($data($awal.'1226300900200022401560219', 2.24));
            $besar = $model::create($data($awal.'1226300900200100008560218', 10));

            foreach (['2.24', '2,24', '0219'] as $cari) {
                Livewire::test($page, ['record' => $r])
                    ->searchTable($cari)
                    ->assertCanSeeTableRecords([$kecil])
                    ->assertCanNotSeeTableRecords([$besar]);
            }
        }
    }
}
