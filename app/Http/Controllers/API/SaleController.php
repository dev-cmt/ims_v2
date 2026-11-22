<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeItem;
use App\Models\ProductAttribute;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCombo;
use App\Models\SaleTransaction;
use App\Models\Sale;
use Illuminate\Support\Str;
use App\Models\AbandonedCart;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class SaleController extends Controller
{
    public function store(Request $request)
    {
        // DB::transaction(function () use ($request) {

            /* ================= STORE & ORDER ================= */
            $store = DB::table('stores')->find($request->store_id);
            $order = $request->order;
            $status = 0;

            /* ================= CUSTOMER ================= */
            $phone = normalize_phone($order['customer_phone'], false) ?? $order['customer_phone'] ?? 'ORDER-' . ($order['id'] ?? uniqid());
            $customer = Customer::updateOrCreate(
                ['phone' => $phone],
                [
                    'name'    => $order['customer_name'],
                    'address' => $order['customer_address'],
                ]
            );

            /* ================= SALE ================= */
            $sale = Sale::create([
                'p_id' => $order['id'],
                'store_id' => $request->store_id,
                'customer_id' => $customer->id,
                'invoice_no' => $order['invoice_id'],
                'customer_name' => $order['customer_name'] ?? null,
                'customer_phone' => $order['customer_phone'] ?? null,
                'customer_address' => $order['customer_address'] ?? null,
                'date' => $order['order_date'],
                'shipping_cost' => $order['shipping_cost'] ?? 0,
                'discount' => $order['discount'] ?? 0,
                'sub_total' => $order['sub_total'] ?? 0,
                'total' => $order['total'] ?? 0,
                'paid' => 0,
                'due' => $order['total'] ?? 0,
                'status' => $status,
                'customer_note' => $order['order_note'] ?? null,
                'note' => $order['user_note'] ?? null,
                'source' => $order['source'] ?? null,
            ]);

            /* ================= PRODUCTS ================= */
            $items = $order['get_products'];

            foreach ($items as $item) {

                $parentSku = strtolower($item['get_product']['sku']); // ms332
                $variantSku = strtolower($item['sku']);               // ms332-red-m

                /* ---------- PRODUCT (SAFE) ---------- */
                $prod = Product::firstOrCreate(
                    ['sku' => $parentSku],
                    [
                        'name' => $item['get_product']['name'],
                        'slug' => $item['get_product']['slug'],
                        'description' => $item['get_product']['description'],
                        'image' => $item['get_product']['product_image'] ?? null,
                        // 'choice_attributes' => $item['get_product']['choice_attributes'],
                        'has_variant' => $item['get_product']['has_variant'],
                        'product_cost' => $item['get_product']['sale_price'] * 0.75,
                        'regular_price' => $item['get_product']['price'],
                        'sale_price' => $item['get_product']['sale_price'],
                        'combo_products' => $item['get_product']['combo_products'] ?? null,
                        'status' => $item['get_product']['status'],
                    ]
                );

                /* ---------- VARIANT ---------- */
                $purchaseCost = $prod->product_cost;
                $variantAttrIds = [];
                $variant = null;
                $choiceAttributes = []; // initialize choice_attributes container

                if (!empty($item['attributes']) && is_array($item['attributes'])) {

                    // Load existing choice_attributes from product
                    if (!empty($prod->choice_attributes)) {
                        $existingChoice = json_decode($prod->choice_attributes, true);
                        if (is_array($existingChoice)) {
                            foreach ($existingChoice as $ch) {
                                if (isset($ch['attribute_id']) && isset($ch['values']) && is_array($ch['values'])) {
                                    foreach ($ch['values'] as $valId => $valName) {
                                        $choiceAttributes[$ch['attribute_id']][$valId] = $valName;
                                    }
                                }
                            }
                        }
                    }

                    foreach ($item['attributes'] as $attrName => $attrValue) {

                        $attribute = Attribute::firstOrCreate(['name' => $attrName]);

                        $attributeItem = AttributeItem::firstOrCreate([
                            'attribute_id' => $attribute->id,
                            'name' => $attrValue
                        ]);

                        $variantAttrIds[] = (string)$attributeItem->id; // ✅ string IDs

                        // Collect for choice_attributes
                        $choiceAttributes[$attribute->id][$attributeItem->id] = $attrValue;
                    }

                    $attributes = !empty($variantAttrIds) ? json_encode(array_values(collect($variantAttrIds)->sort()->all())) : null; // ["5","19"]
                    $variant = ProductAttribute::where('product_id', $prod->id)->whereRaw('BINARY attribute_item_ids = ?', [$attributes])->first();

                    if (!$variant) {
                        $variant = ProductAttribute::create([
                            'product_id' => $prod->id,
                            'attribute_item_ids' => $attributes,
                            'variant_sku' => $variantSku,
                            'variant_purchase_cost' => $item['price'] * 0.75,
                            'variant_price' => $item['price'],
                        ]);
                    }
                    $purchaseCost = $variant->variant_purchase_cost > 0 ? $variant->variant_purchase_cost : $purchaseCost;


                    // Transform choice_attributes to DB format
                    $formattedChoiceAttributes = [];
                    foreach ($choiceAttributes as $attrId => $values) {
                        $stringValues = [];
                        foreach ($values as $valId => $valName) {
                            $stringValues[(string)$valId] = $valName;
                        }
                        $formattedChoiceAttributes[] = [
                            'attribute_id' => (string)$attrId,
                            'values'       => $stringValues,
                        ];
                    }

                    // Update product table
                    $prod->update([
                        'choice_attributes' => json_encode($formattedChoiceAttributes, JSON_UNESCAPED_UNICODE)
                    ]);
                }

                /* ---------- SALE ITEM ---------- */
                DB::table('sale_items')->insert([
                    'sale_id' => $sale->id,
                    'product_id' => $prod->id,
                    'sku' => $variantSku,
                    'quantity' => $item['qty'],
                    'item_out' => $prod->stock_out ?? 1,
                    'unit_price' => $item['price'], // $prod->sale_price,
                    'attributes' => $variant ? $variant->attribute_item_ids : null,
                    'purchase_price' => $purchaseCost,
                ]);
            }

            /* ---------- UPDATE Sales IMS ---------- */
            // $subTotal = DB::table('sale_items')->where('sale_id', $sale->id)->sum(DB::raw('unit_price * quantity'));
            // $shipping = $order['shipping_cost'] ?? 0;
            // $discount = $order['discount'] ?? 0;
            // $total = $subTotal + $shipping - $discount;

            // $sale->update([
            //     'sub_total' => $subTotal,
            //     'total'     => $total,
            //     'due'       => $total,
            // ]);

            /* ================= ASSIGN EMPLOYEE ================= */
            // 1️⃣ First: এই store-এর employee
            $employee = User::where('role_id', 4)
                ->where('status', 1)
                ->where('store_id', $store->id)
                ->inRandomOrder()
                ->first();

            // 2️⃣ যদি store-এ কেউ না থাকে → unassigned employee নাও
            if (!$employee) {
                $employee = User::where('role_id', 4)
                    ->where('status', 1)
                    ->whereNull('store_id') // যাদের কোনো store assign নাই
                    ->inRandomOrder()
                    ->first();
            }

            // 3️⃣ Assign if found
            if ($employee) {
                $sale->update([
                    'assigned_to' => $employee->id
                ]);
            }

            /* ================= CLEAN ABANDONED CART ================= */
            if (!empty($order['customer_phone'])) {
                AbandonedCart::where('customer_phone', $order['customer_phone'])->delete();
            }

            /* ================= TRANSACTION LOG ================= */
            SaleTransaction::recordCreate($sale, null, 'Api Create', 'Sale Created via API');
        // });

        return response()->json(['message' => 'Saved successfully']);
    }


    public function update(Request $request)
    {
        //$customer = $request->customer;
        $store_id = $request->store_id;
        $order = $request->order;

        $store = DB::table('stores')->where('id', $store_id)->first();

        $orderInput = [
            'p_id' => $order['id'],
            'store_id' => $store_id,
            //'customer_id' => $order['customer_id'],
            'invoice_no' => $order['invoice_id'],
            'customer_name' => $order['customer_name'] ?? null,
            'customer_phone' => $order['customer_phone'] ?? null,
            'customer_address' => $order['customer_address'] ?? null,
            'date' => $order['order_date'],
            'shipping_cost' => $order['shipping_cost'],
            'discount' => $order['discount'],
            'sub_total' => $order['sub_total'],
            'total' => $order['total'],
            //'status' => $order['status'],
            //'note' => $order['order_note'],
        ];

        $sale = Sale::where([['p_id', $order->id], ['store_id', $store->id]])->first();

        if ($order['get_products'] > 0) {
            foreach ($order['get_products'] as $item) {
                if ($item['attributes']) {
                    $product = ProductAttribute::where('variant_sku', $item[])->first();
                } else {
                    $product = Product::where('sku', $item['sku'])->first();
                    if ($product) {
                        $sale_item = [
                            'sale_id' => $sale->id,
                            'product_id' => $product->id,
                            'sku' => $item['sku'],
                            'quantity' => $item['qty'],
                            'item_out' => $product->stock_out ?? 1,
                            'unit_price' => $item['price'], // $prod->sale_price,
                            //'attributes' => $item['attributes'],
                            'purchase_price' => $product->product_cost,
                        ];
                        DB::table('sale_items')->insert($sale_item);

                    } else {
                        $sale->update([
                            'error_msg' => 'Product Not Found!'
                        ]);
                    }
                }
            }
        }

        return response()->json("success");
    }

    public function status(Request $request)
    {
        // return $request->all();
        // $store_id = $request->store_id;
        // $order_id = $request->id;
        // $store = DB::table('stores')->where('id', $store_id)->first();
        // $status = '';

        // if ($request->status == 0) {
        //     $status = 'hold';
        // } elseif ($request->status == 1) {
        //     $status = 'delivered';
        // } elseif ($request->status == 2) {
        //     $status = 'processing';
        // } elseif ($request->status == 3) {
        //     $status = 'pending payment';
        // } elseif ($request->status == 4) {
        //     $status = 'canceled';
        // } elseif ($request->status == 5) {
        //     $status = 'returned';
        // } elseif ($request->status == 6) {
        //     $status = 'pathao';
        // } elseif ($request->status == 7) {
        //     $status = 'steadfast';
        // }

        // DB::table('sales')->where([['store_id', $store_id], ['p_id', $order_id]])->update([
        //     'status' => $status
        // ]);
        return response()->json("success");
    }

    public function delete(Request $request)
    {
        // $store_id = $request->store_id;
        // $order_id = $request->id;

        // $sale = Sale::with('sale_items')->where([['store_id', $store_id], ['p_id', $order_id]])->first();

        // if ($sale) {
        //     foreach ($sale->sale_items as $item) {
        //         $item->delete();
        //     }
        //     $sale->delete();
        //     return response()->json("success");
        // }

        return response()->json(["error" => "Sale not found"], 404);
    }

    public function incompleteOrder(Request $request)
    {
        DB::transaction(function () use ($request) {

            $order = $request->input('incomplete', []);
            $products = $request->input('products', []);

            /* ================= CUSTOMER ================= */
            $phone = normalize_phone($order['customer_phone'], false) ?? $order['customer_phone'] ?? 'ORDER-' . ($order['id'] ?? uniqid());
            $customer = Customer::updateOrCreate(
                ['phone' => $phone],
                [
                    'name'    => $order['customer_name'],
                    'address' => $order['customer_address'],
                ]
            );

            $abandonedItems = json_decode($order['abandoned_item'] ?? "[]", true) ?? [];
            $store = DB::table('stores')->where('id', $order['store_id'])->first();

            foreach ($products as $item) {

                $sku = strtolower($item['sku'] ?? '');
                $existingProduct = !empty($sku) ? Product::whereRaw('LOWER(sku) = ?', [$sku])->first() : null;

                // If SKU is missing or product doesn't exist → create new product
                if (!$sku || !$existingProduct) {
                    $prod = Product::create([
                        'name' => $item['name'] ?? 'Unnamed Product',
                        'slug' => $item['slug'] ?? Str::slug($item['name'] ?? 'product'),
                        'sku' => $sku ?: 'SKU-' . Str::random(6), // generate random SKU if missing
                        'description' => $item['description'] ?? null,
                        'image' => $store->base_url . '/public/' . ($item['image'] ?? Arr::get($item, 'get_image.file_url') ?? Arr::get($item, 'get_thumb.file_url')),
                        // 'choice_attributes' => $item['choice_attributes'] ?? null,
                        'has_variant' => $item['has_variant'] ?? 0,
                        'product_cost' => isset($item['sale_price']) ? $item['sale_price'] * 0.75 : 0,
                        'regular_price' => $item['price'] ?? 0,
                        'sale_price' => $item['sale_price'] ?? 0,
                        'combo_products' => $item['combo_products'] ?? null,
                        'status' => $item['status'] ?? 1,
                    ]);

                    $productId = $prod->id;
                } else {
                    $prod = $existingProduct;
                    $productId = $existingProduct->id;
                }

                // Update abandoned item
                if (isset($item['id']) && isset($abandonedItems[$item['id']])) {
                    $abandonedItems[$item['id']]['product_id'] = $productId;
                }

                // Create Variant products
                if (!empty($item['has_variant'])) {
                    $choiceAttributes = []; // initialize choice_attributes container
                    if (!empty($prod->choice_attributes)) {
                        $existingChoice = json_decode($prod->choice_attributes, true);
                        if (is_array($existingChoice)) {
                            foreach ($existingChoice as $ch) {
                                if (isset($ch['attribute_id']) && isset($ch['values']) && is_array($ch['values'])) {
                                    foreach ($ch['values'] as $valId => $valName) {
                                        $choiceAttributes[$ch['attribute_id']][$valId] = $valName;
                                    }
                                }
                            }
                        }
                    }

                    foreach ($abandonedItems as $itemDataKey => $itemData) {
                        if ((string)$itemDataKey !== (string)$item['id']) {
                            continue;
                        }

                        $variantAttrIds = [];
                        $variantAttrSlugs = [];

                        if (!empty($itemData['attributes']) && is_array($itemData['attributes'])) {
                            foreach ($itemData['attributes'] as $attrName => $attrValue) {

                                $attribute = Attribute::firstOrCreate(['name' => $attrName]);

                                $attributeItem = AttributeItem::firstOrCreate([
                                    'attribute_id' => $attribute->id,
                                    'name' => $attrValue,
                                ]);

                                $variantAttrIds[] = (string)$attributeItem->id;       // ["12","14"]
                                $variantAttrSlugs[] = Str::slug($attrValue);          // black, m

                                // Collect for choice_attributes
                                $choiceAttributes[$attribute->id][$attributeItem->id] = $attrValue;
                            }
                        }

                        $attributes = !empty($variantAttrIds) ? json_encode(array_values(collect($variantAttrIds)->sort()->all())) : null;
                        $variant = ProductAttribute::where('product_id', $prod->id)->whereRaw('BINARY attribute_item_ids = ?', [$attributes])->first();

                        if (!$variant) {
                            $variant = ProductAttribute::create([
                                'product_id' => $prod->id,
                                'attribute_item_ids' => $attributes,
                                'variant_sku' => strtolower($itemData['sku']),
                                // 'variant_sku' => strtolower($prod->sku) . (!empty($variantAttrSlugs) ? '-' . implode('-', $variantAttrSlugs) : ''),
                                'variant_purchase_cost' => ($itemData['price'] ?? 0) * 0.75,
                                'variant_price' => $itemData['price'] ?? null,
                            ]);
                        }

                        $purchaseCost = $variant->variant_purchase_cost > 0 ? $variant->variant_purchase_cost : ($itemData['price'] ?? 0) * 0.75;
                    }

                    // Transform choice_attributes to DB format
                    $formattedChoiceAttributes = [];
                    foreach ($choiceAttributes as $attrId => $values) {
                        // Cast keys to string so json_encode produces objects ({}) not arrays ([])
                        $stringValues = [];
                        foreach ($values as $valId => $valName) {
                            $stringValues[(string)$valId] = $valName;
                        }
                        $formattedChoiceAttributes[] = [
                            'attribute_id' => (string)$attrId,
                            'values' => $stringValues,
                        ];
                    }

                    // Update product table
                    $prod->update([
                        'choice_attributes' => json_encode($formattedChoiceAttributes, JSON_UNESCAPED_UNICODE)
                    ]);
                }

                // Create combo products safely
                if (!empty($item['get_combo_products']) && is_array($item['get_combo_products'])) {
                    foreach ($item['get_combo_products'] as $combo) {
                        if (isset($combo['product']['sku'])) {
                            $comboProduct = Product::firstOrCreate(
                                ['sku' => $combo['product']['sku']],
                                [
                                    'name' => $combo['product']['name'] ?? 'Unnamed Combo Product',
                                    'slug' => $combo['product']['sku'],
                                    'product_cost' => $combo['product']['price'] * 0.75,
                                    'regular_price' => $combo['product']['price'] ?? 0,
                                    'sale_price' => $combo['product']['sale_price'] ?? 0,
                                    'status' => 1,
                                ]
                            );

                            // Create the relation safely using actual product IDs
                            ProductCombo::updateOrCreate(
                                [
                                    'combo_product_id' => $prod->id,    // main product
                                    'product_id' => $comboProduct->id, // combo product
                                ],
                                [
                                    'sale_price' => $combo['sale_price'] ?? 0,
                                    'discount_price' => $combo['discount_price'] ?? 0,
                                ]
                            );
                        }
                    }
                }

            }

            // Save abandoned cart
            AbandonedCart::updateOrCreate(
                ['parent_id' => $order['abandoned_cart_id'] ?? null],
                [
                    'store_id' => $order['store_id'] ?? null,
                    'customer_name' => $order['customer_name'] ?? null,
                    'customer_phone' => $order['customer_phone'] ?? null,
                    'customer_address' => $order['customer_address'] ?? null,
                    'shipping_cost' => $order['shipping_cost'] ?? 0,
                    'subtotal' => $order['subtotal'] ?? 0,
                    'total' => $order['total'] ?? 0,
                    'abandoned_item' => json_encode($abandonedItems),
                ]
            );
        });

        return response()->json(['message' => 'Incomplete order saved successfully.']);
    }

    public function orderStatusUpdateAIAgent(Request $request)
    {
        $apiKey = $request->query('X-API-KEY');

        if ($apiKey !== config('services.ai_call.secret')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // ✅ Validate request
        $validated = $request->validate([
            'order_id' => 'required|string',
            'order_status' => 'required|in:AI Confirm,AI Cancel'
        ]);

        // 🔎 Find order
        $order = Sale::where('invoice_no', $validated['order_id'])->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        }

        if ($validated['order_status'] == 'AI Confirm'){
            $status = 1;
        }elseif ($validated['order_status'] == 'AI Cancel'){
            $status = 3;
        }

        // 🔄 Update status
        $order->status = $status;
        $order->is_ai_agent = 1;
        $order->save();
        Log::info('AI Order Update', $validated);

        return response()->json([
            'success' => true,
            'message' => 'Order status updated',
            'order_id' => $validated['order_id'],
            'order_status' => $validated['order_status']
        ]);
    }

    public function paymentDetailsUpdate(Request $request)
    {
        $sale = Sale::where('invoice_no', $request->order_no)->first();
        if (!$sale) {
            return response()->json([
                'status'    => false,
                'message'   => 'Invoice not found'
            ], 404);
        }

        $sale->update([
            'paid'           => $request->paid,
            'due'            => $request->due,
            'payment_method' => $request->payment_method,
            'is_paid'        => $request->is_paid
        ]);

        return response()->json([
            'status'    => true,
            'message'   => 'Payment updated successfully',
            'data'      => $request->all()
        ]);
    }
}
