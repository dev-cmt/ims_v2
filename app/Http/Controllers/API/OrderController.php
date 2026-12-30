<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ReviewRating;
use App\Models\ProductAttribute;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Incomplete Order (Abandoned Cart)
     */
    public function incompleteOrder(Request $request)
    {
        $storeId   = $request->store_id;
        $sessionId = $request->session_id;
        $phone     = $request->customer_phone;
        $items     = $request->items ?? $request->products ?? [];

        // Normalize items array
        $cartItems = [];
        foreach ($items as $item) {
            $attr = (array) ($item['attributes'] ?? []);
            $productId = $item['product_id'] ?? $item['id'] ?? null;
            $packageId = $item['package_id'] ?? $item['product_package_id'] ?? ($attr['package_id'] ?? null);

            if (is_string($productId) && preg_match('/^(\d+)-package-(\d+)$/', $productId, $matches)) {
                $productId = $matches[1];
                $packageId = $packageId ?? $matches[2];
            } elseif (is_string($productId) && preg_match('/^(\d+)-combo-/', $productId, $matches)) {
                $productId = $matches[1];
            }

            $cartItem = [
                'product_id' => $productId,
                'package_id' => $packageId,
                'name'       => $item['name'] ?? null,
                'sku'        => $item['sku'] ?? ($attr['sku'] ?? null),
                'price'      => $item['price'] ?? 0,
                'qty'        => $item['quantity'] ?? $item['qty'] ?? 1,
                'attributes' => $attr,
            ];
            $incomingCombos = $item['combo_variants'] ?? $item['combo_items'] ?? ($attr['combo_variants'] ?? $attr['combo_items'] ?? null);
            if (!empty($incomingCombos) && is_array($incomingCombos)) {
                $cartItem['is_combo'] = true;
                $cartItem['combo_items'] = $incomingCombos;
            }
            $cartItems[] = $cartItem;
        }

        // Find existing cart by session_id or phone
        $cart = null;
        if ($sessionId) {
            $cart = AbandonedCart::where('store_id', $storeId)->where('session_id', $sessionId)->first();
        }
        if (!$cart && $phone) {
            $cart = AbandonedCart::where('store_id', $storeId)->where('customer_phone', $phone)->latest()->first();
        }

        $data = [
            'store_id'         => $storeId,
            'session_id'       => $sessionId,
            'customer_name'    => $request->customer_name,
            'customer_phone'   => $phone,
            'customer_address' => $request->customer_address,
            'abandoned_item'   => json_encode($cartItems),
            'shipping_cost'    => $request->shipping_cost ?? 0,
            'subtotal'         => $request->subtotal ?? $request->sub_total ?? 0,
            'total'            => $request->total ?? 0,
            'note'             => $request->note ?? $request->order_note,
        ];

        if ($cart) {
            $cart->update($data);
        } else {
            $cart = AbandonedCart::create($data);
        }

        return response()->json(['success' => true, 'data' => $cart]);
    }

    /**
     * Complete Order Placement
     */
    public function orderStore(Request $request)
    {
        Log::info('Order Placement Request: ', $request->all());
        // Validate the request
        $request->validate([
            'store_id' => 'required|integer',
            'session_id' => 'nullable|string',
            'customer_phone' => 'required|string',
            'customer_name' => 'required|string',
            'customer_address' => 'required|string',
            'products' => 'required|array',
        ]);

        $storeId   = $request->store_id;
        $sessionId = $request->session_id;
        $phone     = $request->customer_phone;
        $products  = $request->products ?? $request->items ?? [];

        // 1. Create or update Customer
        $customer = Customer::updateOrCreate(
            ['phone' => $phone],
            ['name' => $request->customer_name, 'address' => $request->customer_address]
        );

        // 2. Create Sale
        $sale = Sale::create([
            'store_id'         => $storeId,
            'customer_id'      => $customer->id,
            'invoice_no'       => $request->invoice_id ?? $request->invoice_no ?? ('INV' . now()->format('dmy') . strtoupper(Str::random(4))),
            'customer_name'    => $request->customer_name,
            'customer_phone'   => $phone,
            'customer_address' => $request->customer_address,
            'date'             => now(),
            'shipping_cost'    => $request->shipping_cost ?? 0,
            'discount'         => $request->discount ?? 0,
            'sub_total'        => $request->sub_total ?? $request->subtotal ?? 0,
            'total'            => $request->total ?? 0,
            'paid'             => 0,
            'due'              => $request->total ?? 0,
            'status'           => 0,
            'customer_note'    => $request->order_note ?? $request->customer_note,
            'source'           => 'direct',
        ]);

        // 3. Insert Sale Items
        foreach ($products as $item) {
            $attr      = (array) ($item['attributes'] ?? []);
            $productId = $item['product_id'] ?? $item['id'] ?? null;
            $packageId = $item['package_id'] ?? $item['product_package_id'] ?? ($attr['package_id'] ?? null);
            if (is_string($productId) && preg_match('/^(\d+)-package-(\d+)$/', $productId, $matches)) {
                $productId = $matches[1];
                $packageId = $packageId ?? $matches[2];
            } elseif (is_string($productId) && preg_match('/^(\d+)-combo-/', $productId, $matches)) {
                $productId = $matches[1];
            }
            $sku       = $item['sku'] ?? ($attr['sku'] ?? null);
            $variant   = null;
            $package   = null;

            if ($packageId) {
                $package = ProductPackage::when($productId, fn ($q) => $q->where('product_id', $productId))
                    ->find($packageId);
                if ($package && !$productId) {
                    $productId = $package->product_id;
                }
            }

            // Extract numeric attribute IDs or fallback to ProductAttribute by SKU
            $raw = $attr['variant_value'] ?? (is_array($attr) ? $attr : null);
            $attributeIds = (!$package && $raw)
                ? array_values(array_filter(is_array($raw) ? $raw : explode(',', (string) $raw), 'is_numeric')) : [];

            if (!$package && $attributeIds && $productId) {
                sort($attributeIds);
                $attributes = json_encode(array_map('strval', $attributeIds), JSON_UNESCAPED_SLASHES);
                $variant = ProductAttribute::where('product_id', $productId)
                    ->whereRaw('BINARY attribute_item_ids = ?', [$attributes])
                    ->first();
            }

            if (!$package && !$variant && $sku) {
                $variant = ProductAttribute::where(function ($q) use ($sku) {
                        $q->where('variant_sku', $sku)->orWhere('variant_code', $sku);
                    })
                    ->when($productId, function ($q) use ($productId) {
                        return $q->where('product_id', $productId);
                    })
                    ->first() ?: ProductAttribute::where('variant_sku', $sku)->orWhere('variant_code', $sku)->first();

                if ($variant) {
                    $productId = $productId ?: $variant->product_id;
                    $attributeIds = array_values(array_filter(
                        is_array($variant->attribute_item_ids)
                            ? $variant->attribute_item_ids
                            : (json_decode($variant->attribute_item_ids ?? '[]', true) ?? []),
                        'is_numeric'
                    ));
                }
            }

            $product = $productId ? Product::find($productId) : null;
            $isComboProduct = $product && $product->isCombo();
            if ($isComboProduct) {
                $variant = null;
                $attributeIds = [];
            }

            $itemCode = $variant ? ($variant->variant_code ?: $variant->variant_sku)
                    : ($product ? ($product->product_code ?: $sku) : ($item['item_code'] ?? $sku));
            if (!$sku && $product) {
                $sku = $product->sku;
            }

            $itemOut = $package
                ? max(1, (int) ($package->pkg_stock_out ?? 1))
                : (($product && $product->stock_out > 0) ? (int) $product->stock_out : 1);

            $unitPrice = isset($item['price']) && (float) $item['price'] > 0
                ? (float) $item['price']
                : ($package
                    ? (($package->pkg_sale_price > 0) ? (float) $package->pkg_sale_price : (float) ($package->pkg_regular_price ?? 0))
                    : 0);

            $purchasePrice = ($product && $product->product_cost > 0)
                ? (float) $product->product_cost
                : ($unitPrice * 0.75);

            $saleItem = SaleItem::create([
                'sale_id'        => $sale->id,
                'product_id'     => $productId,
                'package_id'     => $package ? $package->id : null,
                'sku'            => $sku,
                'item_code'      => $itemCode,
                'quantity'       => $item['qty'] ?? $item['quantity'] ?? 1,
                'item_out'       => $itemOut,
                'unit_price'     => $unitPrice,
                'purchase_price' => $purchasePrice,
                'attributes'     => !empty($attributeIds) ? json_encode(array_values(array_map('strval', $attributeIds))) : null,
            ]);

            // Sync combo child product variant selections if supplied by API client
            $incomingCombos = $item['combo_variants'] ?? $item['combo_items'] ?? $item['combo_products'] ?? ($attr['combo_variants'] ?? $attr['combo_items'] ?? null);
            if ($product && $product->isCombo() && is_array($incomingCombos) && !empty($incomingCombos)) {
                $comboVariantMap = [];
                foreach ($incomingCombos as $cKey => $cVal) {
                    if (!is_array($cVal)) continue;
                    $cProdId = (int) ($cVal['product_id'] ?? $cKey);
                    if (!$cProdId) continue;

                    $cVariantId = !empty($cVal['variant_id']) ? (int) $cVal['variant_id'] : null;
                    $cSku = $cVal['variant_sku'] ?? $cVal['combo_sku'] ?? $cVal['sku'] ?? null;
                    $cCode = $cVal['variant_code'] ?? $cVal['item_code'] ?? null;
                    $cAttrs = $cVal['attribute_item_ids'] ?? ($cVal['attributes'] ?? ($cVal['variant_value'] ?? null));

                    if (is_array($cAttrs)) {
                        $cAttrs = array_values(array_filter(array_map('strval', $cAttrs), 'is_numeric'));
                        sort($cAttrs);
                    }

                    if ((!$cAttrs || !$cCode) && ($cVariantId || $cSku)) {
                        $cVariantQuery = ProductAttribute::where('product_id', $cProdId);
                        if ($cVariantId) {
                            $cVariant = $cVariantQuery->find($cVariantId);
                        } else {
                            $cVariant = $cVariantQuery->where(function ($q) use ($cSku) {
                                $q->where('variant_sku', $cSku)->orWhere('variant_code', $cSku);
                            })->first();
                        }
                        if ($cVariant) {
                            $cAttrs = $cAttrs ?: $cVariant->attribute_item_ids;
                            $cSku = $cSku ?: $cVariant->variant_sku;
                            $cCode = $cCode ?: $cVariant->variant_code;
                        }
                    }

                    $comboVariantMap[$cProdId] = [
                        'attributes'   => $cAttrs,
                        'variant_sku'  => $cSku,
                        'variant_code' => $cCode,
                    ];
                }
                if (!empty($comboVariantMap)) {
                    $saleItem->syncComboProducts($comboVariantMap);
                }
            }
        }

        // 4. Assign Employee (if available)
        $employee = User::where('role_id', 4)->where('status', 1)
            ->where(fn($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->inRandomOrder()
            ->first();

        if ($employee) {
            $sale->update(['assigned_to' => $employee->id]);
        }

        // 5. Delete Incomplete Order (Abandoned Cart)
        if ($sessionId) {
            AbandonedCart::where('store_id', $storeId)->where('session_id', $sessionId)->delete();
        }
        if ($phone) {
            AbandonedCart::where('store_id', $storeId)->where('customer_phone', $phone)->delete();
        }

        return response()->json(['success' => true, 'message' => 'Order placed successfully', 'data' => $sale]);
    }


    public function reviewStore(Request $request)
    {
        $request->validate([
            'store_id'   => 'required|integer',
            'product_id' => 'required|integer',
            'name'       => 'required|string|max:191',
            'email'      => 'nullable|email|max:191',
            'rating'     => 'required|integer|min:1|max:5',
            'summary'    => 'nullable|string',
            'images'     => 'nullable|array',
        ]);

        $storedPaths = [];

        // Handle Base64 images passed via payload
        if (!empty($request->images) && is_array($request->images)) {
            foreach ($request->images as $img) {
                if (isset($img['data'])) {
                    $fileData = base64_decode($img['data']);
                    $extension = pathinfo($img['name'] ?? 'jpg', PATHINFO_EXTENSION) ?: 'jpg';
                    $fileName = time() . '_' . uniqid() . '.' . $extension;

                    $destinationPath = public_path('uploads/reviews');
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }

                    file_put_contents($destinationPath . '/' . $fileName, $fileData);
                    $storedPaths[] = 'uploads/reviews/' . $fileName;
                }
            }
        }

        ReviewRating::create([
            'store_id'   => $request->store_id,
            'product_id' => $request->product_id,
            'name'       => $request->name,
            'email'      => $request->email,
            'rating'     => $request->rating,
            'summary'    => $request->summary,
            'image'      => !empty($storedPaths) ? json_encode($storedPaths) : null,
            'status'     => 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review submitted successfully and is pending approval.',
        ]);
    }


}
