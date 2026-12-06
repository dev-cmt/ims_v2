<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\StockService;

class StockAdjustmentController extends Controller
{
    /**
     * List all stock adjustments
     */
    public function index()
    {
        $adjustments = StockAdjustment::with(['product', 'variant', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('backEnd.stock-adjustments.index', compact('adjustments'));
    }

    /**
     * Show create adjustment page
     */
    public function create()
    {
        $products = Product::where('status', 1)
            // ->whereNull('parent_id')
            ->where(function ($query) {
                $query->whereHas('purchaseItems')
                    ->orWhereHas('children.purchaseItems');
            })
            ->orderBy('name')
            ->get();
        $products->each(function ($product) {
            $product->available_stock = StockService::getTotalStock((int) $product->id);
        });

        return view('backEnd.stock-adjustments.create', compact('products'));
    }

    /**
     * Get a product row for AJAX
     */
    public function getProductRow(Request $request)
    {
        $product = Product::findOrFail($request->product_id);
        $product->load('get_product_attributes');
        $product->get_product_attributes->each(function ($variant) {
            $variant->available_stock = StockService::getAvailableStock(
                (int) $variant->product_id,
                $variant->variant_sku,
                null,
                $variant->variant_code
            );
        });

        $html = view('backEnd.stock-adjustments.partials.adjustment-row', compact('product'))->render();

        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }

    /**
     * Store stock adjustments
     */
    public function store(Request $request)
    {
        $createdAt = now();

        DB::transaction(function () use ($request, $createdAt) {
            foreach ($request->adjustments as $item) {

                $quantity = (int) $item['quantity'];
                $type = $item['type']; // IN or OUT

                // Resolve variant / product for sku and item_code
                $variantModel = !empty($item['variant_id'])
                    ? ProductAttribute::find($item['variant_id'])
                    : null;
                $productModel = Product::find($item['product_id']);

                $sku       = $variantModel ? $variantModel->variant_sku  : ($productModel->sku ?? null);
                $item_code = $variantModel ? $variantModel->variant_code : ($productModel->product_code ?? null);

                if ($quantity <= 0 || !in_array($type, ['IN', 'OUT'], true)) {
                    throw new \Exception('Invalid stock adjustment.');
                }

                if (!$productModel) {
                    throw new \Exception('Product not found.');
                }

                $available = StockService::getAvailableStock(
                    (int) $productModel->id,
                    $sku,
                    null,
                    $item_code
                );

                if ($type === 'OUT' && $available < $quantity) {
                    throw new \Exception("Insufficient stock for product: " . ($sku ?? $productModel->id));
                }

                $adjustment = StockAdjustment::create([
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'sku'        => $sku,
                    'item_code'  => $item_code,
                    'type'       => $type,
                    'quantity'   => $quantity,
                    'reason'     => $item['reason'] ?? 'Stock Adjustment',
                    'created_by' => Auth::id(),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                if ($type === 'OUT') {
                    $updated = StockService::stockOut(
                        (int) $productModel->id,
                        $quantity,
                        $sku,
                        StockAdjustment::class,
                        $adjustment->id,
                        null,
                        $item_code
                    );
                } else {
                    $updated = StockService::stockIn(
                        (int) $productModel->id,
                        $quantity,
                        $sku,
                        StockAdjustment::class,
                        $adjustment->id,
                        null,
                        null,
                        $item_code
                    );
                }

                if (($type === 'OUT' && $updated === null) || ($type === 'IN' && !$updated)) {
                    throw new \Exception('No matching purchase item found for product: ' . ($sku ?? $productModel->id));
                }
            }
        });

        return response()->json([
            'status'   => 'success',
            'message'  => 'Stock adjustments added successfully!',
            'redirect' => route('stock-adjustments.index')
        ]);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $adjustment = StockAdjustment::findOrFail($id);

            $product = Product::findOrFail($adjustment->product_id);
            $variant = $adjustment->variant_id ? ProductAttribute::findOrFail($adjustment->variant_id) : null;

            \App\Models\StockMovement::where('reference_type', StockAdjustment::class)
                ->where('reference_id', $adjustment->id)
                ->delete();

            $adjustment->delete();
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Stock adjustment deleted and stock updated successfully.'
        ]);
    }

}
