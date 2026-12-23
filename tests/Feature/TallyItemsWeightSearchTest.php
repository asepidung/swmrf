<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\TallyResource\Pages\TallyItems;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\Grade;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SalesOrder;
use App\Models\Tally;
use App\Models\TallyItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Detail tally: kotak cari juga bisa mencari berat (23 Desember 2026). */
class TallyItemsWeightSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_search_box_finds_an_item_by_its_weight(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $user->permissions()->attach(Permission::firstOrCreate(['name' => 'view_tallies'], ['module_name' => 'Tally', 'description' => 'view'])->id);
        $user = $user->fresh();

        $produk = Product::create(['name' => 'GANDIK', 'code' => 'MT001', 'category_id' => ProductCategory::create(['name' => 'BEEF', 'prefix' => 1, 'is_active' => true])->id, 'structure_type' => 'main', 'is_active' => true]);
        $c = Customer::create(['name' => 'TOKO A', 'address' => 'Bogor', 'top' => 7, 'customer_segment_id' => CustomerSegment::firstOrCreate(['name' => 'RETAIL'])->id]);
        $so = SalesOrder::create(['customer_id' => $c->id, 'delivery_date' => '2026-12-23', 'created_by' => $user->id, 'status' => SalesOrder::STATUS_PROCESSING]);
        $tally = Tally::create(['sales_order_id' => $so->id, 'status' => Tally::STATUS_PROCESSING]);
        $gudang = Warehouse::firstOrCreate(['code' => 'JGL'], ['name' => 'JONGGOL', 'is_active' => true]);
        $grade = Grade::firstOrCreate(['name' => 'CHILL'], ['is_active' => true]);

        foreach ([8.56, 20.0, 17.26] as $i => $kg) {
            TallyItem::create(['tally_id' => $tally->id, 'barcode' => 'B'.$i, 'product_id' => $produk->id, 'warehouse_id' => $gudang->id, 'grade_id' => $grade->id, 'weight' => $kg, 'qty_pcs' => 1, 'pack_date' => '2026-12-23', 'origin' => '1']);
        }

        $halaman = fn (string $cari) => Livewire::actingAs($user)->test(TallyItems::class, ['record' => $tally])->searchTable($cari);

        $halaman('8,56')->assertCountTableRecords(1);
        $halaman('8.56')->assertCountTableRecords(1);
        $halaman('20')->assertCountTableRecords(1);
        $halaman('GANDIK')->assertCountTableRecords(3);
        $halaman('99,99')->assertCountTableRecords(0);
    }
}
