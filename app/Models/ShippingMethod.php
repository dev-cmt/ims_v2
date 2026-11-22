<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $table = 'shipping_methods';

    protected $fillable = [
        'store_id',
        'type',
        'name',
        'amount',
        'status',
    ];

    protected $casts = [
        'amount'   => 'float',
        'status'   => 'integer',
        'store_id' => 'integer',
    ];

    /**
     * Relationship with Store
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /**
     * Alias for relationship
     */
    public function get_store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
}
