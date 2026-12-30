<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ParcelHandoverExport;
use App\Http\Controllers\Controller;
use App\Models\ParcelHandover;
use App\Models\ParcelHandoverItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Courier;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpParser\Node\Expr\BinaryOp\NotEqual;

class ParcelHandoverController extends Controller
{
    public function index(Request $request)
    {
        $courier_id = $request->input('courier');
        // Parcels with is_temp = 1
        $parcelsQuery = DB::table('parcel_handovers as ph')
            ->join('sales as s', 'ph.sale_id', '=', 's.id')
            ->join('couriers as c', 's.courier_id', '=', 'c.id')
            ->select('ph.*', 's.id as sale_id', 's.invoice_no', 's.courier_id', 's.status', 'c.name as courier_name')
            ->where('ph.is_temp', 1);

        if ($courier_id) {
            $parcelsQuery->where('s.courier_id', $courier_id);
        }
        $parcels = $parcelsQuery->orderBy('ph.created_at', 'desc')->get();

        // Processing parcels with is_temp = 3
        $processing = DB::table('parcel_handovers as ph')
            ->join('sales as s', 'ph.sale_id', '=', 's.id')
            ->join('couriers as c', 's.courier_id', '=', 'c.id')
            ->select('ph.*', 's.invoice_no', 's.courier_id', 's.status', 'c.name as courier_name')
            ->where('ph.is_temp', 3)
            ->orderBy('ph.created_at', 'desc')
            ->get();

        $couriers = DB::table('couriers')->pluck('name', 'id');

        return view('backEnd.parcel_handover.index', compact('parcels', 'couriers', 'processing'));
    }

    public function addTemp(Request $request)
    {
        if (!$request->input('scaning')) {
            return response()->json(['message' => 'No barcode scanned'], 400);
        }

        $sale = Sale::where('invoice_no', $request->input('scaning'))->select('id', 'status', 'courier_id')->first();
        if (!$sale) {
            return response()->json(['message' => 'Invalid Invoice Number'], 400);
        }

        $already_exist = DB::table('parcel_handovers')->where('sale_id', $sale->id)->first();
        if ($sale->status == 7 && $sale->courier_id != null && !$already_exist) {
            ParcelHandover::create([
                'sale_id' => $sale->id,
                'is_temp' => 3
            ]);
            return response()->json(['message' => 'Added Successfully'], 200);
        }
        return response()->json(['message' => 'Already Exists or Not Eligible'], 400);
    }

    public function finalHandover(Request $request)
    {
        try {
            $saleId = $request->input('sale_id');
            $force  = filter_var($request->input('force', false), FILTER_VALIDATE_BOOLEAN);

            if (!$saleId) {
                return response()->json(['status' => false, 'message' => 'Missing sale ID']);
            }

            $sale = Sale::with(['sale_items.combo_items', 'sale_items.get_product.get_combo_products'])->find($saleId);
            if (!$sale) {
                return response()->json(['status' => false, 'message' => 'Sale not found']);
            }

            // ------------------------------------------------------------------
            // 1. STOCK CHECK: warn if any item has insufficient available stock
            // ------------------------------------------------------------------
            $stockWarnings = [];
            foreach ($sale->sale_items as $item) {
                $product = $item->get_product ?: Product::find($item->product_id);
                if (!$product) continue;

                $combos = ($item->combo_items && $item->combo_items->isNotEmpty())
                    ? $item->combo_items
                    : (($product->get_combo_products && $product->get_combo_products->isNotEmpty()) ? $product->get_combo_products : []);

                if (!empty($combos) && count($combos) > 0) {
                    foreach ($combos as $ci) {
                        $subProd = $ci->product ?: Product::find($ci->product_id);
                        if (!$subProd) continue;

                        $out   = (!empty($ci->item_out) && $ci->item_out > 0) ? (float)$ci->item_out : 1.0;
                        $need  = (int)($ci->quantity ?: $item->quantity ?: 1) * (int)$out;
                        $sku   = $ci->combo_sku ?: ($subProd->sku ?? null);
                        $code  = $ci->item_code ?: ($subProd->product_code ?? null);
                        $avail = StockService::getAvailableStock($subProd->id, $sku, $ci->attributes ?? null, $code);

                        if ($avail < $need) {
                            $variantLabel = '';
                            if (!empty($ci->attributes)) {
                                $attrIds = json_decode((string) $ci->attributes, true) ?? [];
                                if (is_array($attrIds) && !empty($attrIds)) {
                                    $names = DB::table('attribute_items')->whereIn('id', $attrIds)->pluck('name')->implode(', ');
                                    if ($names !== '') {
                                        $variantLabel = " [{$names}]";
                                    }
                                }
                            }
                            $stockWarnings[] = [
                                'product'   => "{$subProd->name}{$variantLabel} (Combo: {$product->name})",
                                'sku'       => $sku,
                                'needed'    => $need,
                                'available' => $avail,
                            ];
                        }
                    }
                } else {
                    $out   = (!empty($item->item_out) && $item->item_out > 0) ? (float)$item->item_out : 1.0;
                    $need  = (int)($item->quantity ?: 1) * (int)$out;
                    if ($need <= 0) continue;

                    $sku   = $item->sku ?: ($product->sku ?? null);
                    $code  = $item->item_code ?: ($product->product_code ?? null);
                    $avail = StockService::getAvailableStock($product->id, $sku, $item->attributes ?? null, $code);

                    if ($avail < $need) {
                        $stockWarnings[] = [
                            'product'   => $product->name,
                            'sku'       => $sku,
                            'needed'    => $need,
                            'available' => $avail,
                        ];
                    }
                }
            }

            // If there are items with insufficient stock, skip this parcel and return row message
            if (!empty($stockWarnings) && !$force) {
                $warningMsg = collect($stockWarnings)->map(fn($w) => $w['product'] . ' (' . ($w['sku'] ?? 'N/A') . ': need ' . $w['needed'] . ', avail ' . $w['available'] . ')')->implode('; ');
                return response()->json([
                    'status'         => false,
                    'skipped'        => true,
                    'message'        => 'Skipped (No Stock): ' . $warningMsg,
                    'stock_warnings' => $stockWarnings,
                ]);
            }

            // ------------------------------------------------------------------
            // 2. Update sale status to Handover (8)
            // ------------------------------------------------------------------
            $sale->update(['status' => 8]);

            // Get or create the ParcelHandover record for tracking
            $handover = ParcelHandover::where('sale_id', $saleId)->latest()->first();

            // ------------------------------------------------------------------
            // 3. Stock Out + record ParcelHandoverItem entries
            // ------------------------------------------------------------------
            foreach ($sale->sale_items as $item) {
                $product = $item->get_product ?: Product::find($item->product_id);
                if (!$product) continue;

                $itemOut   = (!empty($item->item_out) && $item->item_out > 0) ? (float)$item->item_out : 1.0;
                $qty       = (int)($item->quantity ?: 1) * (int)$itemOut;
                if ($qty <= 0) continue;

                $sku        = $item->sku ?: ($product->sku ?? null);
                $item_code  = $item->item_code ?: ($product->product_code ?? null);
                $attributes = $item->attributes ?? null;

                if ($item->combo_items && $item->combo_items->isNotEmpty()) {
                    // Stock out each combo item variant-wise and capture its exact purchase lot ID
                    foreach ($item->combo_items as $ci) {
                        $ciProd = $ci->product ?: Product::find($ci->product_id);
                        $ciStockOut = ($ciProd && $ciProd->stock_out > 0) ? (int) $ciProd->stock_out : 1;
                        $ciItemOut = (float) ($ci->item_out ?: $ciStockOut);
                        $ciQty = (int) (($ci->quantity ?: $item->quantity ?: 1) * $ciItemOut);
                        $ciSku = $ci->combo_sku ?: ($ciProd->sku ?? $sku);
                        $ciCode = $ci->item_code ?: ($ciProd->product_code ?? $item_code);
                        $ciAttrs = $ci->attributes ?? null;

                        $usedPurchaseId = StockService::stockOut(
                            $ci->product_id,
                            $ciQty,
                            $ciSku,
                            Sale::class,
                            $sale->id,
                            $ciAttrs,
                            $ciCode
                        );

                        if ($handover) {
                            ParcelHandoverItem::create([
                                'parcel_handover_id' => $handover->id,
                                'purchase_id'        => $usedPurchaseId,
                                'sku'                => $ciSku,
                                'item_code'          => $ciCode,
                                'quantity'           => $ciQty,
                                'unit_price'         => ($ci->unit_price ?? 0) > 0 ? $ci->unit_price : ($item->unit_price ?? 0),
                            ]);
                        }
                    }
                } elseif ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) {
                    foreach ($product->get_combo_products as $combo) {
                        $comboProduct = Product::find($combo->product_id);
                        if (!$comboProduct) continue;
                        $comboStockOut = (!empty($comboProduct->stock_out) && $comboProduct->stock_out > 0) ? (int)$comboProduct->stock_out : 1;
                        $comboQty = (int)($item->quantity ?: 1) * $comboStockOut;
                        $usedPurchaseId = StockService::stockOut($comboProduct->id, $comboQty, $comboProduct->sku, Sale::class, $sale->id, $attributes, $comboProduct->product_code);
                        if ($handover) {
                            ParcelHandoverItem::create([
                                'parcel_handover_id' => $handover->id,
                                'purchase_id'        => $usedPurchaseId,
                                'sku'                => $comboProduct->sku,
                                'item_code'          => $comboProduct->product_code,
                                'quantity'           => $comboQty,
                                'unit_price'         => $item->unit_price ?? 0,
                            ]);
                        }
                    }
                } elseif (!empty($product->combo_products)) {
                    $combo_ids = is_array($product->combo_products) ? $product->combo_products : json_decode($product->combo_products, true);
                    if (is_array($combo_ids) && count($combo_ids)) {
                        $combo_products = Product::whereIn('id', $combo_ids)->get();
                        foreach ($combo_products as $combo) {
                            $comboStockOut = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                            $comboQty = (int)($item->quantity ?: 1) * $comboStockOut;
                            $usedPurchaseId = StockService::stockOut($combo->id, $comboQty, $combo->sku, Sale::class, $sale->id, $attributes, $combo->product_code);
                            if ($handover) {
                                ParcelHandoverItem::create([
                                    'parcel_handover_id' => $handover->id,
                                    'purchase_id'        => $usedPurchaseId,
                                    'sku'                => $combo->sku,
                                    'item_code'          => $combo->product_code,
                                    'quantity'           => $comboQty,
                                    'unit_price'         => $item->unit_price ?? 0,
                                ]);
                            }
                        }
                    }
                } else {
                    $usedPurchaseId = StockService::stockOut($product->id, $qty, $sku, Sale::class, $sale->id, $attributes, $item_code);
                    if ($handover) {
                        ParcelHandoverItem::create([
                            'parcel_handover_id' => $handover->id,
                            'purchase_id'        => $usedPurchaseId,
                            'sku'                => $sku,
                            'item_code'          => $item_code,
                            'quantity'           => $qty,
                            'unit_price'         => $item->unit_price ?? 0,
                        ]);
                    }
                }
            }

            // Mark handover as final (is_temp = 1)
            ParcelHandover::where('sale_id', $saleId)->update(['is_temp' => 1]);

            return response()->json([
                'status'         => true,
                'message'        => 'Handover successfully.',
                'courier'        => optional($sale->get_courier)->name ?? null,
                'consignment_id' => $sale->invoice_no ?? null,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function clearTemp(Request $request)
    {
        ParcelHandover::where('is_temp', 1)->update([
            'is_temp' => 0
        ]);
        return back()->with('success', 'Cleared Successfully');
    }

    public function print(Request $request)
    {
        $courierId = $request->courier;

        $parcel_handovers = ParcelHandover::query()
            ->join('sales', 'sales.id', 'parcel_handovers.sale_id')
            ->join('couriers', 'couriers.id', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->where('parcel_handovers.is_temp', 1)
            ->select('parcel_handovers.created_at', 'sales.courier_id', 'couriers.name')
            ->get();

        $courier_data = $parcel_handovers->groupBy('courier_id')->map(fn($group) => $group->count());

        $sale_items = SaleItem::query()
            ->join('sales', 'sales.id', 'sale_items.sale_id')
            ->join('parcel_handovers', 'parcel_handovers.sale_id', 'sales.id')
            ->join('products', 'products.id', '=', 'sale_items.product_id') // added
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->where('parcel_handovers.is_temp', 1)
            ->with('get_product:id,name')
            ->select(
                'sale_items.product_id',
                'sales.courier_id',
                DB::raw('SUM(sale_items.quantity * COALESCE(NULLIF(products.stock_out, 0), 1)) as quantity'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total_price')
            )
            ->groupBy('sale_items.product_id', 'sales.courier_id')
            ->get()
            ->groupBy('product_id');

        $couriers = Courier::pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? '') : '';

        $max_date = $parcel_handovers->max('created_at');
        $min_date = $parcel_handovers->min('created_at');

        return view('backEnd.parcel_handover.print', compact(
            'courier_data', 'sale_items', 'couriers', 'courier_name', 'max_date', 'min_date'
        ));
    }

    public function print2(Request $request)
    {
        $courierId = $request->courier;

        // Fetch Parcel Handovers with courier info
        $parcel_handovers = DB::table('parcel_handovers')
            ->join('sales', 'parcel_handovers.sale_id', '=', 'sales.id')
            ->join('couriers', 'sales.courier_id', '=', 'couriers.id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->where('parcel_handovers.is_temp', 1)
            ->select(
                'parcel_handovers.*',
                'sales.id as sale_id',
                'sales.courier_id',
                'couriers.name as courier_name'
            )
            ->get();

        if ($parcel_handovers->isEmpty()) {
            return view('backEnd.parcel_handover.print2', [
                'sale_items_combined' => collect(),
                'courier_data' => collect(),
                'couriers' => [],
                'courier_name' => '',
                'max_date' => null,
                'min_date' => null,
            ]);
        }

        // Group parcels by courier
        $courier_data = $parcel_handovers->groupBy('courier_id')->map(fn($group) => $group->count());

        // Fetch Sale Items with product info including parent
        $sale_items = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('products as parent', 'parent.id', '=', 'products.parent_id')
            ->join('couriers', 'couriers.id', '=', 'sales.courier_id')
            ->when($courierId, fn($q) => $q->where('sales.courier_id', $courierId))
            ->whereIn('sale_items.sale_id', $parcel_handovers->pluck('sale_id'))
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
            )->get();

        $final_items = collect();
        $skipComboProducts = [];

        foreach ($sale_items as $item) {
            // Determine display product: parent if exists, else main
            $displayName = $item->parent_name ?? $item->product_name;
            $displayId = $item->parent_id ?? $item->product_id;

            // If main product has combo_products, skip it later
            if (!empty($item->combo_products)) {
                $skipComboProducts[] = $item->product_id;

                $combo_ids = json_decode($item->combo_products, true);

                if (is_array($combo_ids) && count($combo_ids)) {
                    $combo_products = DB::table('products')->whereIn('id', $combo_ids)->get();

                    foreach ($combo_products as $combo) {
                        $comboStockOut = (!empty($combo->stock_out) && $combo->stock_out > 0) ? (int)$combo->stock_out : 1;
                        $cQty = (int)($item->raw_quantity ?? $item->quantity) * $comboStockOut;

                        $final_items->push([
                            'product_id' => $combo->id,
                            'product_name' => $combo->name,
                            'quantity' => $cQty,
                            'unit_price' => $combo->sale_price ?? 0,
                            'courier_id' => $item->courier_id,
                            'courier_name' => $item->courier_name
                        ]);
                    }
                }
            } else {
                // Include main product if no combo_products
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

        // Remove main products that have combo_products
        $final_items = $final_items->filter(function ($item) use ($skipComboProducts) {
            return !in_array($item['product_id'], $skipComboProducts);
        });

        // Group items by product_id for display
        $sale_items_combined = $final_items->groupBy('product_id')->map(function ($items) {
            return [
                'product_name' => $items->first()['product_name'],
                'rows' => $items
            ];
        });

        // Fetch all couriers
        $couriers = DB::table('couriers')->pluck('name', 'id')->toArray();
        $courier_name = $courierId ? ($couriers[$courierId] ?? '') : '';

        return view('backEnd.parcel_handover.print2', [
            'sale_items_combined' => $sale_items_combined,
            'courier_data' => $courier_data,
            'couriers' => $couriers,
            'courier_name' => $courier_name,
            'max_date' => $parcel_handovers->max('created_at'),
            'min_date' => $parcel_handovers->min('created_at'),
        ]);
    }


    public function csvExport(Request $request)
    {
        $courier_name = DB::table('couriers')->where('id', $request->query('courier'))->first();
        if ($courier_name) {
            $courier_name = $courier_name->name;
            $courier_name = $courier_name . '_';
        }
        $name = 'parcel_handover';
        $file_name = $courier_name . $name . '_' . date('d-M-Y-h:i:s_A') . '.xlsx';

        return Excel::download(new ParcelHandoverExport($request->query('courier')), $file_name);
    }
}
