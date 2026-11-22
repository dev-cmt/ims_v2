<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SaleReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_return_id',
        'purchase_item_id',  // purchase_items.purchase_id of the originating lot
        'sku',
        'item_code',
        'quantity',
        'unit_price',
        'is_restockable',
    ];

    protected $casts = [
        'sale_return_id'  => 'integer',
        'purchase_item_id' => 'integer',
        'quantity'        => 'integer',
        'unit_price'      => 'decimal:4',
        'is_restockable'  => 'boolean',
    ];

    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class, 'sale_return_id', 'id');
    }

    public function product()
    {
        // Lookup via item_code → product_code (simple products)
        // or item_code → variant_code on product_attributes (variant products)
        return $this->belongsTo(Product::class, 'item_code', 'product_code');
    }

    public function purchaseItem()
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id', 'purchase_id');
    }
}
