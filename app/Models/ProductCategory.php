<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'product_id', 'category_id'
    ];

    public function get_category()
    {
        return $this->hasOne(Category::class, 'id','category_id')->select('id','name');
    }
}
