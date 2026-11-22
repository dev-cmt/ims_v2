<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductAttribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'attribute_item_ids',
        'variant_sku',
        'variant_code',
        'variant_image',
        'variant_purchase_cost',
        'variant_price',
        'variant_wholesale_price',
        'variant_stock'
    ];

    protected static function booted(): void
    {
        static::creating(function (ProductAttribute $attr) {
            if (empty($attr->variant_code)) {
                $product = $attr->product_id ? Product::find($attr->product_id) : null;
                $productCode = $product->product_code ?? '00000';
                do {
                    $code = $productCode . '-' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
                } while (static::where('variant_code', $code)->exists());
                $attr->variant_code = $code;
            }
        });
    }

    public function getItemCodeAttribute()
    {
        return $this->variant_code ?: $this->variant_sku;
    }

    /**
     * Get real stock from purchase_items.quantity for this variant.
     */
    public function getPurchaseStockAttribute()
    {
        return (int) \App\Models\PurchaseItem::where('product_id', $this->product_id)
            ->where(function ($q) {
                if ($this->variant_code) {
                    $q->where('item_code', $this->variant_code)
                      ->orWhere('sku', $this->variant_sku);
                } else {
                    $q->where('sku', $this->variant_sku);
                }
            })
            ->sum('quantity');
    }

    public function get_product()
    {
        return $this->belongsTo(Product::class,'product_id','id');
    }

    public function getAttributeNames()
    {
        $ids = $this->attribute_item_ids;

        if (is_string($ids)) {
            $ids = json_decode($ids, true);
        }

        if (empty($ids)) {
            return 'Standard';
        }

        return DB::table('attribute_items')
            ->whereIn('id', (array) $ids)
            ->pluck('name')
            ->implode(', ');
    }

    // ["15","1"] DB তে auto save হবে: ["1","15"]
    public function setAttributeItemIdsAttribute($value)
    {
        $array = (array) json_decode(is_array($value) ? json_encode($value) : $value, true);
        sort($array);
        $this->attributes['attribute_item_ids'] = json_encode(array_map('strval', $array), JSON_UNESCAPED_SLASHES);
    }
}
