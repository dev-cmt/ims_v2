<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'sku',
        'item_code',
        'purchase_qty',
        'recived_qty',
        'quantity',
        'purchase_cost',
        'total',
        'sell_priority'
    ];

    protected $casts = [
        'purchase_id'   => 'integer',
        'product_id'    => 'integer',
        'purchase_qty'  => 'integer',
        'recived_qty'   => 'integer',
        'quantity'      => 'integer',
        'purchase_cost' => 'decimal:2',
        'total'         => 'decimal:2',
        'sell_priority' => 'integer',
    ];

    /**
     * Scope to order purchase items by sell_priority ASC, then by id ASC.
     */
    public function scopeOrderedBySellPriority($query)
    {
        return $query->orderBy('sell_priority', 'asc')->orderBy('id', 'asc');
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id', 'id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function get_product()
    {
        return $this->hasOne(Product::class, 'id', 'product_id')->with('get_product_attributes');
    }

    public function batches()
    {
        return $this->hasMany(PurchaseItemBatch::class, 'purchase_item_id', 'id');
    }
}
