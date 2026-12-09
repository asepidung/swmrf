<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\MaterialUsageResource\Pages\ViewMaterialUsage;
use App\Models\Material;
use App\Models\MaterialAdjustment;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialStockTake;
use App\Models\MaterialUnit;
use App\Models\MaterialUsage;
use App\Models\MaterialUsageHeader;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Pemakaian material manual (MA#) bisa dibatalkan (Ayah, 9 Desember 2026). */
class MaterialUsageCancelTest extends TestCase
{
    use RefreshDatabase;

    private Material $material;

    private MaterialAdjustment $doc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'programmer', 'is_active' => true]));

        $this->material = Material::create([
            'code' => 'HLM', 'name' => 'HELM VISITOR',
            'material_category_id' => MaterialCategory::create(['name' => 'APD'])->id,
            'material_unit_id' => MaterialUnit::create(['name' => 'PCS'])->id,
            'is_active' => true, 'show_in_stock' => true,
        ]);
        MaterialStock::create(['material_id' => $this->material->id, 'qty' => 6]);

        $this->doc = MaterialAdjustment::create(['adjustment_date' => '2026-12-09', 'note' => 'uji', 'status' => 'OPEN']);
        $this->doc->materialUsages()->create(['material_id' => $this->material->id, 'qty' => 5]);
    }

    private function stok(): float
    {
        return (float) MaterialStock::where('material_id', $this->material->id)->value('qty');
    }

    /** @test */
    public function cancelling_returns_the_stock_and_keeps_the_document_marked_cancelled(): void
    {
        $this->assertSame(1.0, $this->stok());

        $this->assertNull($this->doc->cancel('salah input'));

        $this->assertSame(6.0, $this->stok());
        $this->assertTrue($this->doc->isCancelled());
        $this->assertSame('salah input', $this->doc->cancel_reason);
        $this->assertSame(0, MaterialUsage::count());
        $this->assertSame(1, MaterialUsage::withTrashed()->count());

        $header = MaterialUsageHeader::first();
        $this->assertTrue($header->is_cancelled);
        $this->assertCount(1, $header->usages);

        // Kedua kali ditolak, stok tidak bertambah lagi.
        $this->assertNotNull($this->doc->cancel('lagi'));
        $this->assertSame(6.0, $this->stok());
    }

    /** @test */
    public function a_completed_stock_take_on_or_after_the_usage_date_blocks_cancelling(): void
    {
        $opname = MaterialStockTake::create(['date' => '2026-12-10', 'period' => '2026-12', 'status' => MaterialStockTake::STATUS_COMPLETED]);
        $opname->items()->create(['material_id' => $this->material->id, 'system_qty' => 1, 'physical_qty' => 1]);

        $this->assertNotNull($this->doc->cancel('salah input'));
        $this->assertSame(1.0, $this->stok());
        $this->assertFalse($this->doc->fresh()->isCancelled());
    }

    /** @test */
    public function the_view_page_cancels_with_a_reason_and_needs_the_delete_permission(): void
    {
        $header = MaterialUsageHeader::first();

        $biasa = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $biasa->permissions()->attach(Permission::firstOrCreate(['name' => 'view_material_usages'], ['module_name' => 'Material Usages', 'description' => 'x'])->id);

        Livewire::actingAs($biasa->fresh())
            ->test(ViewMaterialUsage::class, ['record' => $header->getRouteKey()])
            ->assertActionHidden('cancel_usage');

        Livewire::actingAs(User::factory()->create(['role' => 'programmer', 'is_active' => true]))
            ->test(ViewMaterialUsage::class, ['record' => $header->getRouteKey()])
            ->callAction('cancel_usage', ['reason' => 'uji coba'])
            ->assertHasNoActionErrors();

        $this->assertSame(6.0, $this->stok());
        $this->assertTrue($this->doc->fresh()->isCancelled());
    }
}
