<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'package_id',
        'sku',
        'item_code',
        'quantity',
        'item_out',
        'purchase_price',
        'unit_price',
        'attributes',
        'sku_scan_dates',
    ];

    protected static function booted()
    {
        static::saved(function (SaleItem $item) {
            $item->syncComboProducts();
        });

        static::deleted(function (SaleItem $item) {
            SaleItemComboProduct::where('sale_item_id', $item->id)->delete();
        });
    }

    public function get_product()
    {
        return $this->hasOne(Product::class,  'id', 'product_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function package()
    {
        return $this->belongsTo(ProductPackage::class, 'package_id', 'id');
    }

    public function get_sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function combo_items()
    {
        return $this->hasMany(SaleItemComboProduct::class, 'sale_item_id', 'id');
    }

    public function comboItems()
    {
        return $this->hasMany(SaleItemComboProduct::class, 'sale_item_id', 'id');
    }

    public function sale_item_combo_products()
    {
        return $this->hasMany(SaleItemComboProduct::class, 'sale_item_id', 'id');
    }

    public function syncComboProducts(): void
    {
        if (!$this->id || !$this->product_id) return;

        $product = Product::with('get_combo_products')->find($this->product_id);
        if (!$product) return;

        $isCombo = ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) || !empty($product->combo_products);

        if (!$isCombo) {
            SaleItemComboProduct::where('sale_item_id', $this->id)->delete();
            return;
        }

        $comboList = [];
        $saleItemQty = (int) ($this->quantity ?: 1);
        $attrVal = $this->getAttribute('attributes');
        $rawAttributes = is_array($attrVal) ? json_encode($attrVal) : ($attrVal ? (string)$attrVal : null);

        if ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) {
            foreach ($product->get_combo_products as $combo) {
                $child = Product::find($combo->product_id);
                if (!$child) continue;

                $unitPrice = ($combo->discount_price > 0) ? (float)$combo->discount_price : (float)($combo->sale_price ?: ($child->sale_price ?: $child->regular_price ?: 0));
                $stockOut = (!empty($child->stock_out) && $child->stock_out > 0) ? (float)$child->stock_out : 1.0;

                $comboList[] = [
                    'sale_item_id' => $this->id,
                    'product_id'   => $child->id,
                    'combo_sku'    => $child->sku,
                    'item_code'    => $child->product_code,
                    'attributes'   => $rawAttributes,
                    'quantity'     => $saleItemQty,
                    'item_out'     => $stockOut,
                    'unit_price'   => $unitPrice,
                    'total_price'  => $unitPrice * $saleItemQty,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ];
            }
        } elseif (!empty($product->combo_products)) {
            $combo_ids = is_array($product->combo_products) ? $product->combo_products : json_decode($product->combo_products, true);
            if (is_array($combo_ids) && count($combo_ids)) {
                $children = Product::whereIn('id', $combo_ids)->get();
                foreach ($children as $child) {
                    $unitPrice = (float) ($child->sale_price ?: $child->regular_price ?: 0);
                    $stockOut = (!empty($child->stock_out) && $child->stock_out > 0) ? (float)$child->stock_out : 1.0;

                    $comboList[] = [
                        'sale_item_id' => $this->id,
                        'product_id'   => $child->id,
                        'combo_sku'    => $child->sku,
                        'item_code'    => $child->product_code,
                        'attributes'   => $rawAttributes,
                        'quantity'     => $saleItemQty,
                        'item_out'     => $stockOut,
                        'unit_price'   => $unitPrice,
                        'total_price'  => $unitPrice * $saleItemQty,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ];
                }
            }
        }

        SaleItemComboProduct::where('sale_item_id', $this->id)->delete();
        if (!empty($comboList)) {
            SaleItemComboProduct::insert($comboList);
        }
    }

    public function getAttributeNames()
    {
        $ids = json_decode($this->getRawOriginal('attributes'), true) ?? [];
        return $ids ? DB::table('attribute_items')->whereIn('id', $ids)->pluck('name')->implode(', ') : '';
    }
}
