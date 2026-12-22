<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\MaterialRequisitionResource\Pages\CreateMaterialRequisition;
use App\Filament\Admin\Resources\MaterialRequisitionResource\Pages\EditMaterialRequisition;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialRequisition;
use App\Models\MaterialUnit;
use App\Models\PurchaseMaterial;
use App\Models\PurchaseMaterialItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Request material boleh diisi per PCS (Ayah, 7 Desember 2026). Yang tersimpan
 * tetap satuan beli (IKAT) supaya stok, GR, dan hutang tidak berubah; jumlah
 * pcs wajib kelipatan isi per ikat; cetak PO menampilkan pcs ke supplier.
 */
class MaterialRequisitionPerPcsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Supplier $supplier;

    protected Material $karton;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Programmer', 'username' => 'per_pcs_programmer', 'password' => 'secret-password',
            'gender' => 'L', 'role' => 'programmer', 'is_active' => true,
        ]);
        $this->supplier = Supplier::create(['name' => 'PT KARTON', 'address' => 'Bogor', 'pic' => 'Rudi', 'top_days' => 0]);
        $this->karton = Material::create([
            'code' => 'KRT01', 'name' => 'KARTON TOP DAGING',
            'material_category_id' => MaterialCategory::create(['name' => 'KARTON'])->id,
            'material_unit_id' => MaterialUnit::create(['name' => 'IKAT'])->id,
            'content_per_unit' => 20, 'is_active' => true,
        ]);
    }

    private function buat(string $qty, string $price, string $per = 'pcs')
    {
        return Livewire::actingAs($this->user)
            ->test(CreateMaterialRequisition::class)
            ->fillForm([
                'due_date' => now()->toDateString(),
                'supplier_id' => $this->supplier->id,
                'items' => [['material_id' => $this->karton->id, 'order_unit' => $per, 'qty' => $qty, 'price' => $price]],
            ])
            ->call('create');
    }

    /** @test */
    public function a_row_filled_per_pcs_is_stored_in_the_purchase_unit_with_the_same_total(): void
    {
        $this->buat('3.500', '7.900')->assertHasNoFormErrors();

        $item = MaterialRequisition::first()->items()->first();
        $this->assertSame(175.0, (float) $item->qty);
        $this->assertSame(158000.0, (float) $item->price);
        $this->assertSame(27650000.0, (float) $item->subtotal);
        $this->assertSame(3500, (int) $item->pcs_qty);
        $this->assertSame(7900.0, (float) $item->pcs_price);
    }

    /** @test */
    public function pcs_that_do_not_fill_whole_ikat_are_refused(): void
    {
        $this->buat('3.510', '7.900')->assertHasFormErrors(['items.0.qty' => null]);

        $this->assertSame(0, MaterialRequisition::count());
    }

    /** @test */
    public function a_row_filled_per_ikat_is_unchanged(): void
    {
        $this->buat('175', '158.000', 'unit')->assertHasNoFormErrors();

        $item = MaterialRequisition::first()->items()->first();
        $this->assertSame(175.0, (float) $item->qty);
        $this->assertSame(158000.0, (float) $item->price);
        $this->assertNull($item->pcs_qty);
    }

    /** @test */
    public function the_edit_page_shows_the_row_back_in_pcs_and_keeps_it_on_save(): void
    {
        $this->buat('3.500', '7.900')->assertHasNoFormErrors();
        $mr = MaterialRequisition::first();

        $page = Livewire::actingAs($this->user)->test(EditMaterialRequisition::class, ['record' => $mr->getRouteKey()]);
        $baris = collect($page->get('data.items'))->first();
        $this->assertSame('pcs', $baris['order_unit']);
        $this->assertEquals(3500, $baris['qty']);

        $page->call('save')->assertHasNoFormErrors();
        $item = $mr->fresh()->items()->first();
        $this->assertSame(175.0, (float) $item->qty);
        $this->assertSame(3500, (int) $item->pcs_qty);
    }

    /** @test */
    public function the_request_print_shows_a_per_pcs_row_in_pcs(): void
    {
        $this->buat('3.500', '7.900')->assertHasNoFormErrors();
        $this->buat('2', '158.000', 'unit')->assertHasNoFormErrors();
        [$perPcs, $perIkat] = MaterialRequisition::orderBy('id')->get();

        $html = $this->actingAs($this->user)->get(route('print.material-request', ['id' => $perPcs->id]))->assertSuccessful()->getContent();
        $this->assertStringContainsString('3.500 PCS', $html);
        $this->assertStringContainsString('7.900', $html);
        $this->assertStringNotContainsString('158.000', $html, 'Harga satuan beli tidak dicetak.');
        $this->assertStringContainsString('27.650.000', $html, 'Jumlahnya tetap sama.');

        $html = $this->actingAs($this->user)->get(route('print.material-request', ['id' => $perIkat->id]))->assertSuccessful()->getContent();
        $this->assertStringContainsString('158.000', $html);
        $this->assertStringContainsString('2 IKAT', $html, 'Satuan selalu dicetak.');
        $this->assertStringNotContainsString(' PCS</td>', $html);
    }

    /** @test */
    public function the_detail_list_and_its_pdf_follow_pcs_and_always_show_the_unit(): void
    {
        $this->buat('3.500', '7.900')->assertHasNoFormErrors();
        $this->buat('2', '158.000', 'unit')->assertHasNoFormErrors();
        $baris = \App\Models\MaterialRequisitionItem::with(['material.unit', 'requisition'])->orderBy('id')->get();

        $html = view('exports.material-requisition-details-pdf', ['records' => $baris])->render();
        $this->assertStringContainsString('3.500 PCS', $html);
        $this->assertStringContainsString('7.900', $html);
        $this->assertStringContainsString('2 IKAT', $html);
        $this->assertStringContainsString('158.000', $html);
        $this->assertStringNotContainsString('175 ', $html, 'Jumlah satuan beli baris per pcs tidak dicetak.');

        Livewire::actingAs($this->user)
            ->test(\App\Filament\Admin\Resources\MaterialRequisitionResource\Pages\ListMaterialRequisitionDetails::class)
            ->assertTableColumnFormattedStateSet('qty', '3.500 PCS', $baris[0])
            ->assertTableColumnFormattedStateSet('price', '7.900', $baris[0])
            ->assertTableColumnFormattedStateSet('qty', '2 IKAT', $baris[1]);
    }

    /** @test */
    public function the_po_print_shows_a_per_pcs_row_in_pcs(): void
    {
        $this->buat('3.500', '7.900')->assertHasNoFormErrors();
        $mr = MaterialRequisition::first();

        $po = PurchaseMaterial::create([
            'po_number' => 'SWM-MPO#26999', 'material_requisition_id' => $mr->id, 'supplier_id' => $this->supplier->id,
            'approved_by' => $this->user->id, 'po_date' => now(), 'total_amount' => 27650000,
        ]);
        PurchaseMaterialItem::create([
            'purchase_material_id' => $po->id, 'material_id' => $this->karton->id, 'qty' => 175, 'price' => 158000, 'subtotal' => 27650000,
        ]);

        $html = $this->actingAs($this->user)->get(route('print.po-material', ['id' => $po->id]))->assertSuccessful()->getContent();

        $this->assertMatchesRegularExpression('/>3\.500<\/td>\s*<td[^>]*>PCS<\/td>\s*<td[^>]*>Rp 7\.900<\/td>/', $html);
        $this->assertStringContainsString('Rp 27.650.000', $html);
    }
}
