<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PathaoCity extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
    ];


    public function zones()
    {
        return $this->hasMany(PathaoZone::class, 'city_id', 'id');
    }

    // Optionally: sales in this city
    public function sales()
    {
        return $this->hasMany(Sale::class, 'city_id', 'id');
    }
}
