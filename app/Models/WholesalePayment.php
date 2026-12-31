<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesalePayment extends Model
{
    protected $fillable = [
        'sale_id', 'payment_method_id', 'user_id', 'amount', 'transaction_id', 'payment_date', 'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
}
