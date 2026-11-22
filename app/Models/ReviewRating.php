<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewRating extends Model
{
    protected $fillable = ['store_id', 'product_id', 'name', 'email','rating', 'summary', 'status', 'image'];

    public function get_product()
    {
        return $this->hasOne(Product::class, 'id', 'product_id')->select('id','name');
    }

    public function get_store()
    {
        return $this->hasOne(Store::class, 'id', 'store_id')->select('id','name');
    }
}
