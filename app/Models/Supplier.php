<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'balance', 'status'
    ];

    public function transactions()
    {
        return $this->hasMany(SupplierTransaction::class)->orderBy('created_at', 'desc');
    }
}
