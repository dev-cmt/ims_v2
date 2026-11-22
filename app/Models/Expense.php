<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = ['expense_category_id', 'payment_method_id', 'date',  'name', 'amount', 'note'];

    public function get_expense_category(){
        return $this->hasOne(ExpenseCategory::class, 'id','expense_category_id');
    }

    public function get_payment_method(){
        return $this->hasOne(PaymentMethod::class, 'id','payment_method_id');
    }
}
