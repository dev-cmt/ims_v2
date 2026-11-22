<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportEmployeeStatusSourceExport;
use App\Exports\ReportParcelHandoverExport;
use App\Exports\ReportProductWiseSalesExport;
use App\Exports\ReportReturnReceivedExport;
use App\Http\Controllers\Controller;
use App\Models\Damage;
use App\Models\Expense;
use App\Models\ParcelHandover;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Sale;
use Carbon\Carbon;
use App\Models\Courier;
use App\Models\Category;
use App\Models\StockMovement;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Pagination\LengthAwarePaginator;

class ReportController extends Controller
{
    public function profitLossReport(Request $request)
    {
        //dd($request->all());
        $profitLoss = [];
        $expense = [];
        $damage = [];
        if ($request->filled(['start_date', 'end_date'])) {
            $startDate = Carbon::parse($request->start_date)->toDateString();
            $endDate = Carbon::parse($request->end_date)->toDateString();

            $profitLoss = Sale::withCount(['sale_items as purchase_cost' => function ($query) {
                $query->select(DB::raw('sum(purchase_price * quantity)'));
            }])->whereBetween('date', [$startDate, $endDate])->orderBy('id', 'desc')->get()->map(function ($item) {
                $item->month = Carbon::parse($item->date)->format('Y-m');
                return $item;
            })->where('status', 3)->groupBy('month');

            $expense = Expense::whereBetween('date', [$startDate, $endDate])->get()->map(function ($item) {
                $item->month = Carbon::parse($item->date)->format('Y-m');
                return $item;
            })->groupBy('month');

            $damage = Damage::whereBetween('date', [$startDate, $endDate])->get()->map(function ($item) {
                $item->month = Carbon::parse($item->date)->format('Y-m');
                return $item;
            })->groupBy('month');

            foreach ($profitLoss as $key => $i) {
                if (array_key_exists($key, $expense->toArray())) {
                    $i->expense = $expense[$key]->sum('amount');
                } else {
                    $i->expense = 0;
                }
                if (array_key_exists($key, $damage->toArray())) {
                    $i->damage = $damage[$key]->sum('amount');
                } else {
                    $i->damage = 0;
                }
            }
        }
        return view('backEnd.report.profit_loss_report', compact('profitLoss', 'expense', 'damage'));
    }

    public function stockReport(Request $request)
    {
        // Only products that have been purchased (exist in purchase_items)
        $purchasedProductQuery = Product::whereNull('parent_id')
            ->whereNull('combo_products')
            ->where(function ($q) {
                $q->whereIn('id', function ($subQuery) {
                    $subQuery->select('product_id')
                        ->from('purchase_items')
                        ->whereNotNull('product_id');
                })->orWhereHas('children.purchaseItems');
            });

        $data['products'] = (clone $purchasedProductQuery)->orderBy('name')->pluck('name', 'id');
        $data['categories'] = Category::where('status', 1)->orderBy('name')->get();

        $query = Product::with(['get_product_attributes'])
            ->whereNull('parent_id')
            ->whereNull('combo_products')
            ->where(function ($q) {
                $q->whereIn('id', function ($subQuery) {
                    $subQuery->select('product_id')
                        ->from('purchase_items')
                        ->whereNotNull('product_id');
                })->orWhereHas('children.purchaseItems');
            });

        if ($request->filled('product_id')) {
            $query->where('id', $request->product_id);
        }
        if ($request->filled('category_id')) {
            $catId = (int) $request->category_id;
            $query->whereRaw("JSON_CONTAINS(category_ids, ?)", [json_encode($catId)]);
        }
        $products = $query->orderBy('id', 'desc')->get();
        $products->each(function ($product) {
            $product->available_stock = \App\Services\StockService::getTotalStock((int) $product->id);
            $product->get_product_attributes->each(function ($variant) {
                $variant->available_stock = \App\Services\StockService::getAvailableStock(
                    (int) $variant->product_id,
                    $variant->variant_sku,
                    null,
                    $variant->variant_code
                );
            });
        });

        if ($request->filled('stock_status')) {
            $inStock = $request->input('stock_status') === '1';
            $products = $products->filter(function ($product) use ($inStock) {
                return $inStock
                    ? $product->available_stock > 0
                    : $product->available_stock <= 0;
            })->values();
        }

        if ($request->input('sort_stock') === 'high_to_low') {
            $products = $products->sortByDesc('available_stock')->values();
        } elseif ($request->input('sort_stock') === 'low_to_high') {
            $products = $products->sortBy('available_stock')->values();
        }

        $perPage = 25;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $productsList = new LengthAwarePaginator(
            $products->forPage($currentPage, $perPage)->values(),
            $products->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $data['stocks'] = $productsList;

        $productIds = $productsList->pluck('id')->toArray();
        $childProducts = Product::whereIn('parent_id', $productIds)->get(['id', 'parent_id']);
        $movementProductIds = array_merge($productIds, $childProducts->pluck('id')->all());

        $movements = DB::table('stock_movements')
            ->whereIn('product_id', $movementProductIds)
            ->select(
                'product_id',
                DB::raw("SUM(CASE WHEN type = 0 THEN quantity ELSE 0 END) as purchases"),
                DB::raw("SUM(CASE WHEN type = 1 THEN quantity ELSE 0 END) as sales"),
                DB::raw("SUM(CASE WHEN type = 2 THEN quantity ELSE 0 END) as customer_returns"),
                DB::raw("SUM(CASE WHEN type = 3 THEN quantity ELSE 0 END) as supplier_returns"),
                DB::raw("SUM(CASE WHEN type = 4 THEN quantity ELSE 0 END) as adjustments")
            )
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $data['movements'] = $productsList->mapWithKeys(function ($product) use ($movements, $childProducts) {
            $ids = array_merge(
                [$product->id],
                $childProducts->where('parent_id', $product->id)->pluck('id')->all()
            );
            $summary = [
                'purchases' => 0,
                'sales' => 0,
                'customer_returns' => 0,
                'supplier_returns' => 0,
                'adjustments' => 0,
            ];
            foreach ($ids as $id) {
                $movement = $movements->get($id);
                if (!$movement) {
                    continue;
                }
                foreach ($summary as $key => $value) {
                    $summary[$key] += (int) $movement->{$key};
                }
            }

            return [$product->id => (object) $summary];
        });

        // Calculate Summary Cards metrics across purchased products
        $allPurchasedProducts = Product::with(['get_product_attributes'])
            ->whereNull('parent_id')
            ->whereNull('combo_products')
            ->where(function ($q) {
                $q->whereIn('id', function ($subQuery) {
                    $subQuery->select('product_id')
                        ->from('purchase_items')
                        ->whereNotNull('product_id');
                })->orWhereHas('children.purchaseItems');
            })
            ->get();

        $data['totalProducts']  = $allPurchasedProducts->count();
        $allPurchasedProducts->each(function ($product) {
            $product->available_stock = \App\Services\StockService::getTotalStock((int) $product->id);
            $product->get_product_attributes->each(function ($variant) {
                $variant->available_stock = \App\Services\StockService::getAvailableStock(
                    (int) $variant->product_id,
                    $variant->variant_sku,
                    null,
                    $variant->variant_code
                );
            });
        });
        $data['totalStockQty']  = $allPurchasedProducts->sum('available_stock');

        $totalPurchaseCost = 0;
        $totalSaleValue    = 0;

        foreach ($allPurchasedProducts as $p) {
            if ($p->has_variant == 1 && $p->get_product_attributes->count() > 0) {
                foreach ($p->get_product_attributes as $attr) {
                    $totalPurchaseCost += ($attr->variant_purchase_cost ?: $p->product_cost) * $attr->available_stock;
                    $totalSaleValue    += ($attr->variant_price ?: ($p->sale_price ?: $p->regular_price)) * $attr->available_stock;
                }
            } else {
                $totalPurchaseCost += ($p->product_cost ?: 0) * $p->available_stock;
                $totalSaleValue    += (($p->sale_price ?: $p->regular_price) ?: 0) * $p->available_stock;
            }
        }

        $data['totalPurchaseCost'] = $totalPurchaseCost;
        $data['totalSaleValue']    = $totalSaleValue;

        $data['settings'] = DB::table('settings')->where('id', 1)->first();
        return view('backEnd.report.stock', compact('data', 'productsList'));
    }


    public function returnReceived(Request $request)
    {
        $data = SaleReturn::query()->whereIn('sale_returns.refund_status', [ SaleReturn::STATUS_COMPLETED, SaleReturn::STATUS_CLEARED]);

        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date   = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date   = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }

            $data->whereBetween('created_at', [$start_date, $end_date]);
        } else {
            $data->whereDate('created_at', Carbon::today());
        }

        $courier_id = $request->input('courier');

        if ($courier_id) {
            $data->whereHas('get_sale', function ($q) use ($courier_id) {
                $q->where('courier_id', $courier_id);
            });
        }

        $data = $data->with('get_sale')->paginate(50);
        $data->appends([
            'date_range' => $request->input('date_range'),
            'courier' => $request->input('courier')
        ]);

        $couriers = DB::table('couriers')->pluck('name', 'id');
        return view('backEnd.report.return_received_report', compact('data', 'couriers'));
    }

    public function returnReceivedPrint(Request $request)
    {
        $courierId = $request->courier;
        $dateRange = $request->date_range;

        $startDate = null;
        $endDate = null;
        if ($dateRange) {
            $dates = explode(' to ', $dateRange);

            if (count($dates) === 2) {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } elseif (count($dates) === 1) {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
        }

        $return_receiveds_query = SaleReturn::query()
            ->whereIn('sale_returns.refund_status', [ SaleReturn::STATUS_COMPLETED, SaleReturn::STATUS_CLEARED])
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->join('couriers', 'couriers.id', '=', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('sale_returns.created_at', [$startDate, $endDate]);
            })
            ->select('sale_returns.created_at', 'sales.courier_id', 'couriers.name', 'sales.id as sale_id');

        $return_receiveds = $return_receiveds_query->get();

        if ($return_receiveds->isEmpty()) {
            $couriers = Courier::pluck('name', 'id')->toArray();
            $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

            return view('backEnd.sale_return.print', [
                'sale_items' => collect(),
                'courier_data' => collect(),
                'couriers' => $couriers,
                'courier_name' => $courier_name,
                'max_date' => null,
                'min_date' => null,
                'dateRange' => $dateRange
            ]);
        }

        $courier_data = $return_receiveds->groupBy('courier_id')->map(fn($group) => $group->count());

        $sale_ids = $return_receiveds->pluck('sale_id');

        $sale_items_query = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereIn('sale_items.sale_id', $sale_ids)
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->with('get_product:id,name')
            ->select(
                'sale_items.product_id',
                'sales.courier_id',
                DB::raw('SUM(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price')
            )
            ->groupBy('sale_items.product_id', 'sales.courier_id');

        $sale_items = $sale_items_query->get()->groupBy('product_id');

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        $max_date = $return_receiveds->max('created_at');
        $min_date = $return_receiveds->min('created_at');

        return view('backEnd.sale_return.print', compact(
            'courier_data', 'sale_items', 'couriers', 'courier_name', 'max_date', 'min_date', 'dateRange'
        ));
    }

    public function returnReceivedPrint2(Request $request)
    {
        $courierId = $request->courier;
        $dateRange = $request->date_range;

        $startDate = null;
        $endDate = null;
        if ($dateRange) {
            $dates = explode(' to ', $dateRange);

            if (count($dates) === 2) {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } elseif (count($dates) === 1) {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
        }

        $return_receiveds_query = SaleReturn::query()
            ->whereIn('sale_returns.refund_status', [ SaleReturn::STATUS_COMPLETED, SaleReturn::STATUS_CLEARED])
            ->join('sales', 'sale_returns.sale_id', '=', 'sales.id')
            ->join('couriers', 'sales.courier_id', '=', 'couriers.id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('sale_returns.created_at', [$startDate, $endDate]);
            })
            ->select(
                'sale_returns.*',
                'sales.id as sale_id',
                'sales.courier_id',
                'couriers.name as courier_name',
                'sale_returns.created_at'
            );

        $return_receiveds = $return_receiveds_query->get();

        if ($return_receiveds->isEmpty()) {
            $couriers = Courier::pluck('name', 'id')->toArray();
            $courier_name = $courierId ? ($couriers[$courierId] ?? '') : 'All Couriers';

            return view('backEnd.sale_return.print2', [
                'sale_items_combined' => collect(),
                'courier_data' => collect(),
                'couriers' => $couriers,
                'courier_name' => $courier_name,
                'max_date' => null,
                'min_date' => null,
                'dateRange' => $dateRange
            ]);
        }

        $courier_data = $return_receiveds->groupBy('courier_id')->map(fn($group) => $group->count());

        $sale_ids = $return_receiveds->pluck('sale_id');

        $sale_items_query = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('products as parent', 'parent.id', '=', 'products.parent_id')
            ->join('couriers', 'couriers.id', '=', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->whereIn('sale_items.sale_id', $sale_ids)
            ->select(
                'sale_items.product_id',
                'products.name as product_name',
                'products.parent_id',
                'parent.name as parent_name',
                'products.combo_products',
                'sale_items.quantity as raw_quantity',
                DB::raw('(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as quantity'),
                'sale_items.unit_price',
                'sales.courier_id',
                'couriers.name as courier_name'
            );

        $sale_items = $sale_items_query->get();

        $final_items = collect();
        $skipComboProducts = [];

        foreach ($sale_items as $item) {
            $displayName = $item->parent_name ?? $item->product_name;
            $displayId = $item->parent_id ?? $item->product_id;

            if (!empty($item->combo_products)) {
                $skipComboProducts[] = $item->product_id;
                $combo_ids = json_decode($item->combo_products, true);

                if (is_array($combo_ids) && count($combo_ids)) {
                    $combo_products = Product::whereIn('id', $combo_ids)->get(['id', 'parent_id', 'name', 'sale_price', 'stock_out']);

                    foreach ($combo_products as $combo) {
                        $comboStockOut = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                        $cQty = (int)($item->raw_quantity ?? $item->quantity) * $comboStockOut;

                        $final_items->push([
                            'product_id' => $combo->parent_id ?? $combo->id,
                            'product_name' => $combo->name,
                            'quantity' => $cQty,
                            'unit_price' => $combo->sale_price ?? 0,
                            'courier_id' => $item->courier_id,
                            'courier_name' => $item->courier_name
                        ]);
                    }
                }
            } else {
                $final_items->push([
                    'product_id' => $displayId,
                    'product_name' => $displayName,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'courier_id' => $item->courier_id,
                    'courier_name' => $item->courier_name
                ]);
            }
        }

        $final_items = $final_items->filter(function ($item) use ($skipComboProducts) {
            return !in_array($item['product_id'], $skipComboProducts);
        });

        $sale_items_combined = $final_items->groupBy('product_id')->map(function ($items) {
            return [
                'product_name' => $items->first()['product_name'],
                'rows' => $items,
                'total_quantity' => $items->sum('quantity'),
            ];
        });

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        return view('backEnd.sale_return.print2', [
            'sale_items_combined' => $sale_items_combined,
            'courier_data' => $courier_data,
            'couriers' => $couriers,
            'courier_name' => $courier_name,
            'max_date' => $return_receiveds->max('created_at'),
            'min_date' => $return_receiveds->min('created_at'),
            'dateRange' => $dateRange
        ]);
    }

    public function returnReceivedExport(Request $request)
    {
        $date_range = $request->input('date_range');
        $courier = $request->input('courier');
        $name = 'report_return_received';
        $sanitizedDate = $date_range ? str_replace(' ', '_', $date_range) : date('d-m-Y');
        $file_name = $name . '_' . $sanitizedDate . '.xlsx';

        return Excel::download(new ReportReturnReceivedExport($date_range, $courier), $file_name);
    }

    public function parcelHandover(Request $request)
    {
        $data = ParcelHandover::query();
        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }

            $data->whereBetween('created_at', [$start_date, $end_date]);
        } else {
            $data->where('created_at', Carbon::today());
        }

        $courier_id = $request->input('courier');

        if ($request->input('courier')) {
            $data->whereHas('get_sale', function ($q) use ($courier_id) {
                $q->where('courier_id', $courier_id);
            });
        }

        $data = $data->with('get_sale')->paginate(50);
        $data->appends([
            'date_range' => $request->input('date_range'),
            'courier' => $request->input('courier')
        ]);
        //dd($data);
        $couriers = DB::table('couriers')->pluck('name', 'id');
        return view('backEnd.report.parcel_handover_report', compact('data', 'couriers'));
    }


    public function parcelHandoverPrint(Request $request)
    {
        $courierId = $request->courier;
        $dateRange = $request->date_range;

        // 1. Handle Date Range
        $startDate = null;
        $endDate = null;
        if ($dateRange) {
            $dates = explode(' to ', $dateRange);

            if (count($dates) === 2) {
                // Case 1: Full Date Range (e.g., "2025-12-14 to 2025-12-15")
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } elseif (count($dates) === 1) {
                // Case 2: Single Date (e.g., "2025-12-14") - Filter day start to day end
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
        }

        $parcel_handovers_query = ParcelHandover::query()
            ->join('sales', 'sales.id', 'parcel_handovers.sale_id')
            ->join('couriers', 'couriers.id', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            // ->where('parcel_handovers.is_temp', 1)
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                // Apply date filtering
                $q->whereBetween('parcel_handovers.created_at', [$startDate, $endDate]);
            })
            ->select('parcel_handovers.created_at', 'sales.courier_id', 'couriers.name');

        $parcel_handovers = $parcel_handovers_query->get();

        // Count of parcels grouped by courier
        $courier_data = $parcel_handovers->groupBy('courier_id')->map(fn($group) => $group->count());

        // Products details query (grouped by product and courier)
        $sale_items_query = SaleItem::query()
            ->join('sales', 'sales.id', 'sale_items.sale_id')
            ->join('parcel_handovers', 'parcel_handovers.sale_id', 'sales.id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            // ->where('parcel_handovers.is_temp', 1)
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                // Apply the same date filtering here
                $q->whereBetween('parcel_handovers.created_at', [$startDate, $endDate]);
            })
            ->with('get_product:id,name')
            ->select(
                'sale_items.product_id',
                'sales.courier_id',
                DB::raw('SUM(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price')
            )
            ->groupBy('sale_items.product_id', 'sales.courier_id');

        $sale_items = $sale_items_query->get()->groupBy('product_id');

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        $max_date = $parcel_handovers->max('created_at');
        $min_date = $parcel_handovers->min('created_at');

        return view('backEnd.parcel_handover.print', compact(
            'courier_data', 'sale_items', 'couriers', 'courier_name', 'max_date', 'min_date', 'dateRange'
        ));
    }

    public function parcelHandoverPrint2(Request $request)
    {
        $courierId = $request->courier;
        $dateRange = $request->date_range;

        // 1. Handle Date Range
        $startDate = null;
        $endDate = null;
        if ($dateRange) {
            $dates = explode(' to ', $dateRange);

            if (count($dates) === 2) {
                // Case 1: Full Date Range (e.g., "2025-12-14 to 2025-12-15")
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } elseif (count($dates) === 1) {
                // Case 2: Single Date (e.g., "2025-12-14") - Filter day start to day end
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
        }

        // --- Fetch Parcel Handovers with courier info ---
        $parcel_handovers_query = ParcelHandover::query()
            ->join('sales', 'parcel_handovers.sale_id', '=', 'sales.id')
            ->join('couriers', 'sales.courier_id', '=', 'couriers.id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            // ->where('parcel_handovers.is_temp', 1)
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                // FIX: Apply date filtering to ParcelHandover created_at
                $q->whereBetween('parcel_handovers.created_at', [$startDate, $endDate]);
            })
            ->select(
                'parcel_handovers.*',
                'sales.id as sale_id',
                'sales.courier_id',
                'couriers.name as courier_name',
                'parcel_handovers.created_at' // Ensure created_at is selected for max/min date calculation
            );

        $parcel_handovers = $parcel_handovers_query->get();

        if ($parcel_handovers->isEmpty()) {
            $couriers = Courier::pluck('name', 'id')->toArray();
            $courier_name = $courierId ? ($couriers[$courierId] ?? '') : 'All Couriers';

            return view('backEnd.parcel_handover.print2', [
                'sale_items_combined' => collect(),
                'courier_data' => collect(),
                'couriers' => $couriers,
                'courier_name' => $courier_name,
                'max_date' => null,
                'min_date' => null,
                'dateRange' => $dateRange // Pass back the date range for display purposes
            ]);
        }

        // Group parcels by courier
        $courier_data = $parcel_handovers->groupBy('courier_id')->map(fn($group) => $group->count());

        // --- Fetch Sale Items with product info including parent ---
        $sale_ids = $parcel_handovers->pluck('sale_id');

        $sale_items_query = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('products as parent', 'parent.id', '=', 'products.parent_id')
            ->join('couriers', 'couriers.id', '=', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            // Filter by the sale IDs found in the date range
            ->whereIn('sale_items.sale_id', $sale_ids)
            ->select(
                'sale_items.product_id',
                'products.name as product_name',
                'products.parent_id',
                'parent.name as parent_name',
                'products.combo_products',
                'sale_items.quantity as raw_quantity',
                DB::raw('(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as quantity'),
                'sale_items.unit_price',
                'sales.courier_id',
                'couriers.name as courier_name'
            );

        $sale_items = $sale_items_query->get();

        $final_items = collect();
        $skipComboProducts = [];

        // --- Process Sale Items for Combos/Variants ---
        foreach ($sale_items as $item) {
            $displayName = $item->parent_name ?? $item->product_name;
            $displayId = $item->parent_id ?? $item->product_id;

            if (!empty($item->combo_products)) {
                // If main product has combo_products, skip it later and include its components
                $skipComboProducts[] = $item->product_id;

                $combo_ids = json_decode($item->combo_products, true);

                if (is_array($combo_ids) && count($combo_ids)) {
                    // Use Eloquent Product model here
                    $combo_products = Product::whereIn('id', $combo_ids)->get(['id', 'parent_id', 'name', 'sale_price', 'stock_out']);

                    foreach ($combo_products as $combo) {
                        $comboStockOut = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                        $cQty = (int)($item->raw_quantity ?? $item->quantity) * $comboStockOut;

                        $final_items->push([
                            'product_id' => $combo->parent_id ?? $combo->id,
                            'product_name' => $combo->name,
                            'quantity' => $cQty,
                            'unit_price' => $combo->sale_price ?? 0,
                            'courier_id' => $item->courier_id,
                            'courier_name' => $item->courier_name
                        ]);
                    }
                }
            } else {
                // Include main product (or variant displayed by its parent name)
                $final_items->push([
                    'product_id' => $displayId,
                    'product_name' => $displayName,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'courier_id' => $item->courier_id,
                    'courier_name' => $item->courier_name
                ]);
            }
        }

        // Remove main products that were replaced by their combo components
        $final_items = $final_items->filter(function ($item) use ($skipComboProducts) {
            return !in_array($item['product_id'], $skipComboProducts);
        });

        // Group items by product_id for display
        $sale_items_combined = $final_items->groupBy('product_id')->map(function ($items) {
            return [
                'product_name' => $items->first()['product_name'],
                'rows' => $items,
                'total_quantity' => $items->sum('quantity'),
            ];
        });

        // Fetch all couriers
        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        return view('backEnd.parcel_handover.print2', [
            'sale_items_combined' => $sale_items_combined,
            'courier_data' => $courier_data,
            'couriers' => $couriers,
            'courier_name' => $courier_name,
            'max_date' => $parcel_handovers->max('created_at'),
            'min_date' => $parcel_handovers->min('created_at'),
            'dateRange' => $dateRange
        ]);
    }

    public function parcelHandoverExport(Request $request)
    {
        $date_range = $request->input('date_range');
        $courier = $request->input('courier');
        $name = 'report_parcel_handover';
        $sanitizedDate = $date_range ? str_replace(' ', '_', $date_range) : date('d-m-Y');
        $file_name = $name . '_' . $sanitizedDate . '.xlsx';

        return Excel::download(new ReportParcelHandoverExport($date_range, $courier), $file_name);
    }

    public function parcelHandoverSales(Request $request)
    {
        $dateRange = $request->date_range;
        // Date range
        $startDate = null;
        $endDate   = null;

        if ($request->is_temp == null && $dateRange) {

            $dates = explode(' to ', $dateRange);

            if (count($dates) === 2) {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } else {
                $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $endDate   = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
        }

        $sales = ParcelHandover::with('sales')
            ->when($request->filled('is_temp'), function ($q) use ($request) {
                $q->where('is_temp', $request->is_temp);
            })
            // Date filter
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->latest()
            ->get();

        return view('backEnd.report.sales_handover_report', compact('sales', 'dateRange'));
    }

    public function supplierReport(Request $request)
    {
        $data['suppliers'] = DB::table('suppliers')->pluck('name', 'id');
        $data['settings'] = DB::table('settings')->where('id', 1)->first();
        if ($request->supplier_id) {
            $data['suppliers_due'] = Supplier::where('id', $request->supplier_id)->orderBy('id', 'desc')->get();
        } else {
            $data['suppliers_due'] = Supplier::orderBy('id', 'desc')->get();
        }
        return view('backEnd.report.supplier_report', compact('data'));
    }

    public function productWiseOrderStatus(Request $request)
    {
        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }
        //dd($start_date,$end_date);
        $products = DB::table('sale_items')
            ->join('sales', 'sales.id', 'sale_items.sale_id')
            ->orderBy('product_id')
            ->whereBetween('sales.created_at', [$start_date, $end_date])
            ->groupBy('product_id')
            ->pluck('product_id')
            ->toArray();
        if (count($products) > 0) {
            foreach ($products as $key => $product) {
                $product_name = DB::table('products')->where('id', $product)->select('id', 'name')->first()->name;
                $pending_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 0]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $processing_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 1]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $hold_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 2]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $canceled_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 3]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $print_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 4]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $stockout_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 5]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $packaged_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 6]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $courier_entry_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 7]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $on_delivery_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 8]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $delivered_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 9]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $partial_delivered_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 10]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $return_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 11]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $return_received_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 12]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $exchange_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sale_items.product_id', $product], ['sales.status', 13]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();

                $total_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where('sale_items.product_id', $product)
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();

                $data[] = [
                    $key => $product_name,
                    [
                        'total_orders' => $total_orders,
                        'pending_orders' => $pending_orders,
                        'processing_orders' => $processing_orders,
                        'hold_orders' => $hold_orders,
                        'canceled_orders' => $canceled_orders,
                        'print_orders' => $print_orders,
                        'stockout_orders' => $stockout_orders,
                        'packaged_orders' => $packaged_orders,
                        'courier_entry_orders' => $courier_entry_orders,
                        'on_delivery_orders' => $on_delivery_orders,
                        'delivered_orders' => $delivered_orders,
                        'partial_delivered_orders' => $partial_delivered_orders,
                        'return_orders' => $return_orders,
                        'return_received_orders' => $return_received_orders,
                        'exchange_orders' => $exchange_orders,
                    ]
                ];
            }
        } else {
            $data = [];
        }
        // dd($data);
        return view('backEnd.report.product_wise_order_status', compact('data'));
    }

    public function courierWiseOrderStatus(Request $request)
    {

        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }
        //dd($start_date,$end_date);
        $couriers = DB::table('sale_items')
            ->join('sales', 'sales.id', 'sale_items.sale_id')
            ->orderBy('courier_id')
            ->whereBetween('sales.created_at', [$start_date, $end_date])
            ->where('sales.courier_id', '!=', null)
            ->groupBy('courier_id')
            ->pluck('courier_id')
            ->toArray();
        if (count($couriers) > 0) {
            foreach ($couriers as $key => $courier) {
                $courier_name = DB::table('couriers')->where('id', $courier)->select('id', 'name')->first()->name;
                $pending_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 0]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $processing_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 1]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $hold_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 2]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $canceled_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 3]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $print_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 4]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $stockout_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 5]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $packaged_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 6]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $courier_entry_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 7]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $on_delivery_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 8]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $delivered_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 9]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $partial_delivered_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 10]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $return_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 11]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $return_received_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 12]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();
                $exchange_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where([['sales.courier_id', $courier], ['sales.status', 13]])
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();

                $total_orders = DB::table('sale_items')
                    ->join('sales', 'sales.id', 'sale_items.sale_id')
                    ->where('sales.courier_id', $courier)
                    ->whereBetween('sales.created_at', [$start_date, $end_date])
                    ->count();

                $data[] = [
                    $key => $courier_name,
                    [
                        'total_orders' => $total_orders,
                        'pending_orders' => $pending_orders,
                        'processing_orders' => $processing_orders,
                        'hold_orders' => $hold_orders,
                        'canceled_orders' => $canceled_orders,
                        'print_orders' => $print_orders,
                        'stockout_orders' => $stockout_orders,
                        'packaged_orders' => $packaged_orders,
                        'courier_entry_orders' => $courier_entry_orders,
                        'on_delivery_orders' => $on_delivery_orders,
                        'delivered_orders' => $delivered_orders,
                        'partial_delivered_orders' => $partial_delivered_orders,
                        'return_orders' => $return_orders,
                        'return_received_orders' => $return_received_orders,
                        'exchange_orders' => $exchange_orders,
                    ]
                ];
            }
        } else {
            $data = [];
        }

        return view('backEnd.report.courier_wise_order_status', compact('data'));
    }


    public function productWiseSales(Request $request)
    {
        $data = SaleItem::query()->with('get_product');

        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }

        $data = $data->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.created_at', [$start_date, $end_date])
            ->where('sales.status', 9)
            ->select(
                'sale_items.product_id',
                DB::raw("COUNT(IF(sales.courier_id = '1', 1, NULL)) as pathao"),
                DB::raw("COUNT(IF(sales.courier_id = '2', 1, NULL)) as steadfast"),
                DB::raw("COUNT(IF(sales.courier_id = '3', 1, NULL)) as redx"),
                DB::raw("COUNT(IF(sales.courier_id = '4', 1, NULL)) as rx"),
                DB::raw("COUNT(IF(sales.courier_id = '5', 1, NULL)) as carrybee"),
                DB::raw('SUM(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as total_quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price'),
                DB::raw('SUM(sales.discount) as total_discount'),
                DB::raw('SUM(sales.shipping_cost) as total_shipping_cost'),
                // Courier settlement fields
                DB::raw('SUM(COALESCE(sales.c_target_amount, 0))    as total_c_target_amount'),
                DB::raw('SUM(COALESCE(sales.c_collected_amount, 0)) as total_c_collected_amount'),
                DB::raw('SUM(COALESCE(sales.c_delivery_charge, 0))  as total_c_delivery_charge'),
                DB::raw('SUM(COALESCE(sales.c_cod_charge, 0))       as total_c_cod_charge'),
                DB::raw('SUM(COALESCE(sales.c_discount, 0))         as total_c_discount'),
                // c_delivery_fee = c_delivery_charge + c_cod_charge - c_discount
                DB::raw('SUM(COALESCE(sales.c_delivery_fee, 0))     as total_c_delivery_fee'),
                // c_paid_amount = c_collected_amount - c_delivery_fee
                DB::raw('SUM(COALESCE(sales.c_paid_amount, 0))      as total_c_paid_amount'),
                // Purchase cost for profit calculation
                DB::raw('SUM(sale_items.quantity * COALESCE(sale_items.purchase_price, 0)) as total_purchase_price'),
            )
            ->groupBy('sale_items.product_id')
            ->orderBy('sale_items.product_id', 'asc')
            ->get();

        // dd($data);
        return view('backEnd.report.product_wise_sales', compact('data'));
    }

    public function productWiseSalesCsvExport(Request $request)
    {
        $date_range = $request->input('date_range');
        $name = 'Sales (Product wise) Report';
        $file_name = $name . '_' . ($date_range ?? date('d-m-Y')) . '.xlsx';


        return Excel::download(new ReportProductWiseSalesExport($date_range), $file_name);
    }

    public function employeeStatusAndSourceWise(Request $request)
    {
        $data = Sale::query()->with('get_user')->join('users', 'users.id', '=', 'sales.assigned_to');

        if ($request->input('date_range')) {
            if (count(explode(' to ', $request->date_range)) > 1) {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[1]));
            } else {
                $start_date = date('Y-m-d 00:00:00', strtotime(explode(' to ', $request->date_range)[0]));
                $end_date = date('Y-m-d 23:59:59', strtotime(explode(' to ', $request->date_range)[0]));
            }
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }

        if ($request->input('type') == 'status') {
            $data->select(
                'sales.assigned_to',
                DB::raw('COUNT(*) as total'),
                DB::raw("COUNT(IF(sales.status = '0', 1, NULL)) as pending"),
                DB::raw("COUNT(IF(sales.status = '1', 1, NULL)) as processing"),
                DB::raw("COUNT(IF(sales.status = '2', 1, NULL)) as hold"),
                DB::raw("COUNT(IF(sales.status = '3', 1, NULL)) as canceled"),
                DB::raw("COUNT(IF(sales.status = '4', 1, NULL)) as print"),
                DB::raw("COUNT(IF(sales.status = '5', 1, NULL)) as stockout"),
                DB::raw("COUNT(IF(sales.status = '6', 1, NULL)) as packaged"),
                DB::raw("COUNT(IF(sales.status = '7', 1, NULL)) as courier_entry"),
                DB::raw("COUNT(IF(sales.status = '8', 1, NULL)) as on_delivery"),
                DB::raw("COUNT(IF(sales.status = '9', 1, NULL)) as delivered"),
                DB::raw("COUNT(IF(sales.status = '10', 1, NULL)) as partial_delivered"),
                DB::raw("COUNT(IF(sales.status = '11', 1, NULL)) as s_return"),
                DB::raw("COUNT(IF(sales.status = '12', 1, NULL)) as return_received"),
                DB::raw("COUNT(IF(sales.status = '13', 1, NULL)) as exchange"),
                );
        } elseif ($request->input('type') == 'source') {
            $data->select(
                'sales.assigned_to',
                DB::raw('COUNT(*) as total_source'),
                DB::raw("COUNT(IF(sales.source = 'direct', 1, NULL)) as s_direct"),
                DB::raw("COUNT(IF(sales.source = 'incomplete', 1, NULL)) as s_incomplete"),
                DB::raw("COUNT(IF(sales.source = 'whatsapp', 1, NULL)) as s_whatsapp"),
                DB::raw("COUNT(IF(sales.source = 'page', 1, NULL)) as s_page"),
                DB::raw("COUNT(IF(sales.source = 'call', 1, NULL)) as s_call"),
                DB::raw("COUNT(IF(sales.source = 'instagram', 1, NULL)) as s_instagram"),
                DB::raw("COUNT(IF(sales.source = 'office sale', 1, NULL)) as s_office_sale"),
                );
        }

        $data = $data->whereBetween('sales.created_at', [$start_date, $end_date])
            ->groupBy('sales.assigned_to')
            ->orderBy('sales.assigned_to', 'asc')
            ->get();

        //dd($data);
        //dd($data);
        return view('backEnd.report.employee_status_and_source', compact('data'));
    }

    public function employeeReportPdfDownload(Request $request, $id)
    {
        // Parse date range
        if ($request->filled('date_range')) {
            $range = explode(' to ', $request->date_range);
            $start_date = date('Y-m-d 00:00:00', strtotime($range[0]));
            $end_date = date('Y-m-d 23:59:59', strtotime($range[1] ?? $range[0]));
        } else {
            $start_date = Carbon::today()->startOfDay()->toDateTimeString();
            $end_date = Carbon::today()->endOfDay()->toDateTimeString();
        }

        // Fetch employee sales summary
        $data = \App\Models\Sale::query()
            ->where('assigned_to', $id)
            ->whereBetween('created_at', [$start_date, $end_date])
            ->select(
                'sales.assigned_to',
                DB::raw('COUNT(*) as total'),
                DB::raw("COUNT(IF(sales.status = '0', 1, NULL)) as pending"),
                DB::raw("COUNT(IF(sales.status = '1', 1, NULL)) as processing"),
                DB::raw("COUNT(IF(sales.status = '2', 1, NULL)) as hold"),
                DB::raw("COUNT(IF(sales.status = '3', 1, NULL)) as canceled"),
                DB::raw("COUNT(IF(sales.status = '4', 1, NULL)) as print"),
                DB::raw("COUNT(IF(sales.status = '5', 1, NULL)) as stockout"),
                DB::raw("COUNT(IF(sales.status = '6', 1, NULL)) as packaged"),
                DB::raw("COUNT(IF(sales.status = '7', 1, NULL)) as courier_entry"),
                DB::raw("COUNT(IF(sales.status = '8', 1, NULL)) as on_delivery"),
                DB::raw("COUNT(IF(sales.status = '9', 1, NULL)) as delivered"),
                DB::raw("COUNT(IF(sales.status = '10', 1, NULL)) as partial_delivered"),
                DB::raw("COUNT(IF(sales.status = '11', 1, NULL)) as s_return"),
                DB::raw("COUNT(IF(sales.status = '12', 1, NULL)) as return_received"),
                DB::raw("COUNT(IF(sales.status = '13', 1, NULL)) as exchange")
            )
            ->groupBy('sales.assigned_to')
            ->with('get_user')
            ->first();


        if (!$data) {
            return back()->with('error', 'No data found for this employee in the selected date range.');
        }

        $employeeName = $data->get_user->name ?? 'Unknown Employee';

        // Generate PDF
        $pdf = Pdf::loadView('backEnd.report.exports.employee_pdf', [
            'data' => $data,
            'employeeName' => $employeeName,
            'start_date' => $start_date,
            'end_date' => $end_date,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('employee-report-' . str_replace(' ', '_', strtolower($employeeName)) . '.pdf');
    }

    public function employeeStatusAndSourceWiseCsvExport(Request $request)
    {
        $date_range = $request->input('date_range');
        $type = $request->input('type');
        $name = 'Employee (Status & Source wise) Report';
        $file_name = $name . '_' . ($date_range ?? date('d-m-Y')) . '.xlsx';

        return Excel::download(new ReportEmployeeStatusSourceExport($date_range, $type), $file_name);
    }

    /**
     * Stock Movement Report
     */
    public function stockMovementReport(Request $request)
    {
        $query = \App\Models\StockMovement::query()
            ->with(['product'])
            ->orderBy('id', 'desc');

        // Filter by product
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by type
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', (int) $request->type);
        }

        // Filter by date range
        if ($request->filled('date_range')) {
            $dates = explode(' to ', $request->date_range);
            if (count($dates) === 2) {
                $start = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $end   = date('Y-m-d 23:59:59', strtotime($dates[1]));
            } else {
                $start = date('Y-m-d 00:00:00', strtotime($dates[0]));
                $end   = date('Y-m-d 23:59:59', strtotime($dates[0]));
            }
            $query->whereBetween('created_at', [$start, $end]);
        }

        $movements = $query->paginate(50)->appends($request->query());

        // Summary stats
        $summaryQuery = \App\Models\StockMovement::query();
        if ($request->filled('product_id')) {
            $summaryQuery->where('product_id', $request->product_id);
        }
        if ($request->filled('date_range')) {
            $summaryQuery->whereBetween('created_at', [$start ?? null, $end ?? null]);
        }

        $summary = $summaryQuery->selectRaw("
            SUM(CASE WHEN type = 0 THEN quantity ELSE 0 END) as total_purchases,
            SUM(CASE WHEN type = 1 THEN quantity ELSE 0 END) as total_sales,
            SUM(CASE WHEN type = 2 THEN quantity ELSE 0 END) as total_sale_returns,
            SUM(CASE WHEN type = 3 THEN quantity ELSE 0 END) as total_purchase_returns,
            SUM(CASE WHEN type = 4 AND quantity > 0 THEN quantity ELSE 0 END) as total_adj_in,
            SUM(CASE WHEN type = 4 AND quantity < 0 THEN ABS(quantity) ELSE 0 END) as total_adj_out,
            COUNT(*) as total_records
        ")->first();

        $products = Product::whereNull('parent_id')
            ->whereNull('combo_products')
            ->orderBy('name')
            ->pluck('name', 'id');

        $typeLabels = [
            \App\Models\StockMovement::TYPE_PURCHASE        => 'Purchase Receive',
            \App\Models\StockMovement::TYPE_SALE            => 'Sale Handover',
            \App\Models\StockMovement::TYPE_SALE_RETURN     => 'Sale Return',
            \App\Models\StockMovement::TYPE_PURCHASE_RETURN => 'Purchase Return',
            \App\Models\StockMovement::TYPE_ADJUSTMENT      => 'Adjustment',
        ];

        return view('backEnd.report.stock-movement', compact(
            'movements', 'summary', 'products', 'typeLabels'
        ));
    }
}
