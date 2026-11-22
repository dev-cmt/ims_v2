<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PathaoZone extends Model
{
    protected $fillable = [
        'parent_id',
        'city_id',
        'name',
    ];

    public function city()
    {
        return $this->belongsTo(PathaoCity::class, 'city_id', 'id');
    }

    // Optionally: sales in this zone
    public function sales()
    {
        return $this->hasMany(Sale::class, 'zone_id', 'id');
    }
}
