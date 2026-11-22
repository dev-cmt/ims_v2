<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = [
        'supplier_id',
        'memo_number',
        'date',
        'status',
        'remarks',
        'sub_total',
        'discount',
        'tax',
        'previous_due',
        'total',
        'paid_amount',
        'due_amount',
        'payment_mode'
    ];

    protected static function booted(): void
    {
        static::creating(function (Purchase $purchase) {
            if (empty($purchase->memo_number)) {
                $purchase->memo_number = static::generateMemoNumber();
            }
        });
    }

    /**
     * Auto-generate a unique memo number in format: PUR-yymmdd-XXXX
     */
    public static function generateMemoNumber(): string
    {
        $prefix = 'PUR-' . date('ymd');

        $lastMemo = static::where('memo_number', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('memo_number');

        if ($lastMemo && str_contains($lastMemo, '-')) {
            $parts       = explode('-', $lastMemo);
            $lastCounter = (int) end($parts);
            $counter     = $lastCounter + 1;
        } else {
            $counter = 1;
        }

        do {
            $code = $prefix . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
            $counter++;
        } while (static::where('memo_number', $code)->exists());

        return $code;
    }

    public function get_store()
    {
        return $this->hasOne(Store::class, 'id', 'store_id');
    }

    public function get_supplier()
    {
        return $this->hasOne(Supplier::class, 'id', 'supplier_id');
    }

    public function purchase_items()
    {
        return $this->hasMany(PurchaseItem::class,'purchase_id','id')->with('get_product');
    }
}
