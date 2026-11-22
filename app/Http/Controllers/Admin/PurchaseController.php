<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\PurchaseItem;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Models\Product;
use App\Models\Store;
use App\Models\ProductAttribute;
use App\Models\StoreStock;
use App\Models\Setting;
use App\Models\PurchaseItemBatch;
use Illuminate\Support\Facades\DB;
use Validator;

class PurchaseController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index(Request $request)
    {
        $query = Purchase::with(['get_supplier', 'purchase_items.get_product'])
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('memo_number', 'like', "%{$search}%")
                  ->orWhereHas('get_supplier', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('purchase_items', function ($iq) use ($search) {
                      $iq->where('sku', 'like', "%{$search}%")
                         ->orWhere('item_code', 'like', "%{$search}%")
                         ->orWhereHas('get_product', function ($pq) use ($search) {
                             $pq->where('name', 'like', "%{$search}%");
                         });
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (int) $request->status);
        }

        $purchases = $query->paginate($this->paginate_value)->appends($request->query());
        $setting   = Setting::select('currency_sign')->where('id', 1)->first();

        return view('backEnd.purchase.index', compact('purchases', 'setting'));
    }

    public function create()
    {
        $data['suppliers'] = DB::table('suppliers')->where('status', 1)->pluck('name', 'id');
        $data['products'] = DB::table('products')->where('status', 1)->whereNull('parent_id')->whereNull('combo_products')->pluck('name', 'id');
        $data['payment_methods'] = DB::table('payment_methods')->where('status', 1)->pluck('name', 'id');
        $data['memo_number'] = Purchase::generateMemoNumber();
        return view('backEnd.purchase.create', compact('data'));
    }

    public function checkMemoNumber(Request $request)
    {
        $memo = trim((string) $request->get('memo_number'));
        $purchaseId = $request->get('purchase_id');

        if ($memo === '') {
            return response()->json(['exists' => false, 'message' => '']);
        }

        $query = Purchase::where('memo_number', $memo);
        if ($purchaseId) {
            $query->where('id', '!=', $purchaseId);
        }

        $exists = $query->exists();

        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'Memo number already exists!' : 'Memo number is available.'
        ]);
    }

    public function ajaxGenerateMemoNumber()
    {
        return response()->json([
            'memo_number' => Purchase::generateMemoNumber()
        ]);
    }

    public function store(Request $request)
    {
        //dd($request->all());
        $request->validate([
            'supplier_id' => 'required',
            'date' => 'required',
            'status' => 'required',
            'memo_number' => 'nullable|string|max:100|unique:purchases,memo_number'
        ]);

        try {
            $request_all = $request->all();
            $memoNumber = !empty($request_all['memo_number']) ? $request_all['memo_number'] : Purchase::generateMemoNumber();
            DB::transaction(function () use ($request_all, $memoNumber) {
                //dd($request_all);
                $purchase = Purchase::create([
                    'date' => Carbon::parse($request_all['date'])->format('Y-m-d'),
                    'memo_number' => $memoNumber,
                    'supplier_id' => $request_all['supplier_id'],
                    'status' => $request_all['status'],
                    'remarks' => $request_all['remarks'],
                    'sub_total' => $request_all['sub_total'],
                    'discount' => $request_all['discount'],
                    //'tax' => $request_all['tax'],
                    //'previous_due' => $request_all['previous_due'],
                    'total' => $request_all['balance'],
                    'paid_amount' => $request_all['paid_amount'],
                    'due_amount' => $request_all['due_amount'],
                    'payment_mode' => $request_all['payment_mode'],
                ]);
                //dd($purchase);

                // Purchase Item Create
                if (array_key_exists('product_id', $request_all)) {

                    if (count($request_all['product_id']) > 0) {
                        foreach ($request_all['product_id'] as $productId) {
                            $product = Product::find($productId);

                            $totalAddedQty = 0; // Track how much qty added to this product

                            if ($product->has_variant == 1) {

                                foreach ($request_all['sku'][$productId] as $index => $sku) {

                                    $qty = $request_all['quantity'][$productId][$index];

                                    // Resolve item_code for this variant SKU
                                    $variant   = ProductAttribute::where('product_id', $productId)->where('variant_sku', $sku)->first();
                                    $item_code = $variant ? $variant->variant_code : $product->product_code;

                                    // Create Purchase Item
                                    PurchaseItem::create([
                                        'purchase_id'   => $purchase->id,
                                        'product_id'    => $productId,
                                        'sku'           => $sku,
                                        'item_code'     => $item_code,
                                        'purchase_qty'  => $qty,
                                        'recived_qty'   => $request_all['status'] == 1 ? $qty : 0,
                                        'quantity'      => $request_all['status'] == 1 ? $qty : 0,
                                        'purchase_cost' => $request_all['purchase_cost'][$productId][$index],
                                        'total'         => $request_all['put_sub_toot'][$productId][$index],
                                    ]);

                                    // Update variant stock using helper
                                    if($request_all['status'] == 1){
                                        $newItem = PurchaseItem::where('purchase_id', $purchase->id)
                                            ->where('product_id', $productId)
                                            ->where('sku', $sku)
                                            ->latest()->first();
                                        if ($newItem) {
                                            $this->generateBatches($newItem, $qty);
                                        }
                                        $this->updateProductStock($productId, $sku, $qty, $item_code, $purchase->id);
                                    }

                                    $totalAddedQty += $qty;
                                }

                            } else {

                                $sku       = $request_all['sku'][$productId][0];
                                $qty       = $request_all['quantity'][$productId][0];
                                $item_code = $product->product_code;

                                PurchaseItem::create([
                                    'purchase_id'   => $purchase->id,
                                    'product_id'    => $productId,
                                    'sku'           => $sku,
                                    'item_code'     => $item_code,
                                    'purchase_qty'  => $qty,
                                    'recived_qty'   => $request_all['status'] == 1 ? $qty : 0,
                                    'quantity'      => $request_all['status'] == 1 ? $qty : 0,
                                    'purchase_cost' => $request_all['purchase_cost'][$productId][0],
                                    'total'         => $request_all['put_sub_toot'][$productId][0],
                                ]);

                                // Update stock
                                if($request_all['status'] == 1){
                                    $newItem2 = PurchaseItem::where('purchase_id', $purchase->id)
                                        ->where('product_id', $productId)
                                        ->latest()->first();
                                    if ($newItem2) {
                                        $this->generateBatches($newItem2, $qty);
                                    }
                                    $this->updateProductStock($productId, $sku, $qty, $item_code, $purchase->id);
                                }

                                $totalAddedQty = $qty;
                            }

                            // Finally update base product cost
                            $product->update([
                                'product_cost' => $request_all['purchase_cost'][$productId][0],
                            ]);
                        }

                    }

                    // Supplier balance update
                    $supplier = Supplier::findOrFail($request_all['supplier_id']);
                    $previousBalance = $supplier->balance;
                    $newBalance = $previousBalance + $request_all['due_amount'];

                    $supplier->update(['balance' => $newBalance]);

                    // Save Supplier Transaction
                    SupplierTransaction::create([
                        'supplier_id'       => $supplier->id,
                        'type'              => 'debit', // always debit when creating purchase
                        'amount'            => $request_all['due_amount'],
                        'previous_balance'  => $previousBalance,
                        'new_balance'       => $newBalance,
                        'notes'             => 'Purchase Created (ID: ' . $purchase->id . ')',
                    ]);

                }
            });
            return redirect()->route('purchase.index')->with('success', 'Added successfully');
        } catch (\Exception $e) {
            return dd($e);
        }
    }


    public function edit($id)
    {
        $data['purchase'] = Purchase::with('purchase_items')->where('id', $id)->first();
        if ($data['purchase'] && empty($data['purchase']->memo_number)) {
            $data['memo_number'] = Purchase::generateMemoNumber();
        }
        $data['suppliers'] = Supplier::where('status', 1)->pluck('name', 'id');
        $data['products'] = Product::where('status', 1)->whereNull('parent_id')->whereNull('combo_products')->pluck('name', 'id');
        $data['payment_methods'] = DB::table('payment_methods')->where('status', 1)->pluck('name', 'id');
        return view('backEnd.purchase.edit', compact('data'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $purchase_id = $request->purchase_id;
        $request->validate([
            'supplier_id' => 'required',
            'date' => 'required',
            'status' => 'required',
            'memo_number' => 'nullable|string|max:100|unique:purchases,memo_number,' . $purchase_id
        ]);

        $supplierId = $request->supplier_id;
        $memoNumber = !empty($request->memo_number) ? $request->memo_number : Purchase::generateMemoNumber();

        // Update the main purchase record
        $purchase = Purchase::find($purchase_id);
        $purchaseData = [
            'supplier_id' => $supplierId,
            'date' => Carbon::parse($request->date)->format('Y-m-d'),
            'status' => $request->status,
            'memo_number' => $memoNumber,
            'remarks' => $request->remarks,
            'sub_total' => $request->sub_total,
            'discount' => $request->discount,
            'total' => $request->balance,
            'payment_method' => $request->payment_method,
            'paid_amount' => $request->paid_amount,
            'due_amount' => $request->due_amount,
            'payment_mode' => $request->payment_mode,
        ];

        // Handle Purchase Items
        if ($request->product_id) {
            $existingItems = PurchaseItem::where('purchase_id', $purchase_id)->get();
            $existingItemIds = $existingItems->pluck('id')->toArray();
            $processedItemIds = [];

            foreach ($request->product_id as $key => $productId) {
                // Check if this is a variant product (has multiple SKUs)
                if (isset($request->sku[$productId]) && is_array($request->sku[$productId])) {
                    // Handle variant products
                    foreach ($request->sku[$productId] as $key => $sku) {
                        $quantity     = $request->quantity[$productId][$key] ?? 0;
                        $purchaseCost = $request->purchase_cost[$productId][$key] ?? 0;

                        // Calculate total for this variant
                        $total = $quantity * $purchaseCost;

                        // Resolve item_code for this variant
                        $variantModel = ProductAttribute::where('product_id', $productId)->where('variant_sku', $sku)->first();
                        $item_code    = $variantModel ? $variantModel->variant_code : null;

                        // Try to find existing item
                        $existingItem = $existingItems->where('product_id', $productId)->where('sku', $sku)->first();

                        if ($existingItem) {
                            // Update existing item
                            $itemData = [
                                'purchase_qty'  => $quantity,
                                'recived_qty'   => $request->status == 1 ? $quantity : $existingItem->recived_qty,
                                'quantity'      => $request->status == 1 ? $quantity : $existingItem->quantity,
                                'purchase_cost' => $purchaseCost,
                                'total'         => $total,
                                'item_code'     => $item_code,
                            ];

                            PurchaseItem::find($existingItem->id)->update($itemData);
                            $processedItemIds[] = $existingItem->id;

                            // Update stock (calculate difference)
                            $quantityDifference = $quantity - $existingItem->quantity; // new - existing

                            if ($quantityDifference != 0 && $request->status == 1) {
                                $this->updateProductStock($productId, $sku, $quantityDifference, $item_code, $purchase_id);
                            }
                        } else {
                            // Create new item
                            $itemData = [
                                'purchase_id'   => $purchase_id,
                                'product_id'    => $productId,
                                'sku'           => $sku,
                                'item_code'     => $item_code,
                                'purchase_qty'  => $quantity,
                                'recived_qty'   => $request->status == 1 ? $quantity : 0,
                                'quantity'      => $request->status == 1 ? $quantity : 0,
                                'purchase_cost' => $purchaseCost,
                                'total'         => $total,
                            ];

                            $newItem = PurchaseItem::create($itemData);
                            $processedItemIds[] = $newItem->id;

                            // Add to stock
                            if ($request->status == 1) {
                                $this->generateBatches($newItem, $quantity);
                                $this->updateProductStock($productId, $sku, $quantity, $item_code, $purchase_id);
                            }
                        }
                    }
                } else {
                    // Handle simple products (single SKU)
                    $sku       = $request->sku[$productId][0] ?? null;
                    $quantity  = $request->quantity[$productId][0] ?? 0;
                    $purchaseCost = $request->purchase_cost[$productId][0] ?? 0;
                    $total        = $quantity * $purchaseCost;
                    $prodModel    = Product::find($productId);
                    $item_code    = $prodModel ? $prodModel->product_code : null;

                    // Try to find existing item
                    $existingItem = $existingItems->where('product_id', $productId)->first();

                    if ($existingItem) {
                        // Update existing item
                        $itemData = [
                            'quantity'      => $quantity,
                            'purchase_cost' => $purchaseCost,
                            'total'         => $total,
                            'item_code'     => $item_code,
                        ];

                        PurchaseItem::find($existingItem->id)->update($itemData);
                        $processedItemIds[] = $existingItem->id;

                        // Update stock (calculate difference)
                        $quantityDifference = $quantity - $existingItem->quantity;
                        if ($quantityDifference != 0 && $request->status == 1) {
                            $this->updateProductStock($productId, $sku, $quantityDifference, $item_code, $purchase_id);
                        }
                    } else {
                        // Create new item
                        $itemData = [
                            'purchase_id'   => $purchase_id,
                            'product_id'    => $productId,
                            'sku'           => $sku,
                            'item_code'     => $item_code,
                            'quantity'      => $quantity,
                            'purchase_cost' => $purchaseCost,
                            'total'         => $total,
                        ];

                        $newItem = PurchaseItem::create($itemData);
                        $processedItemIds[] = $newItem->id;

                        // Add to stock
                        if ($request->status == 1) {
                            $this->generateBatches($newItem, $quantity);
                            $this->updateProductStock($productId, $sku, $quantity, $item_code, $purchase_id);
                        }
                    }
                }
            }

            // Delete items that were removed from the purchase
            $itemsToDelete = array_diff($existingItemIds, $processedItemIds);
            if (!empty($itemsToDelete)) {
                foreach ($itemsToDelete as $itemId) {
                    $item = PurchaseItem::find($itemId);
                    if ($item) {
                        $item->delete();
                    }
                }
            }
        } else {
            // No products in request, delete all items
            $existingItems = PurchaseItem::where('purchase_id', $purchase_id)->get();
            foreach ($existingItems as $item) {
                $item->delete();
            }
        }

        // Update supplier balance
        $supplier = Supplier::findOrFail($supplierId);
        $dueDifference = $request->due_amount - $purchase->due_amount; // new due - existing due

        $previousBalance = $supplier->balance;
        $newBalance = $previousBalance + $dueDifference;

        $supplier->update(['balance' => $newBalance]);

        if ($previousBalance != $newBalance) {
            $type = $previousBalance < $newBalance ? 'debit' : 'credit';

            SupplierTransaction::create([
                'supplier_id'       => $supplier->id,
                'type'              => $type,
                'amount'            => abs($newBalance - $previousBalance),
                'previous_balance'  => $previousBalance,
                'new_balance'       => $newBalance,
                'notes'             => 'Purchase Updated (ID: ' . $purchase->id . ')',
            ]);
        }
        // Update main purchase record
        $purchase->update($purchaseData);

        return redirect()->back()->with('success', 'Purchase updated successfully');
    }

    // Helper method to update product stock
    private function updateProductStock($productId, $sku, $quantityChange, $itemCode = null, $purchaseId = null)
    {
        $product = Product::find($productId);
        if ($product != null) {
            if ($product->has_variant == 1) {
                // Prefer item_code (variant_code) lookup, fall back to variant_sku
                $variant = null;
                if ($itemCode) {
                    $variant = ProductAttribute::where('product_id', $productId)->where('variant_code', $itemCode)->first();
                }
                if (!$variant && $sku) {
                    $variant = ProductAttribute::where('product_id', $productId)->where('variant_sku', $sku)->first();
                }

                if ($variant) {
                }
            }

            // Record StockMovement
            if ($quantityChange != 0) {
                try {
                    \App\Models\StockMovement::create([
                        'product_id'     => $productId,
                        'sku'            => $sku,
                        'item_code'      => $itemCode,
                        'type'           => \App\Models\StockMovement::TYPE_PURCHASE,
                        'quantity'       => $quantityChange,
                        'reference_type' => \App\Models\Purchase::class,
                        'reference_id'   => $purchaseId ?? 0,
                        'status'         => \App\Models\StockMovement::STATUS_COMPLETED,
                    ]);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to log Purchase StockMovement: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Create one PurchaseItemBatch record per unit for a received PurchaseItem.
     * sticker_code format: yymmdd-XXXX (4-digit sequential per day)
     */
    private function generateBatches(PurchaseItem $purchaseItem, int $qty): void
    {
        if ($qty <= 0) return;

        $itemCode = $purchaseItem->item_code;
        if (empty($itemCode)) {
            $product = $purchaseItem->get_product ?? Product::find($purchaseItem->product_id);
            if ($product) {
                if ($purchaseItem->sku) {
                    $variant = ProductAttribute::where('product_id', $product->id)->where('variant_sku', $purchaseItem->sku)->first();
                    $itemCode = $variant ? $variant->variant_code : $product->product_code;
                } else {
                    $itemCode = $product->product_code;
                }
            }
        }

        for ($i = 0; $i < $qty; $i++) {
            PurchaseItemBatch::create([
                'purchase_item_id' => $purchaseItem->id,
                'product_id'       => $purchaseItem->product_id,
                'item_code'        => $itemCode,
                'sticker_code'     => PurchaseItemBatch::generateStickerCode(),
                'invoice_id'       => null,
                'is_sold'          => false,
                'scan_count'       => 0,
            ]);
        }
    }

    /**
     * Show the sticker print page for a received purchase.
     */
    public function printStickers($purchaseId)
    {
        $purchase = Purchase::with(['get_supplier', 'purchase_items.get_product'])->findOrFail($purchaseId);

        // Load all batches for this purchase's items
        $purchaseItemIds = $purchase->purchase_items->pluck('id');

        $batches = PurchaseItemBatch::with(['purchaseItem.get_product'])
            ->whereIn('purchase_item_id', $purchaseItemIds)
            ->orderBy('id')
            ->get();

        $setting = Setting::select('currency_sign')->where('id', 1)->first();

        return view('backEnd.purchase.print_stickers', compact('purchase', 'batches', 'setting'));
    }

    /**
     * Return AJAX modal view for Purchase Item Batches.
     */
    public function ajaxGetPurchaseBatches(Request $request)
    {
        $purchase = Purchase::with(['get_supplier', 'purchase_items.get_product'])->findOrFail($request->id);
        $purchaseItemIds = $purchase->purchase_items->pluck('id');

        $batches = PurchaseItemBatch::with(['purchaseItem.get_product'])
            ->whereIn('purchase_item_id', $purchaseItemIds)
            ->orderBy('id')
            ->get();

        $setting = Setting::select('currency_sign')->where('id', 1)->first();

        return view('backEnd.purchase.batches-view', compact('purchase', 'batches', 'setting'))->render();
    }

    /*public function view($id)
    {

        $data = PurchaseItem::with('get_product')->where('purchase_id', $id)->get();
        //dd($purchaseItem);
        $setting = DB::table('settings')->select('currency_sign')->where('id', 1)->first();
        return view('backEnd.purchase.view', compact('data', 'setting'));
    }*/


    public function ajaxGetPurchaseItems(Request $request)
    {
        //dd($request->all());
        $data = Purchase::with('purchase_items')->find($request->id);
        //dd($data);
        $setting = DB::table('settings')->select('currency_sign')->where('id', 1)->first();
        // dd($product);
        return view('backEnd.purchase.view', compact('data', 'setting'))->render();
    }

    public function ajaxGetProducts(Request $request)
    {
        $product = Product::with('get_product_attributes')->find($request->id);
        // dd($product);
        return view('backEnd.purchase.ajax_products', compact('product'))->render();
    }


    public function getSupplerBalance(Request $request)
    {
        $supplier = Supplier::find($request->supplier_id);
        return number_format($supplier->balance, 2, '.', '');
    }


    public function delete(Request $request)
    {
        $id = $request->id;
        Purchase::find($id)->delete();
        PurchaseItem::where('purchase_id', $request->id)->delete();
        $status = [
            'status' => 'success'
        ];
        return $status;
    }


    public function indexRecive(Request $request)
    {
        $query = Purchase::with(['get_supplier', 'purchase_items.get_product']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('memo_number', 'like', "%{$search}%")
                    ->orWhereHas('get_supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('purchase_items.get_product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $purchases = $query->orderBy('id', 'desc')->paginate($this->paginate_value);
        $setting = Setting::select('currency_sign')->where('id', 1)->first();

        return view('backEnd.purchase.recive-index', compact('purchases', 'setting'));
    }

    public function getPurchaseReciveItems(Request $request)
    {
        $data = Purchase::with(['get_supplier', 'purchase_items.get_product'])->find($request->id);
        $setting = DB::table('settings')->select('currency_sign')->where('id', 1)->first();

        return view('backEnd.purchase.recive-view', compact('data', 'setting'))->render();
    }

    public function ajaxReceive(Request $request)
    {
        // 1. Multiple / Bulk Items Receive
        if ($request->has('items') && is_array($request->items)) {
            $processedCount = 0;
            $purchaseId     = null;

            DB::transaction(function () use ($request, &$processedCount, &$purchaseId) {
                foreach ($request->items as $row) {
                    $itemId      = $row['item_id'] ?? null;
                    $receivedQty = (int) ($row['received'] ?? 0);
                    if (!$itemId || $receivedQty <= 0) continue;

                    $item = PurchaseItem::find($itemId);
                    if (!$item) continue;

                    $remaining    = max(0, $item->purchase_qty - $item->recived_qty);
                    $qtyToReceive = min($remaining, $receivedQty);
                    if ($qtyToReceive <= 0) continue;

                    // Increment received and lot quantity
                    $item->recived_qty += $qtyToReceive;
                    $item->quantity    += $qtyToReceive;
                    $item->save();

                    // Automatically generate PurchaseItemBatch sticker records
                    $this->generateBatches($item, $qtyToReceive);

                    // Record Stock Movement
                    try {
                        \App\Models\StockMovement::create([
                            'product_id'     => $item->product_id,
                            'sku'            => $item->sku,
                            'item_code'      => $item->item_code,
                            'type'           => \App\Models\StockMovement::TYPE_PURCHASE,
                            'quantity'       => $qtyToReceive,
                            'reference_type' => \App\Models\Purchase::class,
                            'reference_id'   => $item->purchase_id,
                            'status'         => \App\Models\StockMovement::STATUS_COMPLETED,
                        ]);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error("Failed to log ajaxReceive StockMovement: " . $e->getMessage());
                    }

                    $purchaseId = $item->purchase_id;
                    $processedCount++;
                }

                if ($purchaseId) {
                    $allReceived = PurchaseItem::where('purchase_id', $purchaseId)
                        ->whereColumn('recived_qty', '<', 'purchase_qty')
                        ->doesntExist();

                    $purchase = Purchase::find($purchaseId);
                    if ($purchase) {
                        $purchase->status = $allReceived ? 1 : 2;
                        $purchase->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => "Successfully received stock and created sticker batches for {$processedCount} item(s)."
            ]);
        }

        // 2. Single Item Receive
        $request->validate([
            'item_id'  => 'required|exists:purchase_items,id',
            'received' => 'required|integer|min:1',
        ]);

        $item = PurchaseItem::findOrFail($request->item_id);

        $remaining = $item->purchase_qty - $item->recived_qty;
        if ($request->received > $remaining) {
            return response()->json([
                'success' => false,
                'message' => 'Received quantity exceeds remaining quantity.'
            ]);
        }

        // Increment received quantity and available quantity
        $item->recived_qty += $request->received;
        $item->quantity    += $request->received;
        $item->save();

        // Automatically generate sticker batches for received quantity
        $this->generateBatches($item, $request->received);

        // Record Stock Movement for receive
        try {
            \App\Models\StockMovement::create([
                'product_id'     => $item->product_id,
                'sku'            => $item->sku,
                'item_code'      => $item->item_code,
                'type'           => \App\Models\StockMovement::TYPE_PURCHASE,
                'quantity'       => $request->received,
                'reference_type' => \App\Models\Purchase::class,
                'reference_id'   => $item->purchase_id,
                'status'         => \App\Models\StockMovement::STATUS_COMPLETED,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Failed to log ajaxReceive StockMovement: " . $e->getMessage());
        }

        // Check if all items for this purchase are fully received
        $purchaseId  = $item->purchase_id;
        $allReceived = PurchaseItem::where('purchase_id', $purchaseId)
            ->whereColumn('recived_qty', '<', 'purchase_qty')
            ->doesntExist();

        // Update Purchase Status (1 = completed, 2 = partially received)
        $purchase = Purchase::find($purchaseId);
        if ($purchase) {
            $purchase->status = $allReceived ? 1 : 2;
            $purchase->save();
        }

        return response()->json([
            'success'      => true,
            'new_received' => $item->recived_qty,
            'remaining'    => $remaining - $request->received,
            'message'      => "Successfully received {$request->received} pcs and created sticker batches."
        ]);
    }

    
    /*──────────────────────────────────────
     | STOCK CONTROL
     *─────────────────────────────────────*/
    public function stockControl()
    {
        $products = Product::where('status', 1)
            ->whereNull('parent_id')
            ->whereNull('combo_products')
            ->where(function ($query) {
                $query->whereHas('purchaseItems')
                    ->orWhereHas('children.purchaseItems');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('backEnd.purchase.stock-control', compact('products'));
    }

    public function stockControlLotsAjax(Request $request)
    {
        $request->validate(['product_id' => 'required|integer']);

        try {
            $productIds = Product::where('id', $request->product_id)
                ->orWhere('parent_id', $request->product_id)->pluck('id');
            $attributes = ProductAttribute::whereIn('product_id', $productIds)->get()->keyBy('variant_sku');
            $decodeIds = fn($value) => array_filter((array) (is_string($value) ? json_decode($value, true) : $value));
            $itemIds = $attributes->flatMap(fn($a) => $decodeIds($a->attribute_item_ids))->unique();
            $names = $itemIds->isEmpty() ? collect() : DB::table('attribute_items')->whereIn('id', $itemIds)->pluck('name', 'id');
            $skuNames = $attributes->mapWithKeys(fn($a) => [
                $a->variant_sku => collect($decodeIds($a->attribute_item_ids))->map(fn($id) => $names->get($id))->filter()->implode(', ') ?: null,
            ]);

            $lots = PurchaseItem::with('purchase:id,memo_number,date')->whereIn('product_id', $productIds)
                ->orderedBySellPriority()->get()
                ->groupBy(fn($item) => $item->purchase_id ? 'p_'.$item->purchase_id : 'item_'.$item->id)
                ->values()->map(function ($items, $index) use ($skuNames) {
                    $first = $items->first();
                    $purchase = $first->purchase;
                    $variants = $items->map(fn($item) => [
                        'id' => $item->id,
                        'sku' => $item->sku ?? '—',
                        'variant_name' => $skuNames->get($item->sku),
                        'available_qty' => max(0, (int) $item->quantity),
                        'unit_price' => (float) $item->purchase_cost,
                    ])->values();
                    $date = $purchase->date ?? null;

                    return [
                        'purchase_id' => $first->purchase_id,
                        'item_ids' => $items->pluck('id')->all(),
                        'voucher_number' => $purchase->memo_number ?? 'N/A',
                        'purchase_date' => $date ? (Carbon::hasFormat($date, 'd M Y') ? $date : Carbon::parse($date)->format('d M Y')) : 'N/A',
                        'sell_priority' => $items->min('sell_priority'),
                        'total_qty' => $variants->sum('available_qty'),
                        'position' => $index + 1,
                        'variants' => $variants,
                    ];
                });

            return response()->json([
                'success' => true,
                'lots' => $lots,
                'total_available_stock' => $lots->sum('total_qty'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function stockControlSavePriority(Request $request)
    {
        $validated = $request->validate([
            'product_id'                 => 'required|integer',
            'priorities'                 => 'required|array',
            'priorities.*.sell_priority' => 'required|integer',
            'priorities.*.item_ids'      => 'nullable|array',
            'priorities.*.item_ids.*'    => 'integer',
            'priorities.*.id'            => 'nullable',
        ]);

        $productIds = Product::where('id', $validated['product_id'])
            ->orWhere('parent_id', $validated['product_id'])
            ->pluck('id');

        try {
            DB::transaction(function () use ($validated, $productIds) {
                foreach ($validated['priorities'] as $row) {
                    $itemIds = [];
                    if (!empty($row['item_ids']) && is_array($row['item_ids'])) {
                        $itemIds = $row['item_ids'];
                    } elseif (!empty($row['id'])) {
                        $itemIds = is_array($row['id']) ? $row['id'] : [$row['id']];
                    }

                    if (!empty($itemIds)) {
                        PurchaseItem::whereIn('id', $itemIds)
                            ->whereIn('product_id', $productIds)
                            ->update(['sell_priority' => $row['sell_priority']]);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Lot priority saved successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save priority: ' . $e->getMessage(),
            ], 500);
        }
    }

}
