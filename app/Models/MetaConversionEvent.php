<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaConversionEvent extends Model
{

    protected $fillable = [
        'sale_id',
        'event_name',
        'event_id',
        'status',
        'payload',
        'response',
        'attempts',
        'sent_at',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
        'response' => 'array',
        'sent_at' => 'datetime',
        'attempts' => 'integer',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }
}
