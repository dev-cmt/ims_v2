<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\Store;
use App\Models\PathaoCity;
use App\Services\StockService;

class AdminController extends Controller
{
    public function index(Request $request)
    {

        $role = \Illuminate\Support\Facades\Auth::guard('web')->user();

        if($role->role_id == 4){
            return redirect()->route('sale.index');
        }

        //$today     = now()->toDateString();
        $startToday = now()->startOfDay();
        $endToday   = now()->endOfDay();
        $startYesterday = now()->subDay()->startOfDay();
        $endYesterday = now()->subDay()->endOfDay();
        $data = [];

        // ---------------- Row 1 : Today Summary ----------------
        $todaySales = DB::table('sales')->whereBetween('updated_at', [$startToday, $endToday])->where('status', 9);

        $data['todaySold'] = $todaySales->sum('sub_total');

        $data['todayPurchase'] = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.updated_at', [$startToday, $endToday])
            ->where('sales.status', 9)
            ->sum(DB::raw('sale_items.quantity * sale_items.purchase_price'));

        $data['todayExpense'] = DB::table('expenses')
            ->whereBetween('created_at', [$startToday, $endToday])
            ->sum('amount');

        $data['todayProfit'] = $data['todaySold'] - $data['todayPurchase'] - $data['todayExpense'];

        // ---------------- Row 2 : Product Summary ----------------
        $productBase = Product::whereNull('parent_id')->whereNull('combo_products');
        $data['totalProducts'] = $productBase->count();
        $data['totalProductQty'] = $productBase->get()
            ->sum(fn ($product) => StockService::getTotalStock((int) $product->id));

        $purchaseItems = DB::table('purchase_items');
        $data['totalPurchaseCost'] = $purchaseItems->sum(DB::raw('quantity * purchase_cost'));
        $data['totalSellingPrice'] = $purchaseItems->sum('total');

        // ---------------- Store Report ----------------
        $data['summaryRange'] = $request->query('summary_range') ?? now()->format('d-m-Y');
        [$summaryStart, $summaryEnd] = $this->parseDateRange($data['summaryRange']);

        $summaryCounts = DB::table('sales')->selectRaw('
                COUNT(*) AS total_count,
                SUM(CASE WHEN status = 8 THEN 1 ELSE 0 END) AS on_delivery_count,
                SUM(CASE WHEN status = 9 THEN 1 ELSE 0 END) AS delivery_count,
                SUM(CASE WHEN status = 11 THEN 1 ELSE 0 END) AS return_count,
                SUM(CASE WHEN status = 12 THEN 1 ELSE 0 END) AS return_receive_count
            ')
            ->whereBetween('updated_at', [$summaryStart, $summaryEnd])->first();

        $data['summaryCounts'] = $summaryCounts;
        $data['summaryStart'] = $summaryStart;
        $data['summaryEnd'] = $summaryEnd;

        // ---------------- Courier Summary Reports ----------------
        $data['courierRange'] = $request->query('courier_range') ?? now()->format('d-m-Y');
        [$courierStart, $courierEnd] = $this->parseDateRange($data['courierRange']);
        $data['courierStart'] = $courierStart;
        $data['courierEnd'] = $courierEnd;

        $couriers = DB::table('couriers')->where('status', 1)->get();
        $courierSummaryData = [];

        foreach ($couriers as $courier) {
            $counts = DB::table('sales')
                ->where('courier_id', $courier->id)
                ->whereBetween('updated_at', [$courierStart, $courierEnd])
                ->selectRaw('
                    COUNT(*) AS total_entries,
                    SUM(CASE WHEN status = 9 THEN 1 ELSE 0 END) AS delivery_count,
                    SUM(CASE WHEN status = 10 THEN 1 ELSE 0 END) AS partial_delivery_count,
                    SUM(CASE WHEN status = 11 THEN 1 ELSE 0 END) AS return_count,
                    SUM(CASE WHEN status = 13 THEN 1 ELSE 0 END) AS exchange_count
                ')
                ->first();

            $delivery = (int) ($counts->delivery_count ?? 0);
            $partial  = (int) ($counts->partial_delivery_count ?? 0);
            $return   = (int) ($counts->return_count ?? 0);
            $exchange = (int) ($counts->exchange_count ?? 0);

            $total = $delivery + $partial + $return + $exchange;

            $courierSummaryData[] = [
                'id'                     => $courier->id,
                'name'                   => $courier->name,
                'total_entries'          => (int) ($counts->total_entries ?? 0),
                'total_count'            => $total,
                'delivery_count'         => $delivery,
                'partial_delivery_count' => $partial,
                'return_count'           => $return,
                'exchange_count'         => $exchange,
                'delivery_percent'       => $total > 0 ? round(($delivery / $total) * 100, 1) : 0,
                'partial_percent'        => $total > 0 ? round(($partial / $total) * 100, 1) : 0,
                'return_percent'         => $total > 0 ? round(($return / $total) * 100, 1) : 0,
                'exchange_percent'       => $total > 0 ? round(($exchange / $total) * 100, 1) : 0,
            ];
        }

        $data['courierSummaryData'] = $courierSummaryData;

        // ---------------- Store Report ----------------
        $data['stores'] = Store::leftJoin('sales', function ($join) use ($startToday,$endToday) {
                $join->on('sales.store_id', '=', 'stores.id')
                    ->whereBetween('sales.created_at', [$startToday, $endToday]);
            })
            ->where('stores.status', 1)
            ->groupBy('stores.id', 'stores.name')
            ->select('stores.id', 'stores.name', DB::raw('COUNT(sales.id) as total_sales'))
            ->get();

        // ---------------- Order Source ----------------
        $data['sourceRange'] = $request->query('source_range', now()->format('d-m-Y'));
        [$sourceStart, $sourceEnd] = $this->parseDateRange($data['sourceRange']);

        $data['badgeColors'] = [
            'direct'       => 'primary',
            'incomplete'   => 'secondary',
            'whatsapp'     => 'success',
            'page'         => 'info',
            'call'         => 'warning',
            'instagram'    => 'secondary',
            'office sale'  => 'dark',
        ];

        $sourceCounts = DB::table('sales')
            ->whereBetween('created_at', [$sourceStart, $sourceEnd])
            ->groupBy('source')
            ->select('source', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'source');

        $data['sourceData'] = collect($data['badgeColors'])->map(fn() => 0)->merge($sourceCounts);
        $data['totalDeals'] = $data['sourceData']->sum();
        $data['sourceStart'] = $sourceStart;
        $data['sourceEnd'] = $sourceEnd;

        // ---------------- Hourly Orders ----------------
        $data['todayOrdersRaw'] = $this->hourlyOrders($startToday,$endToday);
        $data['yesterdayOrdersRaw'] = $this->hourlyOrders($startYesterday,$endYesterday);

        // ---------------- Today Activity ----------------
        $data['statusLabels'] = [
            0 => 'Pending', 1 => 'Confirmed', 2 => 'Hold',
            3 => 'Canceled', 4 => 'Print', 5 => 'Stock out', 6 => 'Packaged'
        ];

        $activity = DB::table('sales')
            ->whereBetween('updated_at', [$startToday, $endToday])
            ->whereIn('status', array_keys($data['statusLabels']))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $activity[0] = DB::table('sales')->where('status', 0)->count(); // pending all-time
        $data['todayActivity'] = collect($data['statusLabels'])
            ->mapWithKeys(fn ($label, $status) => [$status => $activity[$status] ?? 0]);

        // ---------------- Today Sales (by status) ----------------
        $data['todaySales'] = DB::table('sales')
            ->whereBetween('updated_at', [$startToday, $endToday])
            ->groupBy('status')
            ->pluck(DB::raw('COUNT(*)'), 'status');

        // ---------------- Sales Per City ----------------
        $data['salesPerCity'] = DB::table('sales')
            ->select('city_id', DB::raw('COUNT(*) as total'))
            ->groupBy('city_id')
            ->pluck('total', 'city_id')
            ->sortDesc();

        $data['cities'] = PathaoCity::whereIn('id', $data['salesPerCity']->keys())
            ->pluck('name', 'id');

        // ---------------- Cancel Reason ----------------
        $data['cancelRange'] = $request->query('cancel_range', now()->format('d-m-Y'));
        [$cancelStart, $cancelEnd] = $this->parseDateRange($data['cancelRange']);

        $data['cancelReasons'] = ['Number off','Did not received the call','Wrong order','Duplicate order','Fake order','Others'];

        $dbCancelReasons = DB::table('sales')
            ->where('status', 3)
            ->whereBetween('updated_at', [$cancelStart, $cancelEnd])
            ->select('status_reason', DB::raw('COUNT(*) as total'))
            ->groupBy('status_reason')
            ->pluck('total', 'status_reason');

        $data['canceledSales'] = collect(array_fill_keys($data['cancelReasons'], 0))
            ->merge($dbCancelReasons);

        $data['othersTotal'] = $data['canceledSales']
            ->filter(fn ($v, $k) => !in_array($k, $data['cancelReasons']))
            ->sum();

        $data['cancelStart'] = $cancelStart;
        $data['cancelEnd'] = $cancelEnd;

        // ---------------- Completed, Cancelled & Return Ranges (10 Products)----------------
        $data['completedRange'] = $request->query('completed_range')?? now()->startOfMonth()->format('d-m-Y') . ' - ' . now()->endOfMonth()->format('d-m-Y');
        $data['cancelledRange'] = $request->query('cancelled_range')?? now()->startOfMonth()->format('d-m-Y') . ' - ' . now()->endOfMonth()->format('d-m-Y');
        $data['returnRange']    = $request->query('return_range')?? now()->startOfMonth()->format('d-m-Y') . ' - ' . now()->endOfMonth()->format('d-m-Y');

        // Parse date ranges
        [$data['completedStart'], $data['completedEnd']] = $this->parseDateRange($data['completedRange']);
        [$data['cancelledStart'], $data['cancelledEnd']] = $this->parseDateRange($data['cancelledRange']);
        [$data['returnStart'],    $data['returnEnd']]    = $this->parseDateRange($data['returnRange']);

        $data['completedProducts'] = $this->getTopProducts(9, $data['completedStart'], $data['completedEnd']);
        $data['cancelledProducts'] = $this->getTopProducts(3, $data['cancelledStart'], $data['cancelledEnd'], 'total_cancelled');
        $data['returnProducts']    = $this->getTopProducts([11, 12], $data['returnStart'], $data['returnEnd'], 'total_return');

        return view('backEnd.dashboard', compact('data'));
    }

    // ---------------- helper function to parse range ----------------
    private function parseDateRange($range)
    {
        if (str_contains($range, ' - ')) {
            [$startRaw, $endRaw] = explode(' - ', $range);
        } else {
            $startRaw = $endRaw = $range;
        }

        try {
            $start = Carbon::createFromFormat('d-m-Y', trim($startRaw))->startOfDay();
            $end   = Carbon::createFromFormat('d-m-Y', trim($endRaw))->endOfDay();
        } catch (\Exception $e) {
            $start = now()->startOfDay();
            $end   = now()->endOfDay();
        }

        return [$start, $end];
    }

    // ---------------- helper function to get hourly orders ----------------
    private function hourlyOrders($starDate,$endDate)
    {
        return DB::table('sales')
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('COUNT(*) as total'))
            ->whereBetween('created_at', [$starDate, $endDate])
            ->groupBy('hour')
            ->pluck('total', 'hour')
            ->toArray();
    }

    // ---------------- helper function to get top products ----------------
    private function getTopProducts($status, $start, $end, $alias = 'total_sold')
    {
        $query = DB::table('products')
            ->join('sale_items', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id');

        if (is_array($status)) {
            $query->whereIn('sales.status', $status);
        } else {
            $query->where('sales.status', $status);
        }

        return $query->whereBetween('sales.created_at', [$start, $end])
            ->select('products.id','products.name', DB::raw('SUM(sale_items.quantity) as '.$alias))
            ->groupBy('products.id','products.name')
            ->orderByDesc($alias)
            ->limit(10)
            ->get();
    }


    public function scanBarcode(Request $request)
    {
        $data['sale'] = Sale::with('sale_items')->where('invoice_no', $request->invoice_id)->first();
        //dd($data['sale']);
        if ($data['sale'] == null) {//if sale not found then fetch from particular website according to invoice id prefix
            $stores_prefix = DB::table('stores')->where([['status', 1], ['invoice_prefix', substr($request->invoice_id, 0, 3)]])->first();
            if ($stores_prefix != null) {//fetch the sale/order from the store
                $url = $stores_prefix->base_url . $stores_prefix->ep_fetch_sale . '?invoice_id=' . $request->invoice_id;
                //dd($url);
                $order = api_call($url, 'GET', null);
                if ($order) {//store sale and sale items
                    if ($stores_prefix->type == 1) {//for general ecom website
                        //sorting status
                        $status = 0;
                        $orderInput = [
                            'p_id' => $order->id,
                            'store_id' => $stores_prefix->id,
                            //'customer_id' => $order->customer_id,
                            'invoice_no' => $order->invoice_id,
                            'customer_name' => $order->customer_name,
                            'customer_phone' => $order->customer_phone,
                            'customer_address' => $order->customer_address,
                            'date' => $order->order_date,
                            'shipping_cost' => $order->shipping_cost,
                            'discount' => $order->discount,
                            'sub_total' => $order->sub_total,
                            'total' => $order->total,
                            'status' => $status,
                            //'note' => $order->order_note,
                        ];

                        $sale = Sale::with('sale_items')->create($orderInput);

                        if ($order->get_products > 0) {
                            foreach ($order->get_products as $item) {
                                if ($item->attributes) {
                                    $product = ProductAttribute::where('variant_sku', $item->sku)->first();
                                    if ($product) {
                                        $sale_item = [
                                            'sale_id' => $sale->id,
                                            'product_id' => $product->product_id,
                                            'sku' => $item->sku,
                                            'quantity' => $item->qty,
                                            'unit_price' => $item->price,
                                            'attributes' => $item->attributes,
                                            'purchase_price' => $product->variant_purchase_cost,
                                        ];
                                        DB::table('sale_items')->insert($sale_item);
                                    } else {
                                        $sale->update([
                                            'error_msg' => 'Product Not Found!'
                                        ]);
                                    }
                                } else {
                                    $product = Product::where('sku', $item->sku)->first();
                                    if ($product) {
                                        $sale_item = [
                                            'sale_id' => $sale->id,
                                            'product_id' => $product->id,
                                            'sku' => $item->sku,
                                            'quantity' => $item->qty,
                                            'unit_price' => $item->price,
                                            'attributes' => $item->attributes,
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
                    } else {//for advance ecom website

                        //sorting status
                        $status = 0;

                        $orderInput = [
                            'p_id' => $order->id,
                            'store_id' => $stores_prefix->id,
                            //'customer_id' => $order->customer_id,
                            'invoice_no' => $order->order_no,
                            'customer_name' => $order->customer_name,
                            'customer_phone' => $order->customer_phone,
                            'customer_address' => $order->customer_address,
                            'date' => $order->order_date,
                            'shipping_cost' => $order->shipping_cost,
                            'discount' => $order->discount,
                            'sub_total' => $order->subtotal,
                            'total' => $order->total,
                            'status' => $status,
                            //'note' => $order->order_note,
                        ];

                        $sale = Sale::with('sale_items')->create($orderInput);

                        if ($order->get_order_items > 0) {
                            foreach ($order->get_order_items as $item) {
                                if ($item->attributes) {
                                    $product = ProductAttribute::where('variant_sku', $item->sku)->first();
                                    if ($product) {
                                        $sale_item = [
                                            'sale_id' => $sale->id,
                                            'product_id' => $product->product_id,
                                            'sku' => $item->sku,
                                            'quantity' => $item->quantity,
                                            'unit_price' => $item->unit_price,
                                            'attributes' => $item->attributes ?? null,
                                            'purchase_price' => $product->variant_purchase_cost,
                                        ];
                                        DB::table('sale_items')->insert($sale_item);
                                    } else {
                                        $sale->update([
                                            'error_msg' => 'Product Not Found!'
                                        ]);
                                    }
                                } else {
                                    $product = Product::where('sku', $item->sku)->first();
                                    if ($product) {
                                        $sale_item = [
                                            'sale_id' => $sale->id,
                                            'product_id' => $product->id,
                                            'sku' => $item->sku,
                                            'quantity' => $item->quantity,
                                            'unit_price' => $item->unit_price,
                                            'attributes' => $item->attributes ?? null,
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
                    }

                    $data['sale'] = $sale;
                    return view('backEnd.sale.show', compact('data'));
                } else {
                    return back()->with('error', 'No Sale Found!');
                }
            } else {
                return back()->with('error', 'Store Not Matched With Invoice Prefix');
            }
            //return back()->with('error','No Sale Found!');
        } else {
            return view('backEnd.sale.show', compact('data'));
        }
        //dd($data);
    }

    public function pathaoWebhook()
    {
        $json = file_get_contents('php://input');
        $object = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            die(header('HTTP/1.0 415 Unsupported Media Type'));
        }

        //for webhook integration
        if ($object['event'] == 'webhook_integration') {
            $data = [
                'status' => 'accepted',
                'message' => 'Webhook received successfully'
            ];
            return response()->json($data, 202)->header('X-Pathao-Merchant-Webhook-Integration-Secret', 'f3992ecc-59da-4cbe-a049-a13da2018d51');
        }

        //file_put_contents(base_path('callback.txt'), $object);

        $pathao_store_id = DB::table('stores')->where('pathao_store_id', $object['store_id'])->select('id', 'pathao_store_id', 'status', 'ep_order_status', 'base_url')->first();
        if ($pathao_store_id && $pathao_store_id->pathao_store_id) { //if found store id
            if ($object['event'] == 'order.created') {
                DB::table('sales')->where([['invoice_no', $object['merchant_order_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => 'Order Created',
                    'consignment_id' => $object['consignment_id'],
                    //'status' => 7,
                    'courier_api_response' => null,
                ]);

                //call api for update data into particular store
                if ($pathao_store_id->status == 1) {
                    $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=7' . '&invoice_no=' . $object['merchant_order_id'];
                    //dd($url);
                    $response = api_call($url, 'GET', null);
                    //dd($response);
                }

            } elseif ($object['event'] == 'order.updated') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-requested') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.assigned-for-pickup') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.picked') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-failed') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-cancelled') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.at-the-sorting-hub') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.in-transit') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.received-at-last-mile-hub') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.assigned-for-delivery') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);
            } elseif ($object['event'] == 'order.delivered') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'status' => 9,
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                ]);

                //call api for update data into particular store
                // if ($pathao_store_id->status == 1) {
                //     $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=9' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.partial-delivery') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                    'status' => 10,
                ]);

                //call api for update data into particular store
                // if ($pathao_store_id->status == 1) {
                //     $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=10' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.returned') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'status' => 11,
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                //call api for update data into particular store
                // if ($pathao_store_id->status == 1) {
                //     $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=11' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.delivery-failed') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.on-hold') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.paid') {
                $order_id = DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => $object['invoice_id'],
                    // 'payment_status' => 2,
                ]);
            } elseif ($object['event'] == 'order.paid-return') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                    'status' => 11,
                ]);

                //call api for update data into particular store
                // if ($pathao_store_id->status == 1) {
                //     $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=11' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.exchanged') {
                DB::table('sales')->where([['consignment_id', $object['consignment_id']], ['store_id', $pathao_store_id->id]])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                    'status' => 13,
                ]);

                //call api for update data into particular store
                // if ($pathao_store_id->status == 1) {
                //     $url = $pathao_store_id->base_url . $pathao_store_id->ep_order_status . '?status=13' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            }
        }
        return response()->json()->header('X-Pathao-Merchant-Webhook-Integration-Secret', 'f3992ecc-59da-4cbe-a049-a13da2018d51');
    }

    public function steadfastWebhook()
    {
        $json = file_get_contents('php://input');
        $object = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            die(header('HTTP/1.0 415 Unsupported Media Type'));
        }

        if ($object['notification_type'] == 'delivery_status') {//update sale statuses
            $sale = Sale::where([['consignment_id', $object['consignment_id']], ['invoice_no', $object['invoice']]])->first();
            if ($sale) {
                $store = DB::table('stores')->where('id', $sale->store_id)->select('id', 'base_url', 'ep_order_status', 'status', 'is_steadfast_active')->first();
                if ($object['status'] == 'delivered') {

                    $delivery_charge = array_key_exists('delivery_charge', $object) ?? $object['delivery_charge'];
                    $cod_amount = array_key_exists('cod_amount', $object) ?? $object['cod_amount'];

                    $sale->update([
                        'status' => 9,
                        'courier_status' => array_key_exists('status', $object) ? $object['status'] : null,
                        'courier_status_reason' => array_key_exists('tracking_message', $object) ?? $object['tracking_message'],
                        //-- Process COD and Delivery Charges
                        'c_target_amount'         => $cod_amount,
                        'c_delivery_charge'       => $delivery_charge, // Optional
                        'c_cod_charge'            => 0,
                        'c_discount'              => 0,
                        'c_delivery_fee'          => $delivery_charge,
                        'c_collected_amount'      => $cod_amount,
                        'c_paid_amount'           => $cod_amount - $delivery_charge,
                        'payment_status'          => 1,
                        'courier_settlement_done' => 1,
                        'courier_settled_at'      => now(),
                    ]);
                } elseif ($object['status'] == 'partial_delivered') {
                    $sale->update([
                        'courier_status' => array_key_exists('status', $object) ? $object['status'] : null,
                        'status' => 10,
                        'courier_status_reason' => array_key_exists('tracking_message', $object) ?? $object['tracking_message'],
                    ]);
                } elseif ($object['status'] == 'cancelled') {
                    $sale->update([
                        'courier_status' => array_key_exists('status', $object) ? $object['status'] : null,
                        'status' => 11,
                        'courier_status_reason' => array_key_exists('tracking_message', $object) ?? $object['tracking_message'],
                    ]);
                }
            }

        }


        if ($object['notification_type'] == 'tracking_update') {//parcel tracking status update
            $sale = Sale::where([['consignment_id', $object['consignment_id']], ['invoice_no', $object['invoice']]])->first();
            if ($sale) {
                $sale->update([
                    'courier_status' => array_key_exists('tracking_message', $object) ? $object['tracking_message'] : null,
                ]);
            }

        }

    }

    public function carryBeeWebhook(Request $request)
    {
        $json = file_get_contents('php://input');
        //file_put_contents(base_path('callback.txt'), $json);
        $object = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            die(header('HTTP/1.0 415 Unsupported Media Type'));
        }

        //for webhook integration
        if ($object['event'] == 'webhook.integration') {
            $data = [
                'status' => 'accepted',
                'message' => 'Webhook received successfully'
            ];
            return response()->json($data, 202)->header('X-CB-Webhook-Integration-Header', '40489fe0-9386-4fc9-8e92-2b2fcb9d451c');
        }

        $sale = Sale::where([['consignment_id', $object['consignment_id']], ['invoice_no', $object['merchant_order_id']]])->first();
        if ($sale) {
            $store = DB::table('stores')->where('id', $sale->store_id)->select('id', 'base_url', 'ep_order_status', 'status', 'carrybee_is_active')->first();

            if ($object['event'] == 'order.updated') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-requested') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.assigned-for-pickup') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.picked') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-failed') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.pickup-cancelled') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.at-the-sorting-hub') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.on-the-way-to-central-warehouse') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.at-central-warehouse') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.in-transit') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.received-at-last-mile-hub') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.assigned-for-delivery') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.delivery-on-hold') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.delivered') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'status' => 9,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                //call api for update data into particular store
                // if ($store->status == 1) {
                //     $url = $store->base_url . $store->ep_order_status . '?status=9' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.partial-delivery') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'status' => 10,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                //call api for update data into particular store
                // if ($store->status == 1) {
                //     $url = $store->base_url . $store->ep_order_status . '?status=10' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.delivery-failed') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.returned') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'status' => 11,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                // if ($store->status == 1) {
                //     $url = $store->base_url . $store->ep_order_status . '?status=11' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.paid-return') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'status' => 11,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                // if ($store->status == 1) {
                //     $url = $store->base_url . $store->ep_order_status . '?status=11' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.exchange') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'status' => 13,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);

                // if ($store->status == 1) {
                //     $url = $store->base_url . $store->ep_order_status . '?status=13' . '&invoice_no=' . $object['merchant_order_id'];
                //     //dd($url);
                //     $response = api_call($url, 'GET', null);
                //     //dd($response);
                // }
            } elseif ($object['event'] == 'order.paid') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.returned-at-sorting') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            } elseif ($object['event'] == 'order.returned-to-merchant') {
                DB::table('sales')->where('consignment_id', $object['consignment_id'])->update([
                    'courier_status' => array_key_exists('order_status', $object) ? $object['order_status'] : null,
                    'courier_status_reason' => array_key_exists('reason', $object) ? $object['reason'] : null,
                ]);
            }
        }

        //62gb0TjPkKaNsbF9MNWZoR7
        return response()->json()
            ->header('X-BEE-Signature', 'qts6wiriqasgd')
            ->header('Accept', 'application/json')
            ->header('Content-Type', 'application/json')
            ->header('Content-Length', 185);
    }

    public function seventonWebhook(Request $request)
    {
        // 1. Core verification variables using raw PHP methods
        $payload = file_get_contents('php://input');
        //return response()->json('ok');

        try {
            // 2. Raw payload parse & safely extract data
            $object = json_decode($payload, true);

            // Log::info('7ton' . json_encode($object));

            $parcelId     = $object['parcel_id'] ?? null;
            $trackingCode = $object['trackingCode'] ?? null;
            $status       = $object['status'] ?? null;

            // 3. Match the order/sale in your database using parcel id or tracking code
            $sale = Sale::where('consignment_id', $parcelId)->orWhere('consignment_id', $trackingCode)->first();
            if ($sale) {
                if ($status == 'pending') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'picked') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'delivered') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'status' => 9, // Assuming 9 represents 'delivered'
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'cancelled') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'return-pending') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'hold') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'return-to-merchant') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'partial-delivery') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'send-to-warehouse') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'in-transit') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'at-delivery-hub') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'central-hub-received') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'warehouse-received') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'sent-to-destination-hub') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'local-hub-received') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'sent-to-central-hub') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'delivery-hub-received') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'return-received-at-central-hub') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'return-received-at-warehouse') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                } elseif ($status == 'vehicle-assign') {
                    $sale->update([
                        'courier_status' => $status,
                        'courier_status_reason' => $status,
                        'updated_at'     => now()
                    ]);
                }

                Log::info("7tonexpress webhook success for Parcel: {$parcelId} - Status: {$status}");
                return response()->json(['message' => 'Success'], 200);
            }

            // Order na paoya geleo 200 return korai safe jate endpoint spam na hoy
            return response()->json(['message' => 'Order not found in system'], 200);

        } catch (\Exception $e) {
            Log::error("7tonexpress error: " . $e->getMessage());
            return response()->json(['error' => 'Server Error'], 500);
        }
    }

    public function fraudCheck(Request $request, $id)
    {
        $order = Sale::select('id', 'status', 'customer_phone', 'customer_activity')->find($id);
        $phone = ltrim($order->customer_phone, '+88');

        if (strlen($phone) != 11) {
            return back()->with('warning', 'Phone number is not 11 digits');
        }

        // Call the API
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => env('FROODLY_URL') . '/api/check-courier',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode([
                'phone' => $phone, // use actual phone
            ]),
            CURLOPT_HTTPHEADER => [
                'X-API-TOKEN: ' . env('FROODLY_TOKEN'),
                'Content-Type: application/json'
            ],
        ]);

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            return back()->with('error', 'cURL Error: ' . curl_error($curl));
        }

        curl_close($curl);

        $response = json_decode($response, true);
        if($response['status'] == false || $response === null){
            return back()->with('error', $response['message']);
        }

        $summaries = $response['data']['Summaries'];

        // Prepare courier data safely
        $couriers = ['SteadFast', 'Redx', 'Pathao', 'Paperfly'];
        $data = [
            'total' => 0,
            'total_delivered' => 0,
            'total_returned' => 0
        ];

        foreach ($couriers as $c) {
            $total = $summaries[$c]['total'] ?? 0;
            $delivered = $summaries[$c]['success'] ?? 0;
            $returned = $summaries[$c]['cancel'] ?? 0;

            $data['total'] += $total;
            $data['total_delivered'] += $delivered;
            $data['total_returned'] += $returned;

            $data[$c] = [
                'delivered' => $delivered,
                'returned' => $returned
            ];
        }

        // Update order
        $order->update(['customer_activity' => json_encode($data)]);

        return back()->with('success', 'Activity Updated Successfully');
    }
}
