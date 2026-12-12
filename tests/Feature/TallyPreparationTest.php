<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\TallyResource\Pages\Preparation;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\Grade;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Tally;
use App\Models\TallyItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\PenyiapanBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman Penyiapan di Tally (Ayah, 12 Desember 2026): pesan, sudah di-tally, sisa per tanggal kirim. */
class TallyPreparationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $chuck;

    private Product $rump;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $this->user->permissions()->attach(Permission::firstOrCreate(['name' => 'view_tallies'], ['module_name' => 'Tally', 'description' => 'view'])->id);
        $this->user = $this->user->fresh();

        $kategori = ProductCategory::create(['name' => 'MEAT', 'prefix' => 1, 'is_active' => true]);
        $this->chuck = Product::create(['name' => 'CHUCK', 'code' => 'MT001', 'category_id' => $kategori->id, 'structure_type' => 'main', 'is_active' => true]);
        $this->rump = Product::create(['name' => 'RUMP', 'code' => 'MT002', 'category_id' => $kategori->id, 'structure_type' => 'main', 'is_active' => true]);
    }

    private function so(string $customer, string $tanggal, array $pesan, array $tally = [], string $status = SalesOrder::STATUS_PROCESSING, string $tallyStatus = Tally::STATUS_PROCESSING): SalesOrder
    {
        $c = Customer::create(['name' => $customer, 'address' => 'Bogor', 'top' => 7, 'customer_segment_id' => CustomerSegment::firstOrCreate(['name' => 'RETAIL'])->id]);
        $so = SalesOrder::create(['customer_id' => $c->id, 'delivery_date' => $tanggal, 'created_by' => $this->user->id, 'status' => $status]);

        foreach ($pesan as [$produk, $kg]) {
            SalesOrderItem::create(['sales_order_id' => $so->id, 'product_id' => $produk->id, 'weight' => $kg, 'price' => 100000, 'discount' => 0]);
        }

        if ($tally) {
            $t = Tally::create(['sales_order_id' => $so->id, 'status' => $tallyStatus]);
            $gudang = Warehouse::firstOrCreate(['code' => 'JGL'], ['name' => 'JONGGOL', 'is_active' => true]);
            $grade = Grade::firstOrCreate(['name' => 'CHILL'], ['is_active' => true]);
            foreach ($tally as $i => [$produk, $kg]) {
                TallyItem::create(['tally_id' => $t->id, 'barcode' => 'B'.$so->id.'-'.$i, 'product_id' => $produk->id, 'warehouse_id' => $gudang->id, 'grade_id' => $grade->id, 'weight' => $kg, 'qty_pcs' => 1, 'pack_date' => $tanggal, 'origin' => '1']);
            }
        }

        return $so;
    }

    public function test_it_shows_ordered_tallied_and_remaining_per_product_for_the_chosen_date(): void
    {
        $this->so('TOKO A', '2026-12-13', [[$this->chuck, 100], [$this->rump, 20]], [[$this->chuck, 30], [$this->chuck, 25]]);
        $this->so('TOKO B', '2026-12-13', [[$this->chuck, 50]]);
        $this->so('TOKO C', '2026-12-14', [[$this->chuck, 999]]);
        $this->so('TOKO D', '2026-12-13', [[$this->chuck, 777]], status: SalesOrder::STATUS_CANCELLED);
        $this->so('TOKO E', '2026-12-13', [[$this->rump, 10]], [[$this->rump, 9]], tallyStatus: Tally::STATUS_CANCELLED);

        $per = collect(PenyiapanBarang::kelompok('2026-12-13', 'product'))->keyBy('name');

        $this->assertSame(['CHUCK', 'RUMP'], $per->keys()->all());
        $this->assertEqualsWithDelta(150.0, $per['CHUCK']['ordered'], 0.001);
        $this->assertEqualsWithDelta(55.0, $per['CHUCK']['tallied'], 0.001);
        $this->assertEqualsWithDelta(95.0, $per['CHUCK']['remaining'], 0.001);
        $this->assertEqualsWithDelta(30.0, $per['RUMP']['ordered'], 0.001);
        $this->assertEqualsWithDelta(0.0, $per['RUMP']['tallied'], 0.001, 'Tally yang dibatalkan tidak dihitung.');
    }

    public function test_by_customer_groups_the_same_rows_and_extra_tallied_items_appear_without_negative_remaining(): void
    {
        $this->so('TOKO A', '2026-12-13', [[$this->chuck, 10]], [[$this->chuck, 12], [$this->rump, 5]]);

        $toko = PenyiapanBarang::kelompok('2026-12-13', 'customer')[0];

        $this->assertSame('TOKO A', $toko['name']);
        $baris = collect($toko['rows'])->keyBy('product');
        $this->assertEqualsWithDelta(0.0, $baris['CHUCK']['remaining'], 0.001);
        $this->assertEqualsWithDelta(0.0, $baris['RUMP']['ordered'], 0.001);
        $this->assertEqualsWithDelta(5.0, $baris['RUMP']['tallied'], 0.001);
    }

    public function test_the_page_renders_switches_and_exports(): void
    {
        $this->so('TOKO A', '2026-12-13', [[$this->chuck, 100]], [[$this->chuck, 40]]);

        Livewire::actingAs($this->user)->test(Preparation::class)
            ->assertSet('tanggal', now()->addDay()->toDateString())
            ->set('tanggal', '2026-12-13')
            ->assertSee('CHUCK')->assertSee('TOKO A')->assertSee('60,00')
            ->set('per', 'customer')
            ->assertSee('TOKO A')
            ->call('downloadExcel')
            ->assertFileDownloaded('Penyiapan_2026-12-13.xlsx');

        $this->actingAs($this->user)->get('/admin/tallies')->assertSee(__('Preparation'));
    }

    public function test_the_excel_is_plain_data_without_subtotal_rows_so_it_can_be_pivoted(): void
    {
        $this->so('TOKO A', '2026-12-13', [[$this->chuck, 100], [$this->rump, 20]]);
        $this->so('TOKO B', '2026-12-13', [[$this->chuck, 50]]);

        $page = new Preparation();
        $page->tanggal = '2026-12-13';
        $page->per = 'customer';
        ob_start();
        $page->downloadExcel()->sendContent();
        $file = tempnam(sys_get_temp_dir(), 'pny').'.xlsx';
        file_put_contents($file, ob_get_clean());

        $reader = new \OpenSpout\Reader\XLSX\Reader();
        $reader->open($file);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $r) {
                $rows[] = $r->toArray();
            }
        }
        $reader->close();

        $this->assertCount(4, $rows, 'Satu judul + tiga baris data, tanpa Subtotal/Total.');
        $this->assertEqualsWithDelta(170.0, array_sum(array_column(array_slice($rows, 1), 4)), 0.001);
        $this->assertNotContains(__('Subtotal'), array_merge(...$rows));
    }

    public function test_it_needs_the_tally_view_permission(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'is_active' => true]))
            ->get('/admin/tallies/preparation')
            ->assertForbidden();
    }
}
