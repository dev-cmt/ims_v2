<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    protected $fillable = [
        'store_id',
        'title',
        'slug',
        'content',
        'status',
    ];

    protected $casts = [
        'status'   => 'integer',
        'store_id' => 'integer',
    ];

    /**
     * Get the store that owns the page.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /**
     * Scope active pages
     */
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
