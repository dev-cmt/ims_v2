<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCombo extends Model
{
    protected $fillable = [
        'combo_product_id',
        'product_id',
        'sale_price',
        'discount_price',
    ];

    // Main product
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // Combo product
    public function comboProducts()
    {
        return $this->belongsTo(Product::class, 'combo_product_id');
    }

}
