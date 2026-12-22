<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialRequisitionItem extends Model
{
    

    protected $fillable = [
        'material_requisition_id',
        'material_id',
        'qty',
        'price',
        'subtotal',
        'note',
        'pcs_qty',
        'pcs_price',
    ];

    
    public function requisition()
    {
        return $this->belongsTo(MaterialRequisition::class, 'material_requisition_id');
    }

    public function item() // Note: use 'item' to match Filament standard for relation or 'material'
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
    
    /** Baris ini diisi per pcs (qty/price tetap tersimpan dalam satuan beli). */
    public function dipesanPerPcs(): bool
    {
        return $this->pcs_qty !== null;
    }

    /** Jumlah untuk ditampilkan/dicetak: pcs bila baris diisi per pcs, selain itu satuan beli. */
    public function qtyTampil(): float
    {
        return $this->dipesanPerPcs() ? (float) $this->pcs_qty : (float) $this->qty;
    }

    /** Harga satuan untuk ditampilkan/dicetak, searah dengan `qtyTampil()`. */
    public function hargaTampil(): float
    {
        return $this->dipesanPerPcs() ? (float) $this->pcs_price : (float) $this->price;
    }

    /** Satuan untuk ditampilkan/dicetak: PCS bila per pcs; KARTON dicetak IKAT, sama seperti cetak PO (keputusan Ayah). */
    public function satuanTampil(): string
    {
        if ($this->dipesanPerPcs()) {
            return 'PCS';
        }

        $satuan = strtoupper(trim((string) ($this->material->unit->name ?? '')));

        return $satuan === 'KARTON' ? 'IKAT' : $satuan;
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    protected static function booted()
    {
        static::saving(function ($item) {
            $item->subtotal = (float)$item->qty * (float)$item->price;
        });

        static::saved(function ($item) {
            $item->requisition->updateTotalAmount();
        });

        static::deleted(function ($item) {
            $item->requisition->updateTotalAmount();
        });
    }
}
