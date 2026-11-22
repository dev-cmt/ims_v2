<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const TYPE_PURCHASE = 0;
    public const TYPE_SALE = 1;
    public const TYPE_SALE_RETURN = 2;
    public const TYPE_PURCHASE_RETURN = 3;
    public const TYPE_ADJUSTMENT = 4;

    public const STATUS_PENDING = 0;
    public const STATUS_COMPLETED = 1;

    protected $casts = [
        'type' => 'integer',
        'quantity' => 'integer',
        'after_qty' => 'integer',
        'reference_id' => 'integer',
        'status' => 'integer',
    ];

    protected $fillable = [
        'product_id',
        'sku',
        'item_code',
        'type',
        'quantity',
        'after_qty',
        'reference_type',
        'reference_id',
        'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (StockMovement $movement) {
            // Calculate previous stock if after_qty is not set
            if ($movement->after_qty === null) {
                $prevQuery = static::where('product_id', $movement->product_id);
                if (!empty($movement->item_code)) {
                    $prevQuery->where(function ($q) use ($movement) {
                        $q->where('item_code', $movement->item_code)
                          ->orWhere('sku', $movement->sku ?: $movement->item_code);
                    });
                } elseif (!empty($movement->sku)) {
                    $prevQuery->where('sku', $movement->sku);
                } else {
                    $prevQuery->where(function ($q) {
                        $q->whereNull('sku')->orWhere('sku', '');
                    });
                }
                $lastMovement = $prevQuery->latest('id')->first();

                if ($lastMovement !== null && $lastMovement->after_qty !== null) {
                    $previousQty = (int) $lastMovement->after_qty;
                    $qty = abs((int) $movement->quantity);
                    switch ((int) $movement->type) {
                        case self::TYPE_PURCHASE:
                        case self::TYPE_SALE_RETURN:
                            $changeQty = $qty;
                            break;
                        case self::TYPE_SALE:
                        case self::TYPE_PURCHASE_RETURN:
                            $changeQty = -$qty;
                            break;
                        case self::TYPE_ADJUSTMENT:
                            $changeQty = (int) $movement->quantity;
                            break;
                        default:
                            $changeQty = 0;
                            break;
                    }
                    $movement->after_qty = $previousQty + $changeQty;
                } else {
                    $code = $movement->item_code ?: $movement->sku;
                    $movement->after_qty = 0;
                }
            }
        });
    }


    /*-----------------------------------
     | Relationships
     *----------------------------------*/

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    /**
     * Polymorphic: resolves to Purchase, Sale, StockAdjustment, etc.
     * based on reference_type / reference_id columns.
     */
    public function reference()
    {
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }

}
