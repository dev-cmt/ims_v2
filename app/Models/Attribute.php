<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'has_image', 'status'
    ];

    public function get_items()
    {
        return $this->hasMany(AttributeItem::class, 'attribute_id', 'id');
    }

    public function get_store()
    {
        return $this->belongsTo(Store::class,'store_id','id');
    }

}
