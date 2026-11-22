<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Log;

class StockService
{
    protected static function productIds(Product $target, Product $product): array
    {
        $childIds = Product::where('parent_id', $target->id)->pluck('id')->all();

        return array_values(array_unique(array_merge(
            [$target->id, $product->id],
            $childIds
        )));
    }

    protected static function attributeIds($attributes): ?array
    {
        if (is_array($attributes)) {
            if (isset($attributes['attribute_item_ids'])) {
                $attributes = $attributes['attribute_item_ids'];
            } elseif (isset($attributes['attributes'])) {
                $attributes = $attributes['attributes'];
            }
        }

        if (!is_array($attributes)) {
            $attributes = json_decode((string) $attributes, true);
        }

        if (!is_array($attributes) || empty($attributes)) {
            return null;
        }

        $attributes = array_map('strval', array_values($attributes));
        sort($attributes);

        return $attributes;
    }

    protected static function variantCodeQuery($query, string $code)
    {
        return $query->where(function ($q) use ($code) {
            $q->where('variant_code', $code)->orWhere('variant_sku', $code);
        });
    }

    protected static function variantsByAttributes(array $productIds, array $attributeIds)
    {
        $variants = ProductAttribute::whereIn('product_id', $productIds)->get();
        $matches = collect();

        foreach ($variants as $variant) {
            $variantIds = self::attributeIds($variant->attribute_item_ids);
            if ($variantIds === $attributeIds) {
                $matches->push($variant);
            }
        }

        return $matches;
    }

    protected static function variantByAttributes(array $productIds, array $attributeIds): ?ProductAttribute
    {
        return self::variantsByAttributes($productIds, $attributeIds)->first();
    }

    /**
     * Resolve target (parent) product, variant, target Item Code, and variant flag.
     * Returns: [$target, $targetVariant, $isVariant, $product, $targetItemCode, $productIds, $allCodes] or null if product not found.
     */
    protected static function resolveTarget(?int $productId, ?string $itemCode = null, $attributes = null, ?string $sku = null): ?array
    {
        if (!$productId || !($product = Product::find($productId))) {
            return null;
        }

        $target = $product;
        while ($target->parent_id && $target->id != $target->parent_id) {
            $parent = Product::find($target->parent_id);
            if (!$parent) {
                break;
            }
            $target = $parent;
        }

        $productIds = self::productIds($target, $product);
        $isVariant = $target->has_variant
            || $product->has_variant
            || ProductAttribute::whereIn('product_id', $productIds)->exists();
        $targetVariant = $isVariant ? self::findTargetVariant($target, $product, $itemCode, $attributes, $sku) : null;

        $targetItemCode = $targetVariant->variant_code ?? $itemCode ?? $target->product_code ?? $product->product_code;

        $allCodes = [$targetItemCode, $itemCode, $sku];
        if (!$targetVariant) {
            $allCodes[] = $target->product_code;
            $allCodes[] = $target->sku;
            $allCodes[] = $product->product_code;
            $allCodes[] = $product->sku;
        }
        if ($targetVariant) {
            $allCodes[] = $targetVariant->variant_code;
            $allCodes[] = $targetVariant->variant_sku;

            $attributeIds = self::attributeIds($targetVariant->attribute_item_ids);
            if ($attributeIds) {
                foreach (self::variantsByAttributes($productIds, $attributeIds) as $peer) {
                    $allCodes[] = $peer->variant_code;
                    $allCodes[] = $peer->variant_sku;
                }
            }
        }

        $allCodes = array_values(array_unique(array_filter($allCodes)));

        return [$target, $targetVariant, $isVariant, $product, $targetItemCode, $productIds, $allCodes];
    }

    /**
     * Find matching variant on target (parent or main) product or child product
     */
    protected static function findTargetVariant(Product $target, Product $product, ?string $itemCode = null, $attributes = null, ?string $sku = null): ?ProductAttribute
    {
        $productIds = self::productIds($target, $product);
        $lookupCode = $itemCode ?: $sku;

        if (empty($attributes) && $lookupCode) {
            $attributes = self::variantCodeQuery(
                ProductAttribute::whereIn('product_id', $productIds),
                $lookupCode
            )->value('attribute_item_ids');
        }

        $attributeIds = self::attributeIds($attributes);
        if ($attributeIds) {
            $targetVariant = self::variantByAttributes([$target->id], $attributeIds);
            if ($targetVariant) {
                return $targetVariant;
            }

            $variant = self::variantByAttributes($productIds, $attributeIds);
            if ($variant) {
                return $variant;
            }
        }

        if ($lookupCode) {
            $variant = self::variantCodeQuery(
                ProductAttribute::where('product_id', $target->id),
                $lookupCode
            )->first();
            $variant = $variant ?: self::variantCodeQuery(
                ProductAttribute::whereIn('product_id', $productIds),
                $lookupCode
            )->first();
            if ($variant) return $variant;
        }

        $baseCodes = [$target->product_code, $product->product_code, $target->sku, $product->sku];
        if ($lookupCode && in_array($lookupCode, array_filter($baseCodes))) {
            return ProductAttribute::where('product_id', $target->id)->first()
                ?: ProductAttribute::whereIn('product_id', $productIds)->first();
        }

        return null;
    }

    /**
     * Build base query for PurchaseItem lots matching resolved target.
     */
    protected static function targetLotsQuery(array $resolved)
    {
        [$target, $targetVariant, $isVariant, $product, $targetItemCode, $productIds, $allCodes] = $resolved;

        $query = PurchaseItem::whereIn('product_id', $productIds);
        if (empty($allCodes)) {
            return $query;
        }

        return $query->where(function ($q) use ($allCodes, $target, $product, $isVariant, $targetVariant) {
            $q->whereIn('item_code', $allCodes)
                ->orWhereIn('sku', $allCodes);

            if (!$targetVariant) {
                if ($product->parent_id) {
                    $q->orWhere('product_id', $product->id);
                }

                $q->orWhere(function ($parentQuery) use ($target) {
                    $parentQuery->where('product_id', $target->id)->whereNull('item_code')->whereNull('sku');
                });
            }
        });
    }

    /**
     * Log stock movement ledger entry.
     */
    protected static function logMovement(int $productId, ?string $sku, ?string $code, int $type, int $qty, string $refType, int $refId): void
    {
        try {
            StockMovement::create([
                'product_id'     => $productId,
                'sku'            => $sku,
                'item_code'      => $code,
                'type'           => $type,
                'quantity'       => $qty,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'status'         => StockMovement::STATUS_COMPLETED,
            ]);
        } catch (\Throwable $e) {
            Log::error("StockMovement Log Error: " . $e->getMessage());
        }
    }

    /**
     * Stock Out (FIFO lot deduction using PurchaseItem->quantity).
     */
    public static function stockOut(?int $productId, int $qty, ?string $sku = null, string $refType = '', int $refId = 0, $attributes = null, ?string $itemCode = null): ?int
    {
        if ($qty <= 0) return null;

        $resolved = self::resolveTarget($productId, $itemCode, $attributes, $sku);
        if (!$resolved) return null;

        [$target, $targetVariant, $isVariant, $product, $targetItemCode] = $resolved;

        $lotsQuery = self::targetLotsQuery($resolved);
        $lots = (clone $lotsQuery)->where('quantity', '>', 0)->orderedBySellPriority()->get();
        $remaining = $qty;
        $usedPurchaseId = null;

        foreach ($lots as $lot) {
            if ($remaining <= 0) break;
            if ($usedPurchaseId === null) {
                $usedPurchaseId = $lot->purchase_id;
            }
            $deduct = min((int)$lot->quantity, $remaining);
            $lot->decrement('quantity', $deduct);
            $remaining -= $deduct;
        }

        if ($remaining > 0) {
            $fallback = $lots->last() ?: (clone $lotsQuery)->latest('id')->first();
            if ($fallback) {
                $fallback->decrement('quantity', $remaining);
                if ($usedPurchaseId === null) {
                    $usedPurchaseId = $fallback->purchase_id;
                }
            }
        }

        $refLower = strtolower($refType);
        if (str_contains($refLower, 'adjustment')) {
            $type = StockMovement::TYPE_ADJUSTMENT;
        } elseif (str_contains($refLower, 'purchasereturn') || str_contains($refLower, 'purchase_return')) {
            $type = StockMovement::TYPE_PURCHASE_RETURN;
        } else {
            $type = StockMovement::TYPE_SALE;
        }

        $effectiveSku = ($targetVariant && $targetVariant->variant_sku)
            ? $targetVariant->variant_sku
            : ($sku ?: $product->sku);

        self::logMovement(
            $target->id,
            $effectiveSku,
            $targetItemCode,
            $type,
            $type === StockMovement::TYPE_ADJUSTMENT ? -$qty : $qty,
            $refType ?: 'App\Models\Sale',
            $refId
        );

        return $usedPurchaseId;
    }

    /**
     * Stock In (Add to PurchaseItem->quantity).
     */
    public static function stockIn(?int $productId, int $qty, ?string $sku = null, string $refType = '', int $refId = 0, ?int $purchaseId = null, $attributes = null, ?string $itemCode = null): bool
    {
        if ($qty <= 0) return false;

        $resolved = self::resolveTarget($productId, $itemCode, $attributes, $sku);
        if (!$resolved) return false;

        [$target, $targetVariant, $isVariant, $product, $targetItemCode] = $resolved;

        $lots = self::targetLotsQuery($resolved)->orderedBySellPriority()->get();
        if ($lots->isEmpty()) return false;

        if ($purchaseId) {
            $item = $lots->firstWhere('purchase_id', $purchaseId) ?: $lots->last();
            if ($item) {
                $item->increment('quantity', $qty);
            }
        } else {
            $remaining = $qty;
            foreach ($lots as $lot) {
                if ($remaining <= 0) break;
                $cap = max((int)$lot->recived_qty, (int)$lot->purchase_qty, 0);
                if ($lot->quantity < $cap) {
                    $add = min($cap - $lot->quantity, $remaining);
                    $lot->increment('quantity', $add);
                    $remaining -= $add;
                }
            }
            if ($remaining > 0 && ($fallback = $lots->last())) {
                $fallback->increment('quantity', $remaining);
            }
        }

        $refLower = strtolower($refType);
        if (str_contains($refLower, 'salereturn') || str_contains($refLower, 'sale_return')) {
            $type = StockMovement::TYPE_SALE_RETURN;
        } elseif (str_contains($refLower, 'adjustment')) {
            $type = StockMovement::TYPE_ADJUSTMENT;
        } else {
            $type = StockMovement::TYPE_PURCHASE;
        }

        $effectiveSku = ($targetVariant && $targetVariant->variant_sku)
            ? $targetVariant->variant_sku
            : ($sku ?: $product->sku);

        self::logMovement(
            $target->id,
            $effectiveSku,
            $targetItemCode,
            $type,
            $qty,
            $refType ?: ($purchaseId ? 'App\Models\Purchase' : 'App\Models\SaleReturn'),
            $refId ?: ($purchaseId ?? 0)
        );

        return true;
    }

    /**
     * Combo Products Stock Out.
     */
    public static function comboStockOut(iterable $items, string $refType, int $refId, int $multiplier = 1): ?int
    {
        $usedId = null;
        foreach ($items as $item) {
            $pId = data_get($item, 'product_id');
            $prod = $pId ? Product::find($pId) : null;
            $stockOut = ($prod && $prod->stock_out > 0) ? (int)$prod->stock_out : 1;
            $itemOut = (float)(data_get($item, 'item_out') ?: $stockOut);
            $itemQty = (int)(data_get($item, 'quantity') ?: 1);
            $qty = (int)($itemQty * max(1, $multiplier) * $itemOut);
            $sku = data_get($item, 'combo_sku') ?: data_get($item, 'sku');
            $code = data_get($item, 'item_code');
            $res = self::stockOut($pId, $qty, $sku, $refType, $refId, data_get($item, 'attributes'), $code);
            if ($usedId === null) {
                $usedId = $res;
            }
        }
        return $usedId;
    }

    /**
     * Combo Products Stock In.
     */
    public static function comboStockIn(iterable $items, string $refType, int $refId, int $multiplier = 1, ?int $purchaseId = null): void
    {
        foreach ($items as $item) {
            $pId = data_get($item, 'product_id');
            $prod = $pId ? Product::find($pId) : null;
            $stockOut = ($prod && $prod->stock_out > 0) ? (int)$prod->stock_out : 1;
            $itemOut = (float)(data_get($item, 'item_out') ?: $stockOut);
            $qty = (int)(max(1, $multiplier) * $itemOut);
            $sku = data_get($item, 'combo_sku') ?: data_get($item, 'sku');
            $code = data_get($item, 'item_code');
            self::stockIn($pId, $qty, $sku, $refType, $refId, $purchaseId, data_get($item, 'attributes'), $code);
        }
    }

    /**
     * Get Available Stock calculated from PurchaseItem->quantity.
     */
    public static function getAvailableStock(?int $productId, ?string $sku = null, $attributes = null, ?string $itemCode = null): int
    {
        if (!$productId) return 0;
        $resolved = self::resolveTarget($productId, $itemCode, $attributes, $sku);
        if (!$resolved) return 0;
        return max(0, (int) self::targetLotsQuery($resolved)->sum('quantity'));
    }

    /**
     * Determine whether a purchase lot exists for a product, including its
     * parent product and sibling child products.
     */
    public static function hasPurchaseLot(?int $productId, ?string $sku = null, $attributes = null, ?string $itemCode = null): bool
    {
        if (!$productId) return false;

        $resolved = self::resolveTarget($productId, $itemCode, $attributes, $sku);
        return $resolved ? self::targetLotsQuery($resolved)->exists() : false;
    }

    /**
     * Get total stock for a product, including all of its variants.
     */
    public static function getTotalStock(?int $productId): int
    {
        if (!$productId || !($product = Product::find($productId))) {
            return 0;
        }

        $target = $product;
        while ($target->parent_id && $target->id != $target->parent_id) {
            $parent = Product::find($target->parent_id);
            if (!$parent) {
                break;
            }
            $target = $parent;
        }

        $productIds = array_merge(
            [$target->id],
            Product::where('parent_id', $target->id)->pluck('id')->all()
        );
        $lotSum = PurchaseItem::whereIn('product_id', $productIds)->sum('quantity');
        if ($lotSum != 0) {
            return max(0, (int) $lotSum);
        }

        $latestMovement = StockMovement::whereIn('product_id', $productIds)
            ->latest('id')
            ->first();

        return $latestMovement && $latestMovement->after_qty !== null
            ? (int) $latestMovement->after_qty
            : 0;
    }
}
