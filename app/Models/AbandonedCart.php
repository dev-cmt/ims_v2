<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbandonedCart extends Model
{
    protected $fillable = [
        'parent_id',
        'session_id',
        'store_id',
        'customer_name',
        'customer_address',
        'customer_phone',
        'abandoned_item',
        'discount',
        'shipping_cost',
        'subtotal',
        'total',
        'note',
    ];

    public function get_store()
    {
        return $this->hasOne(Store::class, 'id', 'store_id');
    }
}


