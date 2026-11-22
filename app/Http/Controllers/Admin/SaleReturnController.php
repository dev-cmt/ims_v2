<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReturnReceivedExport;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Courier;
use App\Models\Damage;
use App\Models\ParcelHandover;
use App\Models\ParcelHandoverItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class SaleReturnController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index(Request $request)
    {
        $courier_id = $request->input('courier');
        $search     = $request->input('search');

        $parcelsQuery = SaleReturn::query()->with(['get_sale.sale_items.get_product', 'customer', 'items']);

        if ($courier_id) {
            $parcelsQuery->whereHas('get_sale', function ($q) use ($courier_id) {
                $q->where('courier_id', $courier_id);
            });
        }

        if ($search) {
            $parcelsQuery->whereHas('get_sale', function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('consignment_id', 'like', "%{$search}%")
                  ->orWhere('courier_tracking_code', 'like', "%{$search}%");
            });
        }

        $parcels = $parcelsQuery->where('refund_status', SaleReturn::STATUS_COMPLETED)->latest()->get();

        $processing = SaleReturn::with(['get_sale.sale_items.get_product.get_combo_products', 'customer'])
            ->where('refund_status', SaleReturn::STATUS_PENDING)
            ->latest()
            ->get();

        $couriers = DB::table('couriers')->pluck('name', 'id');

        return view('backEnd.sale_return.index', compact('parcels', 'couriers', 'processing'));
    }


    public function addTemp(Request $request)
    {
        $scanInput = $request->input('scaning') ?? $request->input('query');

        if ($scanInput) {
            $sale = Sale::with(['sale_items.get_product', 'sale_items.combo_items.product'])
                ->where('invoice_no', $scanInput)
                ->orWhere('consignment_id', $scanInput)
                ->orWhere('courier_tracking_code', $scanInput)
                ->first();

            if ($sale && ($sale->status == 10 || $sale->status == 11)) {
                $alreadyExist = SaleReturn::where('sale_id', $sale->id)->first();

                if ($alreadyExist) {
                    if ($alreadyExist->refund_status == SaleReturn::STATUS_PENDING) {
                        return back()->with('already_exist_error', 'Already Exists in Return Queue!');
                    }
                    return back()->with('already_exist_error', 'Already Received!');
                }

                SaleReturn::create([
                    'sale_id'       => $sale->id,
                    'customer_id'   => $sale->customer_id ?? null,
                    'return_reason' => $request->input('return_reason', 'Parcel Return'),
                    'refund_amount' => $request->input('refund_amount', 0),
                    'refund_status' => SaleReturn::STATUS_PENDING,
                ]);

                return back()
                    ->with('received_success_msg', 'Added to return processing queue successfully')
                    ->with('open_modal_sale_id', $sale->id);
            }
            return back()->with('already_exist_error', 'Invalid Invoice Number / Parcel Not Found');
        }
        return back()->with('already_exist_error', 'No barcode scanned');
    }

    public function saveModalData(Request $request)
    {
        try {
            $saleId = $request->input('sale_id');
            if (!$saleId) {
                return response()->json(['status' => false, 'message' => 'Missing sale ID']);
            }

            $saleReturn = SaleReturn::where('sale_id', $saleId)
                ->where('refund_status', SaleReturn::STATUS_PENDING)
                ->first();

            if (!$saleReturn) {
                return response()->json(['status' => false, 'message' => 'Return queue item not found']);
            }

            $items = $request->input('items', []);

            $saleReturn->update([
                'return_reason' => $request->input('return_reason', 'Parcel Return'),
                'refund_amount' => (float) $request->input('refund_amount', 0),
                'items_payload' => $items,
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Return items configuration saved successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function deletePending(Request $request)
    {
        try {
            $ids = $request->input('ids');
            $saleId = $request->input('sale_id');

            $query = SaleReturn::where('refund_status', SaleReturn::STATUS_PENDING);

            if (!empty($ids)) {
                $idsArray = is_array($ids) ? $ids : explode(',', $ids);
                $query->whereIn('id', $idsArray);
            } elseif ($saleId) {
                $query->where('sale_id', $saleId);
            } elseif ($request->input('clear_all')) {
                // Clear all pending queue
            } else {
                return response()->json(['status' => false, 'message' => 'No item selected for deletion']);
            }

            $deletedReturns = $query->get();
            if ($deletedReturns->isNotEmpty()) {
                SaleReturnItem::whereIn('sale_return_id', $deletedReturns->pluck('id'))->delete();
                $deletedCount = SaleReturn::whereIn('id', $deletedReturns->pluck('id'))->delete();
            } else {
                $deletedCount = 0;
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'      => true,
                    'message'     => "Removed {$deletedCount} item(s) from return processing queue.",
                    'deleted_ids' => $deletedReturns->pluck('id')->toArray(),
                ]);
            }

            return back()->with('success', "Removed {$deletedCount} item(s) from return processing queue.");
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function finalReceive(Request $request)
    {
        try {
            $saleId = $request->input('sale_id');
            if (!$saleId) {
                return response()->json(['status' => false, 'message' => 'Missing sale ID']);
            }

            $sale = Sale::with(['sale_items.get_product'])->find($saleId);
            if (!$sale) {
                return response()->json(['status' => false, 'message' => 'Sale not found']);
            }

            // Check if all sale items exist in purchase items
            $unmatchedProducts = $sale->sale_items
                ->flatMap(function ($item) {
                    return $item->combo_items->isNotEmpty() ? $item->combo_items : [$item];
                })
                ->filter(function ($item) {
                    $sku = $item->sku ?? $item->combo_sku;
                    $attributes = $item->attributes ?? null;

                    return !StockService::hasPurchaseLot(
                        $item->product_id,
                        $sku,
                        $attributes,
                        $item->item_code ?? null
                    );
                })
                ->map(function ($item) {
                    return optional($item->product)->name
                        ?: optional($item->product()->first())->name
                        ?: 'Product #' . $item->product_id;
                })
                ->unique()
                ->values();

            if ($unmatchedProducts->isNotEmpty()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Product not found in purchase: '
                        . $unmatchedProducts->implode(', '),
                ]);
            }

            return DB::transaction(function () use ($sale, $request) {
                $inputItems        = collect($request->input('items', []))->keyBy('sale_item_id');
                $globalRestockable = filter_var($request->input('is_restockable', true), FILTER_VALIDATE_BOOLEAN);

                // Find or create SaleReturn
                $saleReturn = SaleReturn::updateOrCreate(
                    ['sale_id' => $sale->id],
                    [
                        'customer_id'   => $sale->customer_id ?? null,
                        'return_reason' => $request->input('return_reason', 'Parcel Return'),
                        'refund_amount' => (float) $request->input('refund_amount', 0),
                        'refund_status' => SaleReturn::STATUS_COMPLETED,
                    ]
                );

                // Pre-load the handover + its items once (for purchase lot lookup)
                $handover          = ParcelHandover::where('sale_id', $sale->id)->latest()->first();
                $handoverItemsMap  = $handover
                    ? ParcelHandoverItem::where('parcel_handover_id', $handover->id)
                        ->get()
                        ->groupBy(fn($i) => $i->item_code ?: $i->sku)   // index by item_code or sku
                    : collect();

                $totalCostRestored = 0;

                // Process Items
                foreach ($sale->sale_items as $item) {
                    if ($inputItems->isNotEmpty() && !$inputItems->has($item->id)) {
                        continue;
                    }

                    $product = Product::find($item->product_id);
                    if (!$product) continue;

                    $itemConfig = $inputItems->get($item->id, []);
                    $stockOut   = ($item->item_out > 0) ? (int) $item->item_out : 1;
                    $maxQty     = (int) ($item->quantity ?: 1) * $stockOut;
                    $returnQty  = min((int) ($itemConfig['quantity'] ?? $maxQty), $maxQty);

                    if ($returnQty <= 0) continue;

                    $isRestockable = isset($itemConfig['is_restockable'])
                        ? filter_var($itemConfig['is_restockable'], FILTER_VALIDATE_BOOLEAN)
                        : $globalRestockable;

                    $sku       = $item->sku ?: ($product->sku ?? null);
                    $item_code = $item->item_code ?: ($product->product_code ?? null);
                    $costPrice = (float) ($product->product_cost > 0 ? $product->product_cost : ($item->purchase_price ?? 0));

                    // ── Resolve the original purchase lot from the handover record ──
                    $byCode = $item_code && $handoverItemsMap->has($item_code) ? $handoverItemsMap->get($item_code)->first() : null;
                    $bySku  = $sku && $handoverItemsMap->has($sku) ? $handoverItemsMap->get($sku)->first() : null;
                    $handoverItem   = $byCode ?: $bySku;
                    $origPurchaseId = $handoverItem ? $handoverItem->purchase_id : null;  // purchase_items.purchase_id

                    SaleReturnItem::create([
                        'sale_return_id'  => $saleReturn->id,
                        'purchase_item_id' => $origPurchaseId,
                        'sku'             => $sku,
                        'item_code'       => $item_code,
                        'quantity'        => $returnQty,
                        'unit_price'      => $item->unit_price ?? 0,
                        'is_restockable'  => $isRestockable,
                    ]);

                    // Record the return entry in ParcelHandoverItem (for history)
                    if ($handover) {
                        if ($item->combo_items && $item->combo_items->isNotEmpty()) {
                            foreach ($item->combo_items as $ci) {
                                $ciItemOut = (!empty($ci->item_out) && $ci->item_out > 0) ? (int)$ci->item_out : 1;
                                $ciReturnQty = $returnQty * $ciItemOut;
                                $ciByCode = $ci->item_code && $handoverItemsMap->has($ci->item_code) ? $handoverItemsMap->get($ci->item_code)->first() : null;
                                $ciBySku  = $ci->combo_sku && $handoverItemsMap->has($ci->combo_sku) ? $handoverItemsMap->get($ci->combo_sku)->first() : null;
                                $ciHandoverItem = $ciByCode ?: $ciBySku;

                                ParcelHandoverItem::create([
                                    'parcel_handover_id' => $handover->id,
                                    'purchase_id'        => $ciHandoverItem ? $ciHandoverItem->purchase_id : $origPurchaseId,
                                    'sku'                => $ci->combo_sku ?: $sku,
                                    'item_code'          => $ci->item_code ?: $item_code,
                                    'quantity'           => -$ciReturnQty,
                                    'unit_price'         => $ci->unit_price ?: ($item->unit_price ?? 0),
                                ]);
                            }
                        } else {
                            ParcelHandoverItem::create([
                                'parcel_handover_id' => $handover->id,
                                'purchase_id'        => $origPurchaseId,
                                'sku'                => $sku,
                                'item_code'          => $item_code,
                                'quantity'           => -$returnQty,   // negative = return
                                'unit_price'         => $item->unit_price ?? 0,
                            ]);
                        }
                    }

                    if ($isRestockable) {
                        $baseReturnQty = (int) ($itemConfig['quantity'] ?? ($item->quantity ?: 1));
                        $attributes    = $item->attributes ?? null;

                        // 1. Check SaleItem combo_items (from sale_item_combo_products)
                        if ($item->combo_items && $item->combo_items->isNotEmpty()) {
                            StockService::comboStockIn($item->combo_items, SaleReturn::class, $saleReturn->id, $baseReturnQty, $origPurchaseId);
                        } elseif ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) {
                            // Fallback to ProductCombo table
                            foreach ($product->get_combo_products as $combo) {
                                $comboProduct = Product::find($combo->product_id);
                                if (!$comboProduct) continue;
                                $comboStockOut  = (!empty($comboProduct->stock_out) && $comboProduct->stock_out > 0) ? (int)$comboProduct->stock_out : 1;
                                $comboReturnQty = $baseReturnQty * $comboStockOut;
                                StockService::stockIn($comboProduct->id, $comboReturnQty, $comboProduct->sku, SaleReturn::class, $saleReturn->id, $origPurchaseId, $attributes, $comboProduct->product_code);
                            }
                        } elseif (!empty($product->combo_products)) {
                            // Fallback to json combo_products
                            $combo_ids = is_array($product->combo_products) ? $product->combo_products : json_decode($product->combo_products, true);
                            if (is_array($combo_ids) && count($combo_ids)) {
                                $combo_products = Product::whereIn('id', $combo_ids)->get();
                                foreach ($combo_products as $combo) {
                                    $comboStockOut  = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                                    $comboReturnQty = $baseReturnQty * $comboStockOut;
                                    StockService::stockIn($combo->id, $comboReturnQty, $combo->sku, SaleReturn::class, $saleReturn->id, $origPurchaseId, $attributes, $combo->product_code);
                                }
                            }
                        } else {
                            // ── KEY FIX: pass $origPurchaseId so stock goes back to the exact lot ──
                            StockService::stockIn($product->id, $returnQty, $sku, SaleReturn::class, $saleReturn->id, $origPurchaseId, $attributes, $item_code);
                        }
                        $totalCostRestored += ($costPrice * $returnQty);
                    } else {
                        Damage::create([
                            'user_id'    => auth()->id(),
                            'product_id' => $product->id,
                            'sku'        => $sku ?? '',
                            'item_code'  => $item_code,
                            'date'       => now()->toDateString(),
                            'quantity'   => $returnQty,
                            'amount'     => $costPrice * $returnQty,
                            'note'       => 'Damaged return from Invoice #' . $sale->invoice_no,
                        ]);
                    }
                }

                // Update Status to Return Received (12)
                $sale->update(['status' => 12]);

                return response()->json([
                    'status'         => true,
                    'message'        => 'Return received successfully.',
                    'courier'        => $sale->get_courier->name ?? null,
                    'tracking_code'  => $sale->consignment_id ?? $sale->courier_tracking_code,
                    'consignment_id' => $sale->invoice_no,
                ]);
            });

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function clearTemp(Request $request)
    {
        SaleReturn::where('refund_status', SaleReturn::STATUS_COMPLETED)
            ->update([
                'refund_status' => SaleReturn::STATUS_CLEARED,
            ]);

        return back()->with('success', 'Cleared Successfully');
    }

    public function print(Request $request)
    {
        $courierId = $request->courier;

        $sale_returns_query = SaleReturn::query()
            ->with(['get_sale.get_courier'])
            ->where('refund_status', SaleReturn::STATUS_COMPLETED);

        if ($courierId) {
            $sale_returns_query->whereHas('get_sale', fn($q) => $q->where('courier_id', $courierId));
        }

        $sale_returns = $sale_returns_query->get();

        $courier_data = $sale_returns->groupBy(fn($sr) => $sr->get_sale->courier_id ?? 0)->map(fn($group) => $group->count());

        $sale_ids = $sale_returns->pluck('sale_id')->filter();

        $sale_items = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereIn('sale_items.sale_id', $sale_ids)
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->select(
                'sale_items.product_id',
                'products.name as product_name',
                'sales.courier_id',
                DB::raw('SUM(sale_items.quantity * COALESCE(NULLIF(sale_items.item_out, 0), 1)) as quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price')
            )
            ->groupBy('sale_items.product_id', 'products.name', 'sales.courier_id')
            ->get()
            ->groupBy('product_id');

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        $max_date = $sale_returns->max('created_at');
        $min_date = $sale_returns->min('created_at');

        return view('backEnd.sale_return.print', compact(
            'courier_data', 'sale_items', 'couriers', 'courier_name', 'max_date', 'min_date'
        ));
    }

    public function print2(Request $request)
    {
        $courierId = $request->courier;

        $sale_returns_query = SaleReturn::query()
            ->with(['get_sale.get_courier'])
            ->where('refund_status', SaleReturn::STATUS_COMPLETED);

        if ($courierId) {
            $sale_returns_query->whereHas('get_sale', fn($q) => $q->where('courier_id', $courierId));
        }

        $sale_returns = $sale_returns_query->get();

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? 'All Couriers') : 'All Couriers';

        if ($sale_returns->isEmpty()) {
            return view('backEnd.sale_return.print2', [
                'sale_items_combined' => collect(),
                'courier_data'        => collect(),
                'couriers'            => $couriers,
                'courier_name'        => $courier_name,
                'max_date'            => null,
                'min_date'            => null,
            ]);
        }

        $courier_data = $sale_returns->groupBy(fn($sr) => $sr->get_sale->courier_id ?? 0)->map(fn($group) => $group->count());

        $sale_ids = $sale_returns->pluck('sale_id')->filter();

        $sale_items = SaleItem::with(['get_sale.get_courier', 'get_product.parent', 'get_product.get_combo_products'])
            ->whereIn('sale_id', $sale_ids)
            ->get();

        $final_items = collect();

        foreach ($sale_items as $item) {
            $sale = $item->get_sale;
            if (!$sale) continue;

            $cId = $sale->courier_id;
            $cName = $sale->get_courier->name ?? ($couriers[$cId] ?? 'N/A');
            $itemOut = (!empty($item->item_out) && $item->item_out > 0) ? (int)$item->item_out : 1;
            $totalQty = (int)($item->quantity ?: 1) * $itemOut;

            $product = $item->get_product;

            if ($product && $product->isCombo() && $item->comboProducts && $item->comboProducts->count() > 0) {
                foreach ($item->comboProducts as $comboChild) {
                    $cProd = $comboChild->get_product ?? Product::find($comboChild->product_id);
                    $cProdName = $cProd ? ($cProd->parent->name ?? $cProd->name) : 'Combo Item #' . $comboChild->product_id;
                    $cProdId   = $cProd ? ($cProd->parent_id ?? $cProd->id) : $comboChild->product_id;
                    $cQty      = (int) data_get($comboChild, 'quantity', 1) * $totalQty;
                    $cPrice    = (float) data_get($comboChild, 'unit_price', 0);

                    $final_items->push([
                        'product_id'   => $cProdId,
                        'product_name' => $cProdName,
                        'quantity'     => $cQty,
                        'unit_price'   => $cPrice,
                        'courier_id'   => $cId,
                        'courier_name' => $cName,
                    ]);
                }
            } elseif ($product && !empty($product->combo_products)) {
                $combo_ids = json_decode($product->combo_products, true);
                if (is_array($combo_ids) && count($combo_ids)) {
                    $combo_products = Product::whereIn('id', $combo_ids)->get();
                    foreach ($combo_products as $combo) {
                        $cProdName = $combo->parent->name ?? $combo->name;
                        $cProdId   = $combo->parent_id ?? $combo->id;
                        $comboStockOut = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                        $cQty = (int)($item->quantity ?: 1) * $comboStockOut;
                        $final_items->push([
                            'product_id'   => $cProdId,
                            'product_name' => $cProdName,
                            'quantity'     => $cQty,
                            'unit_price'   => (float)($combo->sale_price ?? 0),
                            'courier_id'   => $cId,
                            'courier_name' => $cName,
                        ]);
                    }
                }
            } else {
                $displayName = $product ? ($product->parent->name ?? $product->name) : 'Product #' . $item->product_id;
                $displayId   = $product ? ($product->parent_id ?? $product->id) : $item->product_id;

                $final_items->push([
                    'product_id'   => $displayId,
                    'product_name' => $displayName,
                    'quantity'     => $totalQty,
                    'unit_price'   => (float)$item->unit_price,
                    'courier_id'   => $cId,
                    'courier_name' => $cName,
                ]);
            }
        }

        $sale_items_combined = $final_items->groupBy('product_id')->map(function ($items) {
            return [
                'product_name'   => $items->first()['product_name'],
                'rows'           => $items->toArray(),
                'total_quantity' => $items->sum('quantity'),
            ];
        });

        return view('backEnd.sale_return.print2', [
            'sale_items_combined' => $sale_items_combined,
            'courier_data'        => $courier_data,
            'couriers'            => $couriers,
            'courier_name'        => $courier_name,
            'max_date'            => $sale_returns->max('created_at'),
            'min_date'            => $sale_returns->min('created_at'),
        ]);
    }

    public function csvExport(Request $request)
    {
        $courier_name = DB::table('couriers')->where('id', $request->query('courier'))->first();
        $prefix = $courier_name ? ($courier_name->name . '_') : '';
        $name = 'return_received';
        $file_name = $prefix . $name . '_' . date('d-M-Y-h:i:s_A') . '.xlsx';

        return Excel::download(new ReturnReceivedExport(), $file_name);
    }
}
