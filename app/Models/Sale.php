<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Sale extends Model
{
    protected $fillable = [
        'p_id',
        'store_id',
        'customer_id',
        'invoice_no',
        'source',
        'date',
        'tax',
        'customer_name',
        'customer_phone',
        'customer_address',
        'customer_activity',
        'sub_total',
        'shipping_cost',
        'shipping_method',
        'payment_method',
        'discount',
        'total',
        'paid',
        'due',

        'c_target_amount',      // 1000 (Total Sale Amount)
        'c_delivery_charge',    // 150 (optional)
        'c_cod_charge',         // 10 (optional)
        'c_discount',           // 20 (optional)
        'c_delivery_fee',       //* c_delivery_charge +  c_cod_charge - c_discount = 140
        'c_collected_amount',   //* 1000
        'c_paid_amount',        // c_collected_amount - c_delivery_fee = 860
        'payment_status',       // paid-1, due-0 , partial-2
        'courier_settlement_done', // 1-yes, 0-no
        'courier_settled_at',

        'customer_note',
        'staff_note',
        'status',
        'status_reason',
        'error_msg',
        'is_return_received',
        'received_time',
        'courier_id',
        'city_id',
        'zone_id',
        'consignment_id',
        'courier_tracking_code',
        'courier_status',
        'courier_status_reason',
        'courier_api_response',
        'is_sent_to_courier',
        'assigned_to',
        'is_wholesale',
        'is_ai_agent',
    ];

    public function get_store()
    {
        return $this->hasOne(Store::class, 'id', 'store_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function metaConversionEvents()
    {
        return $this->hasMany(MetaConversionEvent::class, 'sale_id', 'id');
    }

    public function metaConversionEvent()
    {
        return $this->hasOne(MetaConversionEvent::class, 'sale_id', 'id')->where('event_name', 'Purchase');
    }

    public function get_user()
    {
        return $this->hasOne(User::class, 'id', 'assigned_to');
    }

    public function get_courier()
    {
        return $this->hasOne(Courier::class, 'id', 'courier_id');
    }

    public function pathaoCity()
    {
        return $this->belongsTo(PathaoCity::class, 'city_id', 'parent_id');
    }
    public function pathaoZone()
    {
        return $this->belongsTo(PathaoZone::class, 'zone_id', 'parent_id');
    }
    public function carrybeeCity()
    {
        return $this->belongsTo(CarrybeeCity::class, 'city_id', 'parent_id');
    }
    public function carrybeeZone()
    {
        return $this->belongsTo(CarrybeeZone::class, 'zone_id', 'parent_id');
    }

    public function get_courier_city()
    {
        if ($this->courier_id == 1) {
            $data = DB::table('pathao_cities')->where('parent_id', $this->city_id)->select('id', 'name')->first();
            if ($data) {
                return $data->name;
            } else {
                return null;
            }
        }elseif ($this->courier_id == 5) {
            $data = DB::table('carrybee_cities')->where('parent_id', $this->city_id)->select('id', 'name')->first();
            if ($data) {
                return $data->name;
            } else {
                return null;
            }
        } else {
            return null;
        }
    }

    public function get_courier_zone()
    {
        if ($this->courier_id == 1) {
            $data = DB::table('pathao_zones')->where('parent_id', $this->zone_id)->select('id', 'name')->first();
            if ($data) {
                return $data->name;
            } else {
                return null;
            }
        }elseif ($this->courier_id == 5) {
            $data = DB::table('carrybee_zones')->where('parent_id', $this->zone_id)->select('id', 'name')->first();
            if ($data) {
                return $data->name;
            } else {
                return null;
            }
        } else {
            return null;
        }
    }

    public function sale_items()
    {
        return $this->hasMany(SaleItem::class, 'sale_id', 'id')->with('get_product');
    }

    public function wholesalePayments()
    {
        return $this->hasMany(WholesalePayment::class, 'sale_id', 'id')
            ->with('paymentMethod')
            ->orderBy('payment_date')
            ->orderBy('id');
    }

    public function get_profit()
    {
        $profit = 0;
        foreach ($this->sale_items as $sale_item) {
            $purchase_price = ($sale_item->purchase_price * $sale_item->quantity);
            $unit_price = ($sale_item->unit_price * $sale_item->quantity);
            $profit += ($unit_price - $purchase_price);
        }
        return $profit;
    }
}
