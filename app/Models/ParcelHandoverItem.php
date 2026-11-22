<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParcelHandoverItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'parcel_handover_id',
        'purchase_id',
        'sku',
        'item_code',
        'quantity',
        'unit_price',
    ];

    protected $casts = [
        'parcel_handover_id' => 'integer',
        'purchase_id'        => 'integer',
        'quantity'           => 'integer',
        'unit_price'         => 'decimal:2',
    ];

    public function parcelHandover()
    {
        return $this->belongsTo(ParcelHandover::class, 'parcel_handover_id', 'id');
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id', 'id');
    }

    public function purchaseItem()
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_id', 'purchase_id');
    }
}
