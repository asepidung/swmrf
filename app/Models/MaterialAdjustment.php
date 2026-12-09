<?php

namespace App\Models;

use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class MaterialAdjustment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'doc_no',
        'adjustment_date',
        'note',
        'status',
        'created_by',
    ];



    protected $casts = [
        'adjustment_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->created_by) && Auth::check()) {
                $model->created_by = Auth::id();
            }

            if (empty($model->doc_no)) {
                $currentYear = date('Y');
                $model->doc_no = DocumentNumber::next(
                    query: static::withTrashed(),
                    column: 'doc_no',
                    prefix: 'MA#'.date('y'),
                    padding: 3,
                );
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Opname material SELESAI untuk salah satu material dokumen ini, bertanggal pada/sesudah tanggal pemakaian.
     * Opname itu sudah mengunci angka stoknya; membatalkan pemakaian sebelumnya membuat hasil opname tidak cocok.
     */
    public function blockingStockTake(): ?MaterialStockTake
    {
        $materialIds = $this->materialUsages()->withTrashed()->pluck('material_id');

        return MaterialStockTake::query()
            ->where('status', MaterialStockTake::STATUS_COMPLETED)
            ->whereDate('date', '>=', $this->adjustment_date)
            ->whereHas('items', fn ($q) => $q->whereIn('material_id', $materialIds))
            ->orderBy('date')
            ->first();
    }

    /**
     * Batalkan pemakaian manual (Ayah, 9 Desember 2026): stok tiap material kembali (lewat hook `deleted`
     * MaterialUsage), dokumen tetap ada dan bertanda dibatalkan. Mengembalikan pesan galat, atau null bila berhasil.
     */
    public function cancel(string $alasan): ?string
    {
        $galat = null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($alasan, &$galat) {
            $doc = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($doc->isCancelled()) {
                $galat = __('This document has already been cancelled.');

                return;
            }

            if ($opname = $doc->blockingStockTake()) {
                $galat = __('A material stock take on :date already counted these materials, so this usage can no longer be cancelled.', [
                    'date' => $opname->date?->format('d-m-Y'),
                ]);

                return;
            }

            $doc->materialUsages()->get()->each->delete();

            $doc->forceFill([
                'status' => 'CANCELLED',
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $alasan,
            ])->save();

            activity()->performedOn($doc)->withProperties(['alasan' => $alasan])->log('Batalkan pemakaian material '.$doc->doc_no);
        });

        $this->refresh();

        return $galat;
    }

    public function materialUsages(): MorphMany
    {
        return $this->morphMany(MaterialUsage::class, 'usageable');
    }
}
