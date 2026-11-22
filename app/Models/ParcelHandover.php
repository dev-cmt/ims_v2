<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ParcelHandover extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'is_temp',
    ];

    public function get_sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id')
            ->select('id', 'invoice_no', 'courier_id', 'status', 'created_at',
                     'customer_name', 'customer_phone', 'customer_address', 'total')
            ->with('get_courier', 'sale_items');
    }

    public function sales()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    /**
     * Items that were handed-over or returned, tracked in parcel_handover_items.
     */
    public function items()
    {
        return $this->hasMany(ParcelHandoverItem::class, 'parcel_handover_id', 'id');
    }

    public function handoverItems()
    {
        return $this->items()->where('type', 'handover');
    }

    public function returnItems()
    {
        return $this->items()->where('type', 'return');
    }
}
