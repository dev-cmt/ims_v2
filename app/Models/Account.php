<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = ['name', 'type', 'balance'];

    public function journalItems()
    {
        return $this->hasMany(JournalEntryItem::class);
    }
}
