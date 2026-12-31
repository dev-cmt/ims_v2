<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CourierExport;
use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\AttributeItem;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductPackage;
use App\Models\SaleItem;
use App\Models\SaleTransaction;
use App\Models\WholesalePayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Sale;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;

use function PHPUnit\Framework\isEmpty;

class SaleController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 25;
        $this->middleware(function ($request, $next) {
            $this->user = Auth::guard('web')->user();
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        if ($request->input('paginate')) {
            $paginate = $request->input('paginate');
        } else {
            $paginate = $this->paginate_value;
        }

        $data['couriers'] = DB::table('couriers')->where('status', 1)->pluck('name', 'id');
        $data['stores'] = DB::table('stores')->pluck('name', 'id');
        $data['employees'] = DB::table('users')->where('role_id', 4)->pluck('name', 'id');
        $data['products'] = DB::table('products')->pluck('name', 'id');

        // Base query
        $baseQuery = Sale::query();

        /** ----------------------
         * Date Range Filter
         * ---------------------*/
        if ($request->filled('date_range')) {
            $dates = explode(' to ', $request->date_range);
            $start = date('Y-m-d 00:00:00', strtotime($dates[0]));
            $end = date('Y-m-d 23:59:59', strtotime($dates[count($dates) - 1]));

            $baseQuery->whereBetween('created_at', [$start, $end]);
        }

        /** ----------------------
         * Common Filters
         * ---------------------*/
        $filters = [
            'courier_id' => 'courier',
            'store_id' => 'store',
            'assigned_to' => 'user_id',
            'source' => 'source',
        ];

        foreach ($filters as $column => $input) {
            if ($request->filled($input)) {
                $baseQuery->where($column, $request->input($input));
            }
        }

        /** ----------------------
         * Role Restriction
         * ---------------------*/
        if (!in_array($this->user->role_id, [1, 2, 3])) {
            $baseQuery->where('assigned_to', $this->user->id);
        }

        /** ----------------------
         * Product Filter
         * ---------------------*/
        if ($request->filled('product_ids')) {
            $productId = $request->product_ids;
            $baseQuery->whereHas('sale_items', fn ($q) => $q->where('product_id', $productId)
            );
        }

        /** ----------------------
         * Status Counts
         * ---------------------*/
        $statusMap = [
            'total_pending'             => 0,
            'total_confirmed'           => 1,
            'total_hold'                => 2,
            'total_canceled'            => 3,
            'total_print'               => 4,
            'total_stockout'            => 5,
            'total_packaged'            => 6,
            'total_courier_entry'       => 7,
            'total_on_delivery'         => 8,
            'total_delivered'           => 9,
            'total_partial_delivered'   => 10,
            'total_return'              => 11,
            'total_return_received'     => 12,
            'total_exchange'            => 13,
        ];
        $data['total_sales'] = (clone $baseQuery)->count();

        foreach ($statusMap as $key => $status) {
            $data[$key] = (clone $baseQuery)->where('status', $status)->count();
        }

        /** ----------------------
         * Search
         * ---------------------*/
        if ($request->filled('query')) {
            $search = $request->input('query');
            if ($this->user->role_id == 4) {
                $baseQueryForSearch = Sale::query();
                if ($request->filled('date_range')) {
                    $dates = explode(' to ', $request->date_range);
                    $start = date('Y-m-d 00:00:00', strtotime($dates[0]));
                    $end   = date('Y-m-d 23:59:59', strtotime($dates[count($dates)-1]));
                    $baseQueryForSearch->whereBetween('created_at', [$start,$end]);
                }
                $baseQuery = $baseQueryForSearch;
            }

            $baseQuery->where(function($q) use ($search){
                $q->where('invoice_no','like',"%$search%")
                ->orWhere('customer_name','like',"%$search%")
                ->orWhere('customer_phone','like',"%$search%")
                ->orWhere('customer_address','like',"%$search%");
            });
        }

        /** ----------------------
         * Final Sales List
         * ---------------------*/
        $data['sales'] = (clone $baseQuery)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status)
            )
            ->with([
                'get_store',
                'sale_items.package',
                'sale_items.get_product.get_combo_products.product',
                'sale_items.combo_items.product',
                'get_user',
            ])
            ->orderByDesc('id')
            ->paginate($paginate)
            ->appends($request->all());

        $comboAttributeIds = $data['sales']->getCollection()
            ->flatMap(fn ($sale) => $sale->sale_items)
            ->flatMap(fn ($saleItem) => $saleItem->combo_items)
            ->flatMap(function ($comboItem) {
                $ids = is_array($comboItem->attributes)
                    ? $comboItem->attributes
                    : (json_decode($comboItem->attributes ?? '[]', true) ?? []);

                return is_array($ids) ? $ids : [];
            })
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $data['combo_attributes'] = $comboAttributeIds->isEmpty()
            ? collect()
            : AttributeItem::with('attribute')->whereIn('id', $comboAttributeIds)->get()->keyBy('id');

        $data['duplicate_phones'] = DB::table('sales')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->groupBy('customer_phone')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('customer_phone')
            ->toArray();

        $data['duplicate_phones'] = array_flip($data['duplicate_phones']);

        return view('backEnd.sale.index', compact('data'));
    }


    public function create()
    {
        $data['stores'] = DB::table('stores')->where('status', 1)->pluck('name', 'id');
        $data['products'] = Product::with(['get_combo_products.product.get_product_attributes'])
            ->where('status', 1)
            ->latest()
            ->get();
        $data['couriers'] = Courier::where('status', 1)->get();
        $data['employees'] = User::where('role_id', 4)->get();
        $data['wholesale_customers'] = Customer::where('is_wholesale', 1)->orderBy('name')->get(['id', 'name', 'email', 'phone', 'address', 'trade_license']);
        return view('backEnd.sale.create', compact('data'));
    }

    public function store(Request $request)
    {
        //dd($request->all());
        DB::transaction(function () use ($request) {
            /** 1️⃣ Generate unique invoice_no safely **/
            $store = DB::table('stores')->select('id', 'invoice_prefix', 'base_url', 'ep_order_create')->find($request->store);
            // DB::table('sales')->where('store_id', $request->store)->select('id')->lockForUpdate()->get();

            do {
                $day = now()->format('d');
                $month = now()->format('m');
                $random = strtoupper(Str::random(5)); // e.g., XDJE4

                $invoice_id = $store->invoice_prefix . $day . $month . $random;

            } while (Sale::where('invoice_no', $invoice_id)->exists());


            /** 2️⃣ Create or find customer & auto-update wholesale status **/
            $isWholesale = $request->boolean('is_wholesale') || $request->input('is_wholesale') == 1 || $request->input('is_wholesale') === '1';
            $customer = DB::table('customers')->where('phone', $request->phone)->first();
            if ($customer) {
                $customer_id = $customer->id;
                $updateCust = [];
                if ($isWholesale) {
                    $updateCust['is_wholesale'] = 1;
                }
                if ($request->filled('trade_license')) {
                    $updateCust['trade_license'] = $request->trade_license;
                }
                if ($request->filled('email')) {
                    $updateCust['email'] = $request->email;
                }
                if ($request->filled('name')) {
                    $updateCust['name'] = $request->name;
                }
                if ($request->filled('address')) {
                    $updateCust['address'] = $request->address;
                }
                if (!empty($updateCust)) {
                    DB::table('customers')->where('id', $customer_id)->update($updateCust);
                }
            } else {
                $customer_id = Customer::create([
                    'store_id'      => $request->store ?? null,
                    'name'          => $request->name,
                    'phone'         => $request->phone,
                    'email'         => $request->email ?? null,
                    'address'       => $request->address,
                    'trade_license' => $request->trade_license ?? null,
                    'is_wholesale'  => $isWholesale ? 1 : 0,
                    'status'        => 1,
                ])->id;
            }

            /** 3️⃣ Prepare sale data **/
            $input = array_merge($request->all(), [
                'invoice_no'        => $invoice_id,
                'customer_id'       => $customer_id,
                'store_id'          => $request->store,
                'is_wholesale'      => $isWholesale ? 1 : 0,
                'date'              => date('Y-m-d', strtotime($request->order_date)),
                'customer_name'     => $request->name,
                'customer_phone'    => $request->phone,
                'customer_address'  => $request->address,
                'sub_total'         => $request->sub_total ?? 0,
                'shipping_cost'     => $request->shipping_cost ?? 0,
                'discount'          => $request->discount ?? 0,
                'total'             => $request->total ?? 0,
                'paid'              => $request->paid ?? 0,
                'due'               => $request->due ?? 0,
            ]);

            /** 4️⃣ Create sale **/
            $sale = Sale::create($input);

            /** 5️⃣ Create sale items **/
            if ($request->has('product_id')) {

                foreach ($request->product_id as $key => $productId) {
                    $product = Product::find($productId);
                    if (!$product) continue;

                    $sku = $product->sku;
                    $purchase_price = $product->product_cost;
                    $unit_price = isset($request->price[$key]) && $request->price[$key] > 0
                        ? (float) $request->price[$key]
                        : ($product->sale_price > 0 ? $product->sale_price : $product->regular_price);
                    $attributes = null;
                    $package = null;
                    $rowIdentifier = isset($request->row_ids[$key]) ? $request->row_ids[$key] : $key;
                    $item_code = $product->product_code; // default: simple product code
                    $itemOut = ($product->stock_out > 0) ? (int) $product->stock_out : 1;

                    // 1. Logic for packages
                    $packageId = $request->input("package_choice.$rowIdentifier") ?? ($request->input("package_id.$key") ?? null);
                    if ($product->has_package && $packageId) {
                        $package = ProductPackage::where('product_id', $productId)->find($packageId);
                        if ($package) {
                            $itemOut = max(1, (int) ($package->pkg_stock_out ?? 1));
                            if (!isset($request->price[$key]) || empty($request->price[$key])) {
                                $unit_price = ($package->pkg_sale_price > 0)
                                    ? (float) $package->pkg_sale_price
                                    : (float) ($package->pkg_regular_price ?? 0);
                            }
                        }
                    }

                    // 2. Logic for variants
                    if (!$package && $product->has_variant && isset($request->attribute_choice[$rowIdentifier])) {
                        $attribute_item_ids = array_values($request->attribute_choice[$rowIdentifier]);
                        $attributes = json_encode(array_map('strval', tap($attribute_item_ids, fn (&$arr) => sort($arr))), JSON_UNESCAPED_SLASHES); // "["2","17"]"

                        $variant = ProductAttribute::where('product_id', $productId)->whereRaw('BINARY attribute_item_ids = ?', [$attributes])->first();

                        if ($variant) {
                            $sku       = $variant->variant_sku;
                            $purchase  = $variant->variant_purchase_cost;
                            $item_code = $variant->variant_code; // variant code
                            if (!isset($request->price[$key]) || empty($request->price[$key])) {
                                if ($isWholesale) {
                                    $unit_price = $variant->variant_wholesale_price > 0
                                        ? $variant->variant_wholesale_price
                                        : ($product->wholesale_price > 0 ? $product->wholesale_price : $variant->variant_price);
                                } else {
                                    $unit_price = $variant->variant_price;
                                }
                            }
                        }
                    }
                    // 3. Simple Create
                    $saleItem = SaleItem::create([
                        'sale_id'        => $sale->id,
                        'product_id'     => $productId,
                        'package_id'     => $package ? $package->id : null,
                        'sku'            => $sku,
                        'item_code'      => $item_code,
                        'quantity'       => $request->qty[$key],
                        'item_out'       => $itemOut,
                        'purchase_price' => $purchase_price,
                        'unit_price'     => $unit_price,
                        'attributes'     => $attributes,
                    ]);

                    // 4. Sync combo child variant selections
                    $comboChoices = $request->input("combo_attribute_choice.$rowIdentifier", []);
                    if ($product->isCombo() && is_array($comboChoices) && !empty($comboChoices)) {
                        $comboVariantMap = [];
                        foreach ($comboChoices as $childId => $attrValues) {
                            $idsArr = array_values(array_filter(is_array($attrValues) ? $attrValues : [$attrValues], 'is_numeric'));
                            if (empty($idsArr)) continue;
                            sort($idsArr);
                            $attrJson = json_encode(array_map('strval', $idsArr), JSON_UNESCAPED_SLASHES);
                            $childVariant = ProductAttribute::where('product_id', $childId)
                                ->whereRaw('BINARY attribute_item_ids = ?', [$attrJson])
                                ->first();
                            $comboVariantMap[(int) $childId] = [
                                'attributes'   => $childVariant ? $childVariant->attribute_item_ids : $attrJson,
                                'variant_sku'  => $childVariant->variant_sku ?? null,
                                'variant_code' => $childVariant->variant_code ?? null,
                            ];
                        }
                        if (!empty($comboVariantMap)) {
                            $saleItem->syncComboProducts($comboVariantMap);
                        }
                    }
                }
            }

            /** 6️⃣7️ Optional: sync with store API **/
            // if (!empty($sale->get_store->base_url) && !empty($sale->get_store->ep_order_create)) {
            //     $url = $sale->get_store->base_url . $sale->get_store->ep_order_create;
            //     $data = Sale::with('sale_items')->find($sale->id);
            //     $response = api_call($url, 'POST', $data);
            // }

            /** 7️⃣ ASSIGN EMPLOYEE **/
            if (Auth::user()->role_id == 4) {
                $sale->update(['assigned_to' => Auth::user()->id]);
            } else {
                $employees = User::where('role_id', 4)->where('status', 1)->get();

                if ($request->user_id) {
                    $sale->update(['assigned_to' => $request->user_id]);
                } else {
                    $storeEmployees = $employees->where('store_id', $sale->get_store->id);
                    if ($storeEmployees->count() > 0) {
                        $employee = $storeEmployees->random();
                    } else {
                        $employee = $employees->count() > 0 ? $employees->random() : null;
                    }
                    if ($employee) {
                        $sale->update(['assigned_to' => $employee->id]);
                    }
                }
            }

            /**------------------------------------------
             * ADDRESS PARSER
             * ------------------------------------------
             */
            if ($sale->courier_id == 1 && $sale->city_id == null && $sale->zone_id == null) { // Pathao Courier
                $apiToken = $sale->get_store->pathao_access_token ?? '';

                $response = Http::withHeaders(
                    [
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $apiToken
                    ]
                )->post('https://merchant.pathao.com/api/v1/address-parser', [
                    'address' => $sale->customer_address ?? ''
                ]);

                $responseData = $response->json();

                if ($response->successful() && isset($response['data'])) {
                    $sale->update([
                        'city_id' => $responseData['data']['district_id'],
                        'zone_id' => $responseData['data']['zone_id'],
                    ]);
                }
            } elseif ($sale->courier_id == 5 && $sale->city_id == null && $sale->zone_id == null) { // CarryBee Courier
                $apiToken = $sale->get_store->carrybee_access_token ?? '';

                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiToken,
                ])->post('https://api-merchant.carrybee.com/api/v2/businesses/206/address-parser', [
                    'query' => $sale->customer_address ?? ''
                ]);

                $responseData = $response->json();

                if ($response->successful() && isset($response['data'])) {
                    $sale->update([
                        'city_id' => $responseData['data']['city_id'],
                        'zone_id' => $responseData['data']['zone_id'],
                    ]);
                }
            }

            // --- 🧾 Create Transaction Log ---
            SaleTransaction::recordCreate($sale, Auth::user(), 'Create', 'Sale Created by ' . Auth::user()->name);

        });

        return redirect()->route('sale.index')->with('success', 'Sale Created Successfully');
    }

    public function edit($id, Request $request)
    {
        $data['sale'] = Sale::with([
            'sale_items.get_product.get_package',
            'sale_items.get_product.get_combo_products.product.get_product_attributes',
            'sale_items.get_product.get_combo_products.product.parent.get_product_attributes',
            'sale_items.package',
            'sale_items.combo_items.product',
        ])->find($id);
        $data['products'] = Product::with(['get_combo_products.product.get_product_attributes'])
            ->where('status', 1)
            ->latest()
            ->get();
        // $data['products_id'] = Product::where('id', 262)->get();
        //dd($data['products']);
        $data['couriers'] = Courier::where('status', 1)->get();
        $data['employees'] = DB::table('users')->where('role_id', 4)->pluck('name', 'id');
        $data['wholesale_customers'] = Customer::where('is_wholesale', 1)->orderBy('name')->get(['id', 'name', 'email', 'phone', 'address', 'trade_license']);

        /**------------------------------------------
         * ADDRESS PARSER
         * ------------------------------------------
         */
        $sale = $data['sale'];
        if ($sale->courier_id == 1 && $sale->city_id == null && $sale->zone_id == null) { // Pathao Courier
            $apiToken = $sale->get_store->pathao_access_token ?? '';

            $response = Http::withHeaders(
                [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiToken
                ]
            )->post('https://merchant.pathao.com/api/v1/address-parser', [
                'address' => $sale->customer_address ?? ''
            ]);

            $responseData = $response->json();

            if ($response->successful() && isset($response['data'])) {
                $sale->update([
                    'city_id' => $responseData['data']['district_id'],
                    'zone_id' => $responseData['data']['zone_id'],
                ]);
            }
        } elseif ($sale->courier_id == 5 && $sale->city_id == null && $sale->zone_id == null) { // CarryBee Courier
            $apiToken = $sale->get_store->carrybee_access_token ?? '';

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $apiToken,
            ])->post('https://api-merchant.carrybee.com/api/v2/businesses/206/address-parser', [
                'query' => $sale->customer_address ?? ''
            ]);

            $responseData = $response->json();

            if ($response->successful() && isset($response['data'])) {
                $sale->update([
                    'city_id' => $responseData['data']['city_id'],
                    'zone_id' => $responseData['data']['zone_id'],
                ]);
            }
        }

        return view('backEnd.sale.edit', compact('data'));
    }

    public function update(Request $request)
    {
        // dd($request->all());
        DB::transaction(function () use ($request) {
            $sale = Sale::with(['sale_items.get_product'])->findOrFail($request->id);
            $oldData = $sale->toArray();
            $oldSaleItems = $sale->sale_items->map(function ($item) {
                return [
                    'id'              => $item->id,
                    'product_id'      => $item->product_id,
                    'product_name'    => $item->get_product->name ?? ('Product #' . $item->product_id),
                    'sku'             => $item->sku,
                    'quantity'        => (int) $item->quantity,
                    'unit_price'      => (float) $item->unit_price,
                    'attributes'      => $item->attributes,
                    'attribute_names' => $item->getAttributeNames(),
                ];
            })->toArray();

            /* ---------------- Cancel Reason ---------------- */
            if ($request->has('cancel_reason')) {
                if ($request->cancel_reason == 'others_reason') {
                    $reason = $request->others;
                } else {
                    $reason = $request->cancel_reason;
                }
            } else {
                $reason = $sale->status_reason;
            }

            /* ---------------- Update / Create Customer & Wholesale Status ---------------- */
            $isWholesale = $request->boolean('is_wholesale') || $request->input('is_wholesale') == 1 || $request->input('is_wholesale') === '1';
            $customerId = $sale->customer_id;
            if (!$customerId && $request->filled('phone')) {
                $existingCust = DB::table('customers')->where('phone', $request->phone)->first();
                $customerId = $existingCust ? $existingCust->id : null;
            }

            if ($customerId) {
                $custUpdate = [];
                if ($isWholesale) {
                    $custUpdate['is_wholesale'] = 1;
                }
                if ($request->filled('trade_license')) {
                    $custUpdate['trade_license'] = $request->trade_license;
                }
                if ($request->filled('email')) {
                    $custUpdate['email'] = $request->email;
                }
                if ($request->filled('name')) {
                    $custUpdate['name'] = $request->name;
                }
                if ($request->filled('address')) {
                    $custUpdate['address'] = $request->address;
                }
                if (!empty($custUpdate)) {
                    Customer::where('id', $customerId)->update($custUpdate);
                }
            } elseif ($request->filled('phone')) {
                $newCust = Customer::create([
                    'store_id'      => $sale->store_id ?? null,
                    'name'          => $request->name,
                    'phone'         => $request->phone,
                    'email'         => $request->email ?? null,
                    'address'       => $request->address,
                    'trade_license' => $request->trade_license ?? null,
                    'is_wholesale'  => $isWholesale ? 1 : 0,
                    'status'        => 1,
                ]);
                $customerId = $newCust->id;
            }

            /* ---------------- Update Sale ---------------- */
            $input = array_merge($request->all(), [
                'customer_id'      => $customerId ?? $sale->customer_id,
                'customer_name'    => $request->name,
                'customer_phone'   => $request->phone,
                'customer_address' => $request->address,
                'is_wholesale'     => $isWholesale ? 1 : 0,
                'assigned_to'      => $request->user_id ?? $sale->assigned_to,
                'status_reason'    => $reason ?? null,
                'payment_status'   => $request->payment_status ?? $sale->payment_status,
            ]);
            $sale->update($input);

            /* ---------------- Save / Update Sale Items ---------------- */
            if ($request->has('product_id')) {
                $processedItems = [];

                foreach ($request->product_id as $key => $productId) {
                    $product = Product::findOrFail($productId);

                    $sku = $product->sku;
                    $purchase_price = $product->product_cost;
                    $unit_price = isset($request->price[$key]) && $request->price[$key] > 0 ? (float) $request->price[$key]
                                    : ($product->sale_price > 0 ? $product->sale_price : $product->regular_price);
                    $attributes = null;
                    $package = null;
                    $rowIdentifier = isset($request->row_ids[$key]) ? $request->row_ids[$key] : $key;
                    $item_code = $product->product_code; // default: simple product code
                    $itemOut = ($product->stock_out > 0) ? (int) $product->stock_out : 1;

                    // 1. Logic for packages
                    $packageId = $request->input("package_choice.$rowIdentifier") ?? ($request->input("package_id.$key") ?? null);
                    if ($product->has_package && $packageId) {
                        $package = ProductPackage::where('product_id', $productId)->find($packageId);
                        if ($package) {
                            $itemOut = max(1, (int) ($package->pkg_stock_out ?? 1));
                            if (!isset($request->price[$key]) || empty($request->price[$key])) {
                                $unit_price = ($package->pkg_sale_price > 0)
                                    ? (float) $package->pkg_sale_price
                                    : (float) ($package->pkg_regular_price ?? 0);
                            }
                        }
                    }

                    // 2. Logic to find attributes for THIS specific row
                    if (!$package && $product->has_variant && isset($request->attribute_choice[$rowIdentifier])) {
                        $attribute_item_ids = array_values($request->attribute_choice[$rowIdentifier]);
                        $attributes = json_encode(array_map('strval', tap($attribute_item_ids, fn (&$arr) => sort($arr))), JSON_UNESCAPED_SLASHES); // "[\"2\",\"17\"]"

                        $variant = ProductAttribute::where('product_id', $productId)->whereRaw('BINARY attribute_item_ids = ?', [$attributes])->first();

                        if ($variant) {
                            $sku            = $variant->variant_sku;
                            $purchase_price = $variant->variant_purchase_cost > 0 ? $variant->variant_purchase_cost : $purchase_price;
                            if (!isset($request->price[$key]) || empty($request->price[$key])) {
                                if ($isWholesale) {
                                    $unit_price = $variant->variant_wholesale_price > 0
                                        ? $variant->variant_wholesale_price
                                        : ($product->wholesale_price > 0 ? $product->wholesale_price : $variant->variant_price);
                                } else {
                                    $unit_price = $variant->variant_price;
                                }
                            }
                            $item_code      = $variant->variant_code; // variant code
                        }
                    }

                    // 3. Update existing row by ID, or create/updateOrCreate
                    $existingItemId = $request->input("sale_item_id.$key");
                    $itemPayload = [
                        'sku'            => $sku,
                        'item_code'      => $item_code,
                        'quantity'       => $request->qty[$key],
                        'item_out'       => $itemOut,
                        'purchase_price' => $purchase_price,
                        'unit_price'     => $unit_price,
                        'product_id'     => $productId,
                        'attributes'     => $attributes,
                        'package_id'     => $package ? $package->id : null,
                    ];

                    if ($existingItemId && ($existingItem = SaleItem::where('sale_id', $sale->id)->find($existingItemId))) {
                        $existingItem->update($itemPayload);
                        $saleItem = $existingItem;
                    } elseif ($product->isCombo()) {
                        $saleItem = SaleItem::create(array_merge(['sale_id' => $sale->id], $itemPayload));
                    } else {
                        $saleItem = SaleItem::updateOrCreate(
                            [
                                'sale_id'    => $sale->id,
                                'product_id' => $productId,
                                'attributes' => $attributes,
                                'package_id' => $package ? $package->id : null,
                            ],
                            [
                                'sku'            => $sku,
                                'item_code'      => $item_code,
                                'quantity'       => $request->qty[$key],
                                'item_out'       => $itemOut,
                                'purchase_price' => $purchase_price,
                                'unit_price'     => $unit_price,
                            ]
                        );
                    }

                    // 4. Sync combo child variant selections
                    $comboChoices = $request->input("combo_attribute_choice.$rowIdentifier", []);
                    if ($product->isCombo() && is_array($comboChoices) && !empty($comboChoices)) {
                        $comboVariantMap = [];
                        foreach ($comboChoices as $childId => $attrValues) {
                            $idsArr = array_values(array_filter(is_array($attrValues) ? $attrValues : [$attrValues], 'is_numeric'));
                            if (empty($idsArr)) continue;
                            sort($idsArr);
                            $attrJson = json_encode(array_map('strval', $idsArr), JSON_UNESCAPED_SLASHES);
                            $childVariant = ProductAttribute::where('product_id', $childId)
                                ->whereRaw('BINARY attribute_item_ids = ?', [$attrJson])
                                ->first();
                            $comboVariantMap[(int) $childId] = [
                                'attributes'   => $childVariant ? $childVariant->attribute_item_ids : $attrJson,
                                'variant_sku'  => $childVariant->variant_sku ?? null,
                                'variant_code' => $childVariant->variant_code ?? null,
                            ];
                        }
                        if (!empty($comboVariantMap)) {
                            $saleItem->syncComboProducts($comboVariantMap);
                        }
                    }

                    $processedItems[] = $saleItem->id;
                }

                // 4. Clean up items that were removed from the UI
                SaleItem::where('sale_id', $sale->id)->whereNotIn('id', $processedItems)->delete();
            } else {
                // Fix #3: all products removed — delete all existing sale items
                SaleItem::where('sale_id', $sale->id)->delete();
            }

            // // Api for update data into particular store
            // $store = DB::table('stores')->where('id', $request->store)->first();
            // if ($store) {
            //     $url = $store->base_url . $store->ep_order_update;
            //     $data = Sale::with('sale_items')->find($request->id);
            //     $response = api_call($url, 'POST', $data);
            //     //dd($response);
            // }

            $newSale = Sale::with(['sale_items.get_product'])->find($sale->id);
            // --- 🧾 Create Transaction Log (Diff Only) ---
            SaleTransaction::recordUpdate($oldData, $oldSaleItems, $newSale, Auth::user());


        });

        return redirect($request->input('prev_url'))->with('success', 'Sale Updated Successfully');
    }

    public function getStoreUsers(Request $request)
    {
        $users = User::where('store_id', $request->store_id)
            ->where('role_id', 4)
            ->get(['id', 'name']);
        if (count($users) == 0) {
            $users = User::where('role_id', 4)
                ->get(['id', 'name']);
        }

        return response()->json($users);
    }

    public function status($id, $status)
    {
        $sale = Sale::find($id);

        // --- Save old data for logging ---
        $oldData = $sale->toArray();
        $statusNames = [
            0 => 'Pending',
            1 => 'Confirmed',
            2 => 'Hold',
            3 => 'Canceled',
            4 => 'Print',
            5 => 'Stock out',
            6 => 'Packaged',
            7 => 'Courier Entry',
            8 => 'On Delivery',
            9 => 'Delivered',
            10 => 'Partial Delivered',
            11 => 'Return',
            12 => 'Return Received',
            13 => 'Exchange',
        ];
        $oldStatus = $sale->status;
        $newStatus = $status;
        $oldStatusName = $statusNames[$oldStatus] ?? 'Unknown';
        $newStatusName = $statusNames[$newStatus] ?? 'Unknown';

        // Update
        $sale->update([
            'status' => $status
        ]);

        // // Api for update data into particular store
        // $store = DB::table('stores')->where('id', $sale->store_id)->first();
        // if ($store) {
        //     $url = $store->base_url . $store->ep_order_status . '?status=' . $status . '&invoice_no=' . $sale->invoice_no;
        //     //dd($url);
        //     $response = api_call($url, 'GET', null);
        //     //dd($response);
        // }

        // --- 🧾 Create Transaction Log ---
        SaleTransaction::recordStatusChange($sale, $oldStatus, $newStatus, Auth::user());

        return back()->with('success', 'Status Changed Successfully');
    }

    public function bulkStatus(Request $request)
    {
        //dd($request->all());
        /*foreach (explode(',', $request->all_ids) as $all_id) {
            DB::table('sales')->where('id', $all_id)->update([
                'status' => $request->bulk_status
            ]);
        }*/

        DB::table('sales')->whereIn('id', explode(',', $request->bulk_status_ids))->update([
            'status' => $request->bulk_status
        ]);

        // // Api for update bulk status into particular store
        // $sales = Sale::whereIn('id', explode(',', $request->bulk_status_ids))->get()->groupBy('store_id');
        // foreach ($sales as $key => $sale) {
        //     $store = DB::table('stores')->where('id', $key)->first();
        //     if ($store) {
        //         foreach ($sale as $invoice) {
        //             $invoices[] = $invoice->invoice_no;
        //         }

        //         $url = $store->base_url . $store->ep_order_bulk_status;
        //         $data = [
        //             'status' => $request->bulk_status,
        //             'invoices' => $invoices,
        //         ];
        //         //dd($url);
        //         $response = api_call($url, 'POST', $data);
        //         //dd($response);
        //     }
        // }

        return back()->with('success', 'Status Changed Successfully');
    }

    public function courierStore(Request $request)
    {
        try {
            Sale::find($request->sale_id)->update([
                'courier_id' => $request->courier_id
            ]);
            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json($e);
        }
    }

    public function saleExchangeProductMark(Request $request)
    {
        try {
            SaleItem::where([['id', $request->sale_item_id], ['sale_id', $request->sale_id]])->update([
                'is_exchange_product' => $request->is_checked
            ]);
            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json($e);
        }
    }

    public function saleAjaxGetProducts(Request $request)
    {
        $data = Product::with([
            'get_package',
            'get_combo_products.product.get_product_attributes',
            'get_combo_products.product.parent.get_product_attributes',
        ])->find($request->id);
        $attributes = ProductAttribute::where('product_id', $request->id)->first();
        $is_wholesale = (bool) $request->input('is_wholesale', false);
        return view('backEnd.sale.ajax_products', compact('data', 'attributes', 'is_wholesale'))->render();
    }

    public function getWholesaleCustomers()
    {
        $customers = Customer::where('is_wholesale', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'address', 'trade_license']);
        return response()->json($customers);
    }

    public function getVariantDetails(Request $request)
    {
        $attributes = json_encode(array_map('strval', tap(array_values($request->attribute_ids ?? []), fn (&$arr) => sort($arr))), JSON_UNESCAPED_SLASHES); // "["2","17"]"
        $variant = ProductAttribute::where('product_id', $request->product_id)->whereRaw('BINARY attribute_item_ids = ?', [$attributes])->first();

        if (!$variant) {
            return response()->json(['error' => 'Variant not found'], 404);
        }

        $is_wholesale = (bool) $request->input('is_wholesale', false);
        $product = Product::find($request->product_id);

        if ($is_wholesale) {
            if ($variant->variant_wholesale_price > 0) {
                $price = $variant->variant_wholesale_price;
            } elseif ($product && $product->wholesale_price > 0) {
                $price = $product->wholesale_price;
            } else {
                $price = $variant->variant_price;
            }
        } else {
            $price = $variant->variant_price;
        }

        return response()->json($price);
    }

    public function singleInvoicePrint(Request $request)
    {
        $data = Sale::with('get_store', 'get_courier', 'sale_items')->find($request->id);
        //dd($data);
        return view('backEnd.sale.print.single_invoice', compact('data'))->render();
    }

    public function bulkInvoicePrint(Request $request)
    {
        //dd($request->all());
        $data = Sale::with('get_store', 'get_courier', 'sale_items')->find($request->all_ids);
        //dd($data);
        return view('backEnd.sale.print.bulk_invoice', compact('data'))->render();
    }
    public function bulkChecklistPrint(Request $request)
    {
        //dd($request->all());
        $data = Sale::with('get_store', 'get_courier', 'sale_items')->find($request->all_ids);
        //dd($data);
        return view('backEnd.sale.print.bulk_checklist', compact('data'))->render();
    }

    public function bulkWholesalePrint(Request $request)
    {
        $data = Sale::with('get_store', 'get_courier', 'sale_items.get_product', 'wholesalePayments.paymentMethod')
            ->where('is_wholesale', true)
            ->find($request->all_ids);
        return view('backEnd.sale.print.wholesale_invoice', compact('data'))->render();
    }

    public function sendToCourierSalesIds(Request $request)
    {
        $salesIds = explode(',', $request->query('sales_ids'));
        $sales = Sale::whereIn('id', $salesIds)->get();

        if ($sales->isEmpty()) {
            return back()->with('error', 'No sales found.');
        }

        foreach ($sales as $sale) {
            if ($sale->courier_id == 1 && $sale->city_id == null && $sale->zone_id == null) { // Pathao Courier
                $apiToken = $sale->get_store->pathao_access_token ?? '';

                $response = Http::withHeaders(
                    [
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $apiToken
                    ]
                )->post('https://merchant.pathao.com/api/v1/address-parser', [
                    'address' => $sale->customer_address ?? ''
                ]);

                $responseData = $response->json();

                if ($response->successful() && isset($response['data'])) {
                    $sale->update([
                        'city_id' => $responseData['data']['district_id'],
                        'zone_id' => $responseData['data']['zone_id'],
                    ]);
                }
            } elseif ($sale->courier_id == 5 && $sale->city_id == null && $sale->zone_id == null) { // CarryBee Courier
                $apiToken = $sale->get_store->carrybee_access_token ?? '';

                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiToken,
                ])->post('https://api-merchant.carrybee.com/api/v2/businesses/206/address-parser', [
                    'query' => $sale->customer_address ?? ''
                ]);

                $responseData = $response->json();

                if ($response->successful() && isset($response['data'])) {
                    $sale->update([
                        'city_id' => $responseData['data']['city_id'],
                        'zone_id' => $responseData['data']['zone_id'],
                    ]);
                }
            }
        }

        if ($sale->courier_id == 1) {
            $cityZones = DB::table('pathao_cities as c')
                ->join('pathao_zones as z', 'c.parent_id', '=', 'z.city_id')
                ->select('c.parent_id as city_id', 'c.name as city_name', 'z.parent_id as zone_id', 'z.name as zone_name')
                ->get();
        } elseif ($sale->courier_id == 5) {
            $cityZones = DB::table('carrybee_cities as c')
                ->join('carrybee_zones as z', 'c.parent_id', '=', 'z.city_id')
                ->select('c.parent_id as city_id', 'c.name as city_name', 'z.parent_id as zone_id', 'z.name as zone_name')
                ->get();
        } else {
            $cityZones = collect();
        }

        return view('backEnd.sale.send-to-courier', compact('sales', 'cityZones'));
    }

    public function sendToCourierItems(Request $request)
    {
        $sale = Sale::find($request->sale_id);
        if (!$sale) {
            return response()->json([
                'status' => false,
                'message' => 'Sale not found',
                'courier' => null,
                'consignment_id' => null
            ]);
        }
        // Check if already sent to courier
        if ($sale->is_sent_to_courier == 1) {
            return response()->json([
                'status' => true,
                'message' => "⚠ Already sent" . ($sale->consignment_id ? " (ID: {$sale->consignment_id})" : ""),
                'courier' => $sale->get_courier->name ?? 'Unknown',
                'consignment_id' => $sale->consignment_id ?? null
            ]);
        }

        if ($request->city_id && $request->city_id) {
            $sale->update([
                'city_id' => $request->city_id,
                'zone_id' => $request->zone_id,
            ]);
        }
        $store_info = $sale->get_store;
        $courier_id = $sale->courier_id;

        // Fail Any How
        $attempt = 0;
        $maxAttempts = 2; // try twice (initial + one retry)
        $success = false;
        $response = null;
        try {
            if ($courier_id == 1 && $store_info->pathao_is_active == 1) {// 1 = Pathao
                if ($sale->consignment_id == null && $sale->is_sent_to_courier == 0) {//if consignment id null and not sent to courier then take data for entry
                    $item_description = '';
                    foreach ($sale->sale_items as $key => $get_product) {//collection of item_description
                        if ($key != 0) {
                            $item_description .= "\n";
                        }
                        $item_description .= $get_product->quantity . " x " . $get_product->get_product->name;
                    }

                    $pathao_data = [
                        'store_id' => $sale->get_store->pathao_store_id,
                        'merchant_order_id' => $sale->invoice_no ?? null,
                        'recipient_name' => $sale->customer_name ?? null,
                        'recipient_phone' => $sale->customer_phone ?? null,
                        'recipient_address' => $sale->customer_address ?? null,
                        'recipient_city' => $sale->city_id ?? null,
                        'recipient_zone' => $sale->zone_id ?? null,
                        'recipient_area' => null,
                        'delivery_type' => 48,
                        'item_type' => 2,
                        'special_instruction' => $sale->customer_note,
                        'item_quantity' => $sale->sale_items->sum('quantity') ?? 1,
                        'item_weight' => 0.5,
                        'amount_to_collect' => (int)round($sale->due ?? 0),
                        'item_description' => $item_description ?? null,
                    ];

                    $pathao_json_string = json_encode($pathao_data);
                    // dd($store_info->pathao_access_token);

                    $url = 'https://api-hermes.pathao.com/aladdin/api/v1/orders';
                    $curl = curl_init();
                    $headers = [
                        'accept: application/json',
                        'content-type: application/json',
                        'authorization: Bearer ' . $store_info->pathao_access_token,
                    ];
                    // retry
                    while ($attempt < $maxAttempts && !$success) {
                        $attempt++;

                        curl_setopt($curl, CURLOPT_URL, $url);
                        curl_setopt($curl, CURLOPT_POST, true);
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $pathao_json_string);
                        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
                        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                        $curlResponse = curl_exec($curl);
                        $response = json_decode($curlResponse, true);
                        curl_close($curl);

                        // dd($response);
                        if (isset($response['code']) && $response['code'] == 200) {
                            $success = true;
                            $sale->update([
                                'is_sent_to_courier' => 1,
                                'status' => 7,
                                'consignment_id' => $response['data']['consignment_id'] ?? null,
                            ]);
                            //dd($data['data']->consignment_id);
                        } elseif (isset($response['code']) && $response['code'] == 422) {
                            $success = false;
                            $errorMessage = "Validation error";
                            if (!empty($response['errors'])) {
                                $firstKey = array_key_first($response['errors']);
                                $errorMessage = $response['errors'][$firstKey][0] ?? $errorMessage;
                            }
                            return response()->json(['status' => false, 'message' => $errorMessage]);
                        } else {
                            if ($attempt < $maxAttempts) {
                                sleep(2); // wait 2 seconds before retry
                            }
                        }
                    }

                    // Log failure if still unsuccessful
                    if (!$success) {
                        $date = now() . "\n";
                        $fp = fopen(base_path('storage/logs/pathao_entry_log.txt'), 'a');
                        fwrite($fp, $date . "FAILED after retry: " . json_encode($response) . "\n\n");
                        fclose($fp);
                    }
                }
            } elseif ($courier_id == 2 && $store_info->is_steadfast_active == 1) { // 2 = Setadfast
                if ($sale->consignment_id == null) { //if consignment id null then take data for entry
                    $setadfast_data[] = [
                        'invoice' => $sale->invoice_no ?? null,
                        'recipient_name' => $sale->customer_name ?? null,
                        'recipient_phone' => $sale->customer_phone ?? null,
                        'recipient_address' => $sale->customer_address ?? null,
                        'cod_amount' => number_format($sale->due, 0, '.', '') ?? 0,
                        'note' => $sale->customer_note ?? null,
                    ];
                }
                $steadfast_json_string = json_encode($setadfast_data);
                //dd($json_string);

                $setadfast_headers = [
                    'Api-Key: ' . $store_info->steadfast_api_key,
                    'Secret-Key: ' . $store_info->setadfast_secret_key,
                    'Content-Type: application/json',
                ];
                //dd($headers);
                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://portal.packzy.com/api/v1/create_order/bulk-order',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $steadfast_json_string,
                    CURLOPT_HTTPHEADER => $setadfast_headers,
                ));

                $response = curl_exec($curl);
                curl_close($curl);

                //dd($response);
                foreach (json_decode($response)->data as $item2) {
                    if ($item2->status == 'success') {
                        $sale->update([
                            'status' => 7,
                            'consignment_id' => $item2->consignment_id ?? null,
                            'courier_tracking_code' => $item2->tracking_code ?? null,
                            'is_sent_to_courier' => 1
                        ]);

                        // // Api for update data into particular store
                        // if ($store_info->status == 1) {
                        //     $url = $store_info->base_url . $store_info->ep_order_status . '?status=7' . '&invoice_no=' . $item2->invoice;
                        //     //dd($url);
                        //     $response = api_call($url, 'GET', null);
                        //     //dd($response);
                        // }

                    } elseif ($item2->status == 'error') {
                        $date = Carbon::now() . "\n";
                        $fp = fopen(base_path('storage/logs/stead_fast_entry_log.txt'), 'a'); //opens file in append mode
                        fwrite($fp, $date . $item2 . "\n\n");
                        fclose($fp);
                    }
                }
            } elseif ($courier_id == 3) { // 3 = redx

            } elseif ($courier_id == 4) { // 4 = 7tonexpress
                if ($sale->consignment_id == null && $sale->is_sent_to_courier == 0) {
                    $api_token = $store_info->seventon_api_token;

                    $item_description = '';
                    foreach ($sale->sale_items as $key => $get_product) {//collection of item_description
                        if ($key != 0) {
                            $item_description .= "\n";
                        }
                        $item_description .= $get_product->quantity . " x " . $get_product->get_product->name . " (Price: " . $get_product->unit_price . ")";
                    }

                    $url = "https://7tonexpress.com/api/merchant/api-parcel/create";
                    $vars = [
                        'invoiceNo'        => $sale->invoice_no ?? null,
                        'cod'              => (float)($sale->due ?? 0),
                        'sale_price'       => (int)($sale->total ?? 0),
                        'recipientName'    => $sale->customer_name ?? null,
                        'recipientPhone'   => $sale->customer_phone ?? null,
                        'recipientAddress' => $sale->customer_address ?? null,
                        'division_id'      => $sale->city_id ?? null,
                        'district_id'      => $sale->zone_id ?? null,
                        'area_id'          => null,
                        'package'          => 2, // 1 = Standard, 2 = Express (Adjust according to 7ton specs)
                        'weight'           => 0.5,
                        'lot'              => 1,
                        'productPrice'     => $item_description ?? null,
                        'item'             => $sale->sale_items->sum('quantity') ?? 1,
                        'service'          => 1,
                        'note'             => "Handle with care",
                        'meta_data'        => "Invoice: " . ($sale->invoice_no ?? 'N/A')
                    ];

                    $headers = [
                        'api_token: ' . $api_token,
                        'Accept: application/json',
                        'Content-Type: application/json', // Adding JSON content type header
                    ];

                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_URL, $url);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($vars));
                    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

                    $curlResponse = curl_exec($curl);
                    $response = json_decode($curlResponse, true);
                    curl_close($curl);
                    if (isset($response['success']) && $response['success'] === true) {
                        $sale->update([
                            'status' => 7,
                            'consignment_id' => $response['data']['trackingCode'] ?? null,
                            'is_sent_to_courier' => 1
                        ]);
                    } else {
                        $response = $response['message'] ?? 'N/A';
                    }
                }
            } elseif ($courier_id == 5 && $store_info->carrybee_is_active == 1) { // 5 = carrybee
                if ($sale->consignment_id == null && $sale->is_sent_to_courier == 0) {
                    // Build item description
                    $item_description = '';
                    foreach ($sale->sale_items as $key => $get_product) {
                        if ($key != 0) $item_description .= "\n";
                        $item_description .= $get_product->quantity . " x " . $get_product->get_product->name;
                    }

                    $carrybee_data = [
                        "store_id" => $sale->get_store->carrybee_store_id,
                        "merchant_order_id" => $sale->invoice_no ?? null,
                        "delivery_type" => 1,
                        "product_type" => 1,
                        "recipient_secendary_phone" => null,
                        'recipient_name' => $sale->customer_name ?? null,
                        'recipient_phone' => $sale->customer_phone ?? null,
                        'recipient_address' => $sale->customer_address ?? null,
                        'city_id' => $sale->city_id ?? null,
                        'zone_id' => $sale->zone_id ?? null,
                        "area_id" => null,
                        'special_instruction' => $sale->customer_note ?? null,
                        'product_description' => $item_description ?? null,
                        'item_weight' => 1,
                        'item_quantity' => $sale->sale_items->sum('quantity') ?? 1,
                        'collectable_amount' => (float)($sale->due ?? 0),
                    ];

                    // $url = 'https://stage-sandbox.carrybee.com/api/v2/orders';
                    $url = 'https://developers.carrybee.com/api/v2/orders';
                    $carrybee_headers = [
                        'Content-Type: application/json',
                        'Client-ID: ' . $sale->get_store->carrybee_client_id,
                        'Client-Secret: ' . $sale->get_store->carrybee_client_secret,
                        'Client-Context: ' . $sale->get_store->carrybee_client_context,
                    ];

                    $curl = curl_init();
                    curl_setopt_array($curl, [
                        CURLOPT_URL => $url,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => json_encode($carrybee_data),
                        CURLOPT_HTTPHEADER => $carrybee_headers,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 30,
                    ]);

                    $curlResponse = curl_exec($curl);
                    curl_close($curl);

                    // Decode response as array for safe access
                    $response = json_decode($curlResponse, true);

                    // dd($response);
                    if (!$response['error']) {
                        $orderData = $response['data']['order'];
                        $consignmentId = $orderData['consignment_id'] ?? null;

                        $sale->update([
                            'status' => 7,
                            'consignment_id' => $consignmentId,
                            'is_sent_to_courier' => 1
                        ]);

                        // // Api for update data into particular store
                        // if ($store_info->status == 1) {
                        //     $url = $store_info->base_url . $store_info->ep_order_status . '?status=7' . '&invoice_no=' . $sale->invoice_no;
                        //     $response = api_call($url, 'GET', null);
                        //     //dd($response);
                        // }
                    } else {
                        $response = $response['message'] ?? 'N/A';
                        // Log::info($response);
                    }
                }
            }

            sleep(2);

            $couriers = [1 => 'Pathao', 2 => 'Steadfast', 3 => 'RedX', 4 => '7ton Express', 5 => 'Carrybee'];
            $courierName = $couriers[$courier_id] ?? 'Unknown Courier';

            if ($couriers[$courier_id] && $sale->consignment_id != null) {
                return response()->json([
                    'status' => true,
                    'courier' => $courierName,
                    'consignment_id' => $sale->consignment_id ?? null,
                    'message' => "Sent to {$courierName}" . ($sale->consignment_id ? " (Consignment ID: {$sale->consignment_id})" : "")
                ]);
            } else {
                return response()->json(['status' => false, 'message' => $response]);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete($id)
    {
        $sale = Sale::select('id', 'store_id', 'invoice_no')->find($id);

        // Api for update data into particular store
        $store = DB::table('stores')->where('id', $sale->store_id)->first();
        if ($store) {
            $url = $store->base_url . $store->ep_order_delete;
            $data = $sale;
            $response = api_call($url, 'POST', $data);
            //dd($response);
        }
        $sale->delete();
        return back()->with('success', 'Sale Deleted Successfully');
        // if ($response->status == 200) {
        //     $sale->delete();
        //     return back()->with('success', 'Sale Deleted Successfully');
        // } elseif ($response->status == 500) {
        //     return back()->with('error', 'Something Went Wrong in API');
        // } else {
        //     return back()->with('error', $response);
        // }
    }

    public function bulkAssign(Request $request)
    {
        //dd($request->all());
        Sale::whereIn('id', explode(',', $request->bulk_assign_ids))->update([
            'assigned_to' => $request->bulk_assign
        ]);
        return back()->with('success', 'User Assigned Successfully');
    }

    public function bulkCourier(Request $request)
    {
        if ($request->filled('bulk_courier_ids') && $request->filled('bulk_courier')) {
            Sale::whereIn('id', explode(',', $request->bulk_courier_ids))->update([
                'courier_id' => $request->bulk_courier
            ]);
            return back()->with('success', 'Courier Selected Successfully for Sales');
        }
        return back()->with('error', 'Please select rows and courier');
    }

    public function cancelReasonStore(Request $request)
    {
        DB::transaction(function () use ($request) {
            $sale = Sale::find($request->id);
            if ($sale) {
                $oldStatus = $sale->status;

                // ✅ Determine cancel reason
                $reason = $request->cancel_reason === 'others_reason' ? $request->others : $request->cancel_reason;

                // ✅ Update sale status and reason
                $sale->update([
                    'status' => 3,
                    'status_reason' => $reason,
                ]);

                SaleTransaction::recordStatusChange($sale, $oldStatus, 3, Auth::user(), $reason);
            }
        });

        return back()->with('success', 'Cancel Status Updated Successfully');
    }

    public function courierExport(Request $request)
    {
        if ($request->courier_export == 1) {
            $name = 'pathao';
            $file_name = $name . '_' . date('d-M-Y-h:i:s_A') . '.csv';
        }
        return Excel::download(new CourierExport(explode(',', $request->courier_export_ids), $request->courier_export), $file_name);
    }

    public function saleTransactions($saleId)
    {
        $transactions = SaleTransaction::where('sale_id', $saleId)->orderBy('created_at', 'desc')->get();
        $invoiceId = Sale::find($saleId)->invoice_no;

        return view('backEnd.sale.partial.transactions', compact('transactions', 'invoiceId'));
    }

    public function saleTransactionDetails($transactionId)
    {
        $transaction = SaleTransaction::find($transactionId);
        $invoiceId = Sale::find($transaction->sale_id)->invoice_no;

        $data = $transaction->data;
        return view('backEnd.sale.transaction-details', compact('data', 'invoiceId', 'transaction'));
    }

    public function wholesalePaymentDetails($saleId)
    {
        $sale = Sale::where('is_wholesale', 1)->findOrFail($saleId);
        $payments = WholesalePayment::with('paymentMethod')->where('sale_id', $sale->id)->orderBy('payment_date')->orderBy('id')->get();

        return response()->json([
            'sale' => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'date' => $sale->date,
                'customer_name' => $sale->customer_name,
                'customer_phone' => $sale->customer_phone,
                'total' => (float) $sale->total,
                'paid' => (float) $sale->paid,
                'due' => (float) $sale->due,
            ],
            'payments' => $payments->map(fn ($payment) => [
                'date' => $payment->payment_date->format('d M, Y'),
                'method' => optional($payment->paymentMethod)->name ?? 'Deleted method',
                'transaction_id' => $payment->transaction_id ?: '—',
                'amount' => (float) $payment->amount,
            ]),
            'methods' => DB::table('payment_methods')->where('status', 1)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeWholesalePayment(Request $request, $saleId)
    {
        $validated = $request->validate([
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($saleId, $validated) {
            $sale = Sale::where('is_wholesale', 1)->lockForUpdate()->findOrFail($saleId);
            $amount = round((float) $validated['amount'], 2);
            $due = round((float) $sale->due, 2);
            if ($amount > $due) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Payment cannot be greater than the current due amount.',
                ]);
            }

            WholesalePayment::create([
                'sale_id' => $sale->id,
                'payment_method_id' => $validated['payment_method_id'],
                'user_id' => Auth::id(),
                'amount' => $amount,
                'transaction_id' => $validated['transaction_id'] ?? null,
                'payment_date' => now()->toDateString(),
                'note' => $validated['note'] ?? null,
            ]);

            $sale->paid = round((float) $sale->paid + $amount, 2);
            $sale->due = max(0, round((float) $sale->total - (float) $sale->paid, 2));
            if (Schema::hasColumn('sales', 'payment_status')) {
                $sale->payment_status = $sale->due <= 0 ? 1 : 2;
            }
            if (Schema::hasColumn('sales', 'is_paid')) {
                $sale->is_paid = $sale->due <= 0 ? 1 : 0;
            }
            $sale->payment_method = DB::table('payment_methods')->where('id', $validated['payment_method_id'])->value('name');
            $sale->save();
        });

        return response()->json(['message' => 'Payment recorded successfully.']);
    }
}
