<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'transaction_type',
        'payment_method',
        'purchase_id',
        'supplier_id',
        'date',
        'title',
        'amount',
        'note',
    ];
}
