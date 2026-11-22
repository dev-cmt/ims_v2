<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseItemBatch extends Model
{
    use HasFactory;

    protected $table = 'purchase_item_batches';

    protected $fillable = [
        'purchase_item_id',
        'product_id',
        'item_code',
        'sticker_code',
        'invoice_id',
        'is_sold',
        'scan_count',
    ];

    protected $casts = [
        'is_sold'    => 'boolean',
        'scan_count' => 'integer',
    ];

    // ─── Relationships ───────────────────────────────────────────

    public function purchaseItem()
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'invoice_id');
    }

    // ─── Sticker Code Generator ──────────────────────────────────

    /**
     * Generate a unique sticker code in format: yymmdd-XXXX
     * 4-digit sequential per day, zero-padded with collision prevention.
     */
    public static function generateStickerCode(): string
    {
        $prefix = date('ymd'); // e.g. 261003

        // Get the last code created today
        $lastCode = static::where('sticker_code', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('sticker_code');

        if ($lastCode && str_contains($lastCode, '-')) {
            $parts       = explode('-', $lastCode);
            $lastCounter = (int) end($parts);
            $counter     = $lastCounter + 1;
        } else {
            $counter = 1;
        }

        // Ensure absolute uniqueness
        do {
            $code = $prefix . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
            $counter++;
        } while (static::where('sticker_code', $code)->exists());

        return $code;
    }
}

