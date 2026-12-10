<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\InvoiceResource\Pages\CreateInvoice;
use App\Filament\Admin\Resources\InvoiceResource\Pages\EditInvoice;
use App\Models\Invoice;
use Livewire\Livewire;

/** Potongan rupiah di invoice (Ayah, 10 Desember 2026): mengurangi tagihan, wajib beralasan, tidak melebihi tagihan. */
class InvoiceDeductionTest extends InvoiceTest
{
    private function buka(): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::actingAs($this->user)
            ->withQueryParams(['delivery_order_receipt_id' => $this->receiptRegular->id])
            ->test(CreateInvoice::class);
    }

    private function tersimpan(): ?Invoice
    {
        return Invoice::where('delivery_order_receipt_id', $this->receiptRegular->id)->first();
    }

    public function test_a_deduction_lowers_the_bill_and_the_sales_value(): void
    {
        $this->buka()
            ->set('data.deduction', '10.500')
            ->assertSet('data.balance', 989500.0)
            ->set('data.deduction_reason', 'nego harga')
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = $this->tersimpan();

        $this->assertEquals(10500.0, $invoice->deduction);
        $this->assertSame('nego harga', $invoice->deduction_reason);
        $this->assertEquals(1000000.0, $invoice->subtotal);
        $this->assertEquals(989500.0, $invoice->balance);
        $this->assertEquals(989500.0, $invoice->documentAmount());
        $this->assertEquals(989500.0, $invoice->salesAmount());

        $this->get(route('print.invoice', $invoice->id))->assertSee('Potongan :')->assertSee('-Rp 10.500,00')->assertSee('989.500,00');
    }

    public function test_the_reason_is_required_only_when_there_is_a_deduction(): void
    {
        $this->buka()->set('data.deduction', '10.000')->call('create')->assertHasFormErrors(['deduction_reason']);
        $this->assertNull($this->tersimpan());

        $this->buka()->set('data.deduction', '')->call('create')->assertHasNoFormErrors();
        $this->assertEquals(0.0, $this->tersimpan()->deduction);
        $this->get(route('print.invoice', $this->tersimpan()->id))->assertDontSee('Potongan :');
    }

    public function test_the_deduction_cannot_exceed_the_bill(): void
    {
        $this->buka()
            ->set('data.subtotal', 99999999) // angka dari browser tidak menaikkan batasnya
            ->set('data.deduction', '1.000.001')
            ->set('data.deduction_reason', 'x')
            ->call('create')
            ->assertHasFormErrors(['deduction']);

        $this->assertNull($this->tersimpan());
    }

    public function test_editing_keeps_then_removes_the_deduction_with_its_reason(): void
    {
        $this->buka()->set('data.deduction', '10.000')->set('data.deduction_reason', 'nego')->call('create')->assertHasNoFormErrors();
        $invoice = $this->tersimpan();

        $edit = fn () => Livewire::actingAs($this->user)->test(EditInvoice::class, ['record' => $invoice->getRouteKey()]);

        $edit()->call('save')->assertHasNoFormErrors();
        $this->assertEquals(10000.0, $invoice->fresh()->deduction);
        $this->assertEquals(990000.0, $invoice->fresh()->balance);

        $edit()->set('data.deduction', '0')->call('save')->assertHasNoFormErrors();
        $this->assertEquals(0.0, $invoice->fresh()->deduction);
        $this->assertNull($invoice->fresh()->deduction_reason);
        $this->assertEquals(1000000.0, $invoice->fresh()->balance);
    }
}
