<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'store_id', 'p_id', 'name', 'email', 'phone', 'address', 'balance', 'trade_license', 'is_wholesale', 'status'
    ];

    public function get_store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
}
