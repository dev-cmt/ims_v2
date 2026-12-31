<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'category_ids',
        'store_ids',
        'parent_id',
        'name',
        'slug',
        'sku',
        'product_code',
        'description',
        'image',
        'thumbnail',
        'hover_image',
        'image_gallery',
        'choice_attributes',
        'expire_date',
        'weight',
        'tax',
        'has_variant',
        'has_package',
        'product_cost',
        'regular_price',
        'sale_price',
        'wholesale_price',
        'min_wholesale_qty',
        'alert_quantity',
        'sold_quantity',
        'total_stock',
        'stock_out',
        'combo_products',
        'is_combo_show',
        'delivery_text',
        'product_tag',
        'position',
        'free_shipping',
        'related_products',
        'status',
        'is_attempt'
    ];

    protected $casts = [
        'category_ids'     => 'array',
        'store_ids'        => 'array',
        'image_gallery'    => 'array',
        'position'         => 'integer',
        'free_shipping'    => 'boolean',
        'related_products' => 'array',
        'is_combo_show'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->product_code)) {
                do {
                    $code = str_pad((string) mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
                } while (static::where('product_code', $code)->exists());
                $product->product_code = $code;
            }
        });

        static::saving(function (Product $product) {
            if (!empty($product->has_variant) && !empty($product->has_package)) {
                throw new \InvalidArgumentException('A product cannot have both has_variant and has_package active at the same time.');
            }
        });
    }

    public function getItemCodeAttribute()
    {
        return $this->product_code ?: $this->sku;
    }

    /*-----------------------------------
     | Relationships & Accessors
     *----------------------------------*/
    public function get_package()
    {
        return $this->hasMany(ProductPackage::class, 'product_id', 'id');
    }
    public function get_combo_products()
    {
        return $this->hasMany(ProductCombo::class, 'combo_product_id', 'id');
    }

    public function get_category()
    {
        // First category for backward compatibility
        $ids = is_array($this->category_ids) ? $this->category_ids : (json_decode($this->category_ids ?? '[]', true) ?? []);
        $firstId = !empty($ids) ? (int) $ids[0] : 0;
        return $this->belongsTo(Category::class, 'id', 'id')->where('id', $firstId);
    }

    public function getCategoriesListAttribute()
    {
        $ids = is_array($this->category_ids) ? $this->category_ids : (json_decode($this->category_ids ?? '[]', true) ?? []);
        if (empty($ids)) return collect();
        return Category::whereIn('id', (array)$ids)->get();
    }

    public function getStoresListAttribute()
    {
        $ids = is_array($this->store_ids) ? $this->store_ids : (json_decode($this->store_ids ?? '[]', true) ?? []);
        if (empty($ids)) return collect();
        return Store::whereIn('id', (array)$ids)->get();
    }

    public function getCategoryNamesAttribute()
    {
        return $this->categories_list->pluck('name')->implode(', ');
    }

    public function get_product_attributes()
    {
        return $this->hasMany(ProductAttribute::class, 'product_id', 'id');
    }

    public function attributeImages()
    {
        return $this->hasMany(ProductAttributeImage::class, 'product_id', 'id');
    }

    public function variantItems()
    {
        $ids = $this->get_product_attributes
            ->pluck('attribute_item_ids')
            ->filter()
            ->flatMap(fn($v) => is_array($v) ? $v : (json_decode($v, true) ?? []))
            ->unique();

        if ($ids->isEmpty()) return collect();

        return AttributeItem::with('attribute')
            ->whereIn('id', $ids)
            ->get()
            ->groupBy('attribute_id')
            ->map(fn($g) => [
                'attribute_id'   => $g->first()->attribute_id,
                'attribute_name' => optional($g->first()->attribute)->name ?? 'Unknown',
                'has_image'      => (bool) optional($g->first()->attribute)->has_image,
                'values' => $g->map(fn($i) => [
                    'id' => $i->id,
                    'name' => $i->name
                ])->values(),
            ])->values();
    }

    public function assignedItemIds()
    {
        return $this->get_product_attributes
            ->pluck('attribute_item_ids')->flatMap(fn($v) => (array)$v)->unique()->toArray();
    }

    public function isCombo()
    {
        return !empty($this->combo_products) || ($this->get_combo_products()->exists());
    }

    public function parent()
    {
        return $this->belongsTo(Product::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Product::class, 'parent_id');
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class, 'product_id', 'id');
    }

}
