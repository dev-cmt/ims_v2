<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProductAttribute;
use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeItem;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\User;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Customer;
use App\Models\AbandonedCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;

class IncompleteOrdersController extends Controller
{
    //index method
    public function index()
    {
        $data = AbandonedCart::latest()->paginate(10);
        return view('backEnd.incomplete-orders.index', compact('data'));
    }

    public function createOrder(Request $request, $id)
    {
        DB::transaction(function () use ($id) {

            // 1️⃣ Find abandoned cart
            $abandoned = AbandonedCart::findOrFail($id);

            // dd($abandoned);
            // 2️⃣ Get related store info
            $store = DB::table('stores')->find($abandoned->store_id);

            // 3️⃣ Create/Get customer
            $customer = Customer::updateOrCreate(
                ['phone' => $abandoned->customer_phone],
                [
                    'name'    => $abandoned->customer_name,
                    'address' => $abandoned->customer_address,
                ]
            );

            // 4️⃣ Generate invoice number
            do {
                $day    = now()->format('d');
                $month  = now()->format('m');
                $random = strtoupper(Str::random(5)); // e.g., XDJE4

                $invoice_id = $store->invoice_prefix . $day . $month . $random;

            } while (Sale::where('invoice_no', $invoice_id)->exists());

            // 5️⃣ Create Sale
            $sale = Sale::create([
                'p_id'          => $abandoned->id,
                'store_id'      => $abandoned->store_id,
                'customer_id'   => $customer->id,
                'invoice_no'    => $invoice_id,
                'customer_name' => $abandoned->customer_name,
                'customer_phone' => $abandoned->customer_phone,
                'customer_address'=> $abandoned->customer_address,
                'date'          => now(),
                'shipping_cost' => $abandoned->shipping_cost,
                'discount'      => $abandoned->discount,
                'sub_total'     => $abandoned->subtotal,
                'total'         => $abandoned->total,
                'paid'          => 0,
                'due'           => $abandoned->total ?? 0,
                'status'        => 0,
                'customer_note' => null,
                'note'          => null,
                'source'        => 'incomplete',
            ]);

            // 6️⃣ Insert Sale Items
            $items = json_decode($abandoned->abandoned_item, true) ?? [];
            foreach ($items as $item) {
                $packageId = $item['package_id'] ?? $item['product_package_id'] ?? ($item['attributes']['package_id'] ?? null);
                $package = ($packageId && !empty($item['product_id']))
                    ? ProductPackage::where('product_id', $item['product_id'])->find($packageId)
                    : null;

                $variantAttrIds = [];
                if (!$package && !empty($item['attributes']) && is_array($item['attributes'])) {
                    foreach ($item['attributes'] as $attrName => $attrValue) {
                        if ($attrName === 'variant_value') {
                            $variantAttrIds = array_merge(
                                $variantAttrIds,
                                array_map('strval', array_filter(array_map('trim', explode(',', (string) $attrValue))))
                            );
                            continue;
                        }

                        if (is_array($attrValue) || is_object($attrValue) || in_array(strtolower($attrName), ['sku', 'variant', 'slug', 'image', 'package_id', 'package_name', 'combo_items', 'combo_variants', 'combo_products'], true)) {
                            continue;
                        }

                        // Create or get attribute
                        $attribute = Attribute::firstOrCreate(['name' => $attrName]);

                        // Create or get attribute item
                        $attributeItem = AttributeItem::firstOrCreate([
                            'attribute_id' => $attribute->id,
                            'name'         => $attrValue,
                        ]);

                        $variantAttrIds[] = (string) $attributeItem->id;
                    }
                }

                $product = DB::table('products')->find($item['product_id']);
                $variant = null;
                $sku = $item['sku'] ?? ($product->sku ?? null);

                if (!$package && !empty($variantAttrIds)) {
                    sort($variantAttrIds);
                    $variantAttributes = json_encode(array_map('strval', $variantAttrIds), JSON_UNESCAPED_SLASHES);
                    $variant = ProductAttribute::where('product_id', $item['product_id'])
                        ->whereRaw('BINARY attribute_item_ids = ?', [$variantAttributes])
                        ->first();
                }

                if (!$package && !$variant && $sku) {
                    $variant = ProductAttribute::where('product_id', $item['product_id'])
                        ->where(function ($q) use ($sku) {
                            $q->where('variant_sku', $sku)->orWhere('variant_code', $sku);
                        })->first();
                }

                $itemCode = $variant
                    ? ($variant->variant_code ?: $variant->variant_sku)
                    : ($item['item_code'] ?? $product->product_code ?? null);

                $itemCode = !empty(trim((string) $itemCode)) ? trim((string) $itemCode) : null;

                $itemOut = $package
                    ? max(1, (int) ($package->pkg_stock_out ?? 1))
                    : ($product->stock_out ?? 1);

                $unitPrice = isset($item['price']) && (float) $item['price'] > 0
                    ? (float) $item['price']
                    : ($package
                        ? (($package->pkg_sale_price > 0) ? (float) $package->pkg_sale_price : (float) ($package->pkg_regular_price ?? 0))
                        : 0);

                $saleItem = SaleItem::create([
                    'sale_id'        => $sale->id,
                    'product_id'     => $item['product_id'],
                    'package_id'     => $package ? $package->id : null,
                    'sku'            => $sku,
                    'item_code'      => $itemCode,
                    'quantity'       => $item['qty'] ?? 1,
                    'item_out'       => $itemOut,
                    'purchase_price' => $unitPrice * 0.75,  // $product->product_cost
                    'unit_price'     => $unitPrice,         // $product->sale_price,
                    'attributes'     => !empty($variantAttrIds) ? json_encode($variantAttrIds) : null,
                ]);

                // Sync combo child variant selections from abandoned cart if present
                $incomingCombos = $item['combo_items']
                    ?? $item['combo_variants']
                    ?? ($item['attributes']['combo_items'] ?? ($item['attributes']['combo_variants'] ?? null));
                if (is_array($incomingCombos) && !empty($incomingCombos)) {
                    $comboVariantMap = [];
                    foreach ($incomingCombos as $ci) {
                        if (!is_array($ci) || empty($ci['product_id'])) continue;
                        $comboVariantMap[(int) $ci['product_id']] = [
                            'attributes'   => $ci['attribute_item_ids'] ?? ($ci['attributes'] ?? null),
                            'variant_sku'  => $ci['variant_sku'] ?? ($ci['combo_sku'] ?? null),
                            'variant_code' => $ci['variant_code'] ?? ($ci['item_code'] ?? null),
                        ];
                    }
                    if (!empty($comboVariantMap)) {
                        $saleItem->syncComboProducts($comboVariantMap);
                    }
                }
            }

            /* ---------- UPDATE Sales IMS ---------- */
            // $subTotal = DB::table('sale_items')->where('sale_id', $sale->id)->sum(DB::raw('unit_price * quantity'));
            // $shipping = $abandoned->shipping_cost ?? 0;
            // $discount = $abandoned->discount ?? 0;
            // $total = $subTotal + $shipping - $discount;

            // $sale->update([
            //     'sub_total' => $subTotal,
            //     'total'     => $total,
            //     'due'       => $total,
            // ]);

            // 8️⃣ Remove the abandoned cart entry
            $abandoned->delete();

            // ----------------- ASSIGN EMPLOYEE -----------------
            if (Auth::user()->role_id == 4) {
                $sale->update(['assigned_to' => Auth::user()->id]);
            }else{
                $employees = User::where('role_id', 4)->where('status', 1)->get();

                $storeEmployees = $employees->where('store_id', $sale->get_store->id);
                if ($storeEmployees->count() > 0) {
                    $employee = $storeEmployees->random();
                }else{
                    $employee = $employees->count() > 0 ? $employees->random() : null;
                }
                if ($employee) {
                    $sale->update(['assigned_to' => $employee->id]);
                }
            }
        });

        return redirect()->back()->with('success', 'Order Created Successfully From Incomplete Order');
    }

    // delete abandoned cart
    public function delete($id)
    {
        $data = AbandonedCart::findOrFail($id);
        $data->delete();
        return redirect()->back()->with('success', 'Incompleted Order Deleted Successfully');
    }

    public function noteUpdate(Request $request)
    {
        AbandonedCart::find($request->id)->update([
            'note' => $request->note
        ]);
        return back()->with('success', 'Note Updated Successfully');
    }

    public function editModal($id)
    {
        $order = AbandonedCart::findOrFail($id);
        $abandonedItems = json_decode($order->abandoned_item, true) ?? [];

        $items = [];
        foreach ($abandonedItems as $key => $item) {
            $productId = $item['product_id'] ?? null;
            $packageId = $item['package_id'] ?? $item['product_package_id'] ?? ($item['attributes']['package_id'] ?? null);

            if (is_string($productId) && preg_match('/^(\d+)-package-(\d+)$/', $productId, $matches)) {
                $productId = $matches[1];
                $packageId = $packageId ?? $matches[2];
            }

            $product = Product::with('get_package')->find($productId);
            if (!$product) continue;

            $assignedIds = [];
            if (!empty($item['attributes']) && is_array($item['attributes'])) {
                foreach ($item['attributes'] as $attrName => $attrValue) {
                    if ($attrName === 'variant_value') {
                        $assignedIds = array_merge(
                            $assignedIds,
                            array_map('strval', array_filter(array_map('trim', explode(',', (string) $attrValue))))
                        );
                        continue;
                    }

                    if (is_array($attrValue) || is_object($attrValue) || in_array(strtolower($attrName), ['sku', 'variant', 'slug', 'image', 'package_id', 'package_name', 'combo_items', 'combo_variants', 'combo_products'], true)) {
                        continue;
                    }

                    $attrItem = DB::table('attribute_items')
                        ->join('attributes', 'attributes.id', '=', 'attribute_items.attribute_id')
                        ->where('attributes.name', $attrName)
                        ->where('attribute_items.name', $attrValue)
                        ->select('attribute_items.id')
                        ->first();
                    if ($attrItem) {
                        $assignedIds[] = (string) $attrItem->id;
                    }
                }
            }

            $items[] = [
                'row_id'       => uniqid('row_'),
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'has_variant'  => $product->has_variant,
                'has_package'  => (bool) $product->has_package,
                'package_id'   => $packageId,
                'qty'          => $item['qty'] ?? 1,
                'price'        => $item['price'] ?? ($product->sale_price > 0 ? $product->sale_price : $product->regular_price),
                'sku'          => $item['sku'] ?? $product->sku,
                'product'      => $product,
                'assignedIds'  => $assignedIds,
            ];
        }

        $allProducts = Product::where('status', 1)->select('id', 'name', 'sku')->get();

        $html = view('backEnd.incomplete-orders.edit_modal_content', compact('order', 'items', 'allProducts'))->render();

        return response()->json([
            'status' => 'success',
            'html'   => $html
        ]);
    }

    public function getProductRow(Request $request)
    {
        $product = Product::with('get_package')->find($request->product_id);
        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $packageId = null;
        if ($product->has_package && $product->get_package && $product->get_package->isNotEmpty()) {
            $firstPkg = $product->get_package->first();
            $packageId = $firstPkg->id;
            $price = ($firstPkg->pkg_sale_price > 0) ? (float) $firstPkg->pkg_sale_price : (float) ($firstPkg->pkg_regular_price ?? 0);
        } else {
            $price = $product->sale_price > 0 ? $product->sale_price : $product->regular_price;
        }
        $uniqRow = uniqid('row_');

        $item = [
            'row_id'       => $uniqRow,
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'has_variant'  => $product->has_variant,
            'has_package'  => (bool) $product->has_package,
            'package_id'   => $packageId,
            'qty'          => 1,
            'price'        => $price,
            'sku'          => $product->sku,
            'product'      => $product,
            'assignedIds'  => [],
        ];

        $html = view('backEnd.incomplete-orders.product_row', compact('item'))->render();

        return response()->json([
            'status' => 'success',
            'html'   => $html
        ]);
    }

    public function getVariantDetails(Request $request)
    {
        $attrIds = array_values($request->attribute_ids ?? []);
        sort($attrIds);
        $attributes = json_encode(array_map('strval', $attrIds), JSON_UNESCAPED_SLASHES);

        $variant = ProductAttribute::where('product_id', $request->product_id)
            ->whereRaw('BINARY attribute_item_ids = ?', [$attributes])
            ->first();

        if ($variant) {
            return response()->json([
                'status' => 'success',
                'price'  => $variant->variant_price ?? null,
                'sku'    => $variant->variant_sku ?? null
            ]);
        }

        return response()->json([
            'status' => 'not_found'
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'id'            => 'required|exists:abandoned_carts,id',
            'customer_name' => 'required|string',
            'customer_phone'=> 'required|string',
        ]);

        $order = AbandonedCart::findOrFail($request->id);

        $abandonedItems = [];
        $subtotal = 0;

        if ($request->has('product_id') && is_array($request->product_id)) {
            foreach ($request->product_id as $index => $productId) {
                $rowId = $request->row_ids[$index] ?? $index;
                $qty = (int) ($request->qty[$index] ?? 1);
                $price = (float) ($request->price[$index] ?? 0);
                $product = Product::find($productId);

                if (!$product) continue;

                $itemSubtotal = $qty * $price;
                $subtotal += $itemSubtotal;

                $packageId = $request->input("package_choice.$rowId") ?? $request->input("package_id.$index") ?? null;
                $package = ($product->has_package && $packageId)
                    ? ProductPackage::where('product_id', $productId)->find($packageId)
                    : null;

                $attributesMap = [];
                if (!$package && $product->has_variant && isset($request->attribute_choice[$rowId]) && is_array($request->attribute_choice[$rowId])) {
                    foreach ($request->attribute_choice[$rowId] as $attrId => $attrItemId) {
                        $attribute = Attribute::find($attrId);
                        $attributeItem = AttributeItem::find($attrItemId);

                        if ($attribute && $attributeItem) {
                            $attributesMap[$attribute->name] = $attributeItem->name;
                        }
                    }
                }

                $abandonedItems[] = [
                    'product_id' => (int) $productId,
                    'package_id' => $package ? $package->id : null,
                    'qty'        => $qty,
                    'price'      => $price,
                    'sku'        => $product->sku ?? '',
                    'attributes' => $attributesMap
                ];
            }
        }

        $shippingCost = (float) ($request->shipping_cost ?? 0);
        $discount = (float) ($request->discount ?? 0);
        $total = max(0, $subtotal + $shippingCost - $discount);

        $order->update([
            'customer_name'    => $request->customer_name,
            'customer_phone'   => $request->customer_phone,
            'customer_address' => $request->customer_address,
            'shipping_cost'    => $shippingCost,
            'discount'         => $discount,
            'subtotal'         => $subtotal,
            'total'            => $total,
            'note'             => $request->note,
            'abandoned_item'   => json_encode($abandonedItems),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Incomplete Order Updated Successfully'
        ]);
    }
}
