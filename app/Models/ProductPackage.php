<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPackage extends Model
{
    protected $fillable = [
        'product_id',
        'package_name',
        'discount_text',
        'sale_price',
        'discount_price',
        'pkg_stock_out',
    ];

    protected $casts = [
        'sale_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'pkg_stock_out' => 'integer',
    ];

    // Main product
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

}
