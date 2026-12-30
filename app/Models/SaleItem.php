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

    public function syncComboProducts(?array $comboVariants = null): void
    {
        if (!$this->id || !$this->product_id) return;

        $product = Product::with('get_combo_products')->find($this->product_id);
        if (!$product) return;

        $isCombo = ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) || !empty($product->combo_products);

        if (!$isCombo) {
            SaleItemComboProduct::where('sale_item_id', $this->id)->delete();
            return;
        }

        // Preserve existing per-child variant selections when caller does not supply overrides
        $existingByProduct = SaleItemComboProduct::where('sale_item_id', $this->id)
            ->get()
            ->keyBy('product_id');

        $comboList = [];
        $saleItemQty = (int) ($this->quantity ?: 1);
        $attrVal = $this->getAttribute('attributes');
        $rawAttributes = is_array($attrVal) ? json_encode($attrVal) : ($attrVal ? (string)$attrVal : null);

        $resolveChildVariant = function (Product $child) use ($comboVariants, $existingByProduct, $rawAttributes): array {
            $childId = $child->id;
            $override = is_array($comboVariants) ? ($comboVariants[$childId] ?? $comboVariants[(string) $childId] ?? null) : null;

            if (is_array($override)) {
                $attrIds = $override['attribute_item_ids'] ?? ($override['attributes'] ?? null);
                $variantSku = $override['variant_sku'] ?? ($override['combo_sku'] ?? null);
                $variantCode = $override['variant_code'] ?? ($override['item_code'] ?? null);

                // Look up variant from DB if only attribute IDs were passed
                if ($attrIds !== null && (!$variantSku || !$variantCode)) {
                    $idsArr = is_array($attrIds) ? $attrIds : (json_decode((string) $attrIds, true) ?? []);
                    $idsArr = array_values(array_filter($idsArr, 'is_numeric'));
                    if (!empty($idsArr)) {
                        sort($idsArr);
                        $normalized = json_encode(array_map('strval', $idsArr), JSON_UNESCAPED_SLASHES);
                        $variant = ProductAttribute::where('product_id', $childId)
                            ->whereRaw('BINARY attribute_item_ids = ?', [$normalized])
                            ->first();
                        if ($variant) {
                            $variantSku = $variantSku ?: $variant->variant_sku;
                            $variantCode = $variantCode ?: $variant->variant_code;
                            $attrIds = $variant->attribute_item_ids;
                        } else {
                            $attrIds = $normalized;
                        }
                    }
                }

                $attrJson = is_array($attrIds)
                    ? json_encode(array_values(array_map('strval', $attrIds)), JSON_UNESCAPED_SLASHES)
                    : ($attrIds ? (string) $attrIds : null);

                return [
                    'combo_sku'  => $variantSku ?: $child->sku,
                    'item_code'  => $variantCode ?: $child->product_code,
                    'attributes' => $attrJson,
                ];
            }

            // Preserve existing saved variant selection if present
            if ($existing = $existingByProduct->get($childId)) {
                $existingAttr = $existing->getRawOriginal('attributes');
                return [
                    'combo_sku'  => $existing->combo_sku ?: $child->sku,
                    'item_code'  => $existing->item_code ?: $child->product_code,
                    'attributes' => is_array($existingAttr) ? json_encode($existingAttr, JSON_UNESCAPED_SLASHES) : ($existingAttr ? (string) $existingAttr : null),
                ];
            }

            return [
                'combo_sku'  => $child->sku,
                'item_code'  => $child->product_code,
                'attributes' => $rawAttributes,
            ];
        };

        if ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) {
            foreach ($product->get_combo_products as $combo) {
                $child = Product::find($combo->product_id);
                if (!$child) continue;

                $unitPrice = ($combo->discount_price > 0) ? (float)$combo->discount_price : (float)($combo->sale_price ?: ($child->sale_price ?: $child->regular_price ?: 0));
                $stockOut = (!empty($child->stock_out) && $child->stock_out > 0) ? (float)$child->stock_out : 1.0;
                $resolved = $resolveChildVariant($child);

                $comboList[] = [
                    'sale_item_id' => $this->id,
                    'product_id'   => $child->id,
                    'combo_sku'    => $resolved['combo_sku'],
                    'item_code'    => $resolved['item_code'],
                    'attributes'   => $resolved['attributes'],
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
                    $resolved = $resolveChildVariant($child);

                    $comboList[] = [
                        'sale_item_id' => $this->id,
                        'product_id'   => $child->id,
                        'combo_sku'    => $resolved['combo_sku'],
                        'item_code'    => $resolved['item_code'],
                        'attributes'   => $resolved['attributes'],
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
