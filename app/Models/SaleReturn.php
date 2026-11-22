<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SaleReturn extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 0; // Processing queue
    public const STATUS_COMPLETED = 1; // Completed / Return Received
    public const STATUS_CLEARED   = 2; // Cleared from active list

    protected $fillable = [
        'sale_id',
        'customer_id',
        'return_reason',
        'refund_amount',
        'refund_status',
        'items_payload',
    ];

    protected $casts = [
        'sale_id'       => 'integer',
        'customer_id'   => 'integer',
        'refund_amount' => 'decimal:4',
        'refund_status' => 'integer',
        'items_payload' => 'array',
    ];

    public function get_sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id')
            ->select(
                'id', 'invoice_no', 'customer_name', 'customer_phone',
                'customer_address', 'courier_id', 'consignment_id', 'courier_tracking_code',
                'total', 'sub_total', 'discount', 'paid', 'due', 'shipping_cost', 'created_at', 'status'
            )->with('get_courier', 'sale_items');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class, 'sale_return_id', 'id');
    }

    public function sale_return_items()
    {
        return $this->hasMany(SaleReturnItem::class, 'sale_return_id', 'id');
    }
}
