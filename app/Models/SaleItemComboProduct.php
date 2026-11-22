<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItemComboProduct extends Model
{
    use HasFactory;

    protected $table = 'sale_item_combo_products';

    protected $fillable = [
        'sale_item_id',
        'product_id',
        'combo_sku',
        'item_code',
        'attributes',
        'quantity',
        'item_out',
        'unit_price',
        'total_price',
    ];

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class, 'sale_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
