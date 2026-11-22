<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethod;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ShippingMethodController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    /**
     * Display a listing of shipping methods.
     */
    public function index(Request $request)
    {
        $query = ShippingMethod::with('store')->orderBy('id', 'desc');

        if ($request->filled('store_id')) {
            if ($request->store_id === 'global') {
                $query->whereNull('store_id');
            } else {
                $query->where('store_id', $request->store_id);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $shippingMethods = $query->paginate($this->paginate_value)->withQueryString();
        $stores = Store::where('status', 1)->select('id', 'name')->get();

        return view('backEnd.settings.shippingMethod.index', compact('shippingMethods', 'stores'));
    }

    /**
     * Store a newly created shipping method.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'amount'   => 'required|numeric|min:0',
            'status'   => 'required|in:0,1',
            'store_id' => 'nullable|exists:stores,id',
            'type'     => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'res_status' => 0,
                'error'      => $validator->errors()->toArray(),
            ]);
        }

        $data = [
            'name'     => $request->name,
            'amount'   => $request->amount,
            'status'   => $request->status,
            'store_id' => $request->filled('store_id') ? $request->store_id : null,
            'type'     => $request->filled('type') ? $request->type : null,
        ];

        $shippingMethod = ShippingMethod::create($data);

        return response()->json([
            'res_status' => 1,
            'message'    => 'Shipping Method created successfully.',
            'data'       => $shippingMethod,
        ]);
    }

    /**
     * Update the specified shipping method.
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'       => 'required|exists:shipping_methods,id',
            'name'     => 'required|string|max:255',
            'amount'   => 'required|numeric|min:0',
            'status'   => 'required|in:0,1',
            'store_id' => 'nullable|exists:stores,id',
            'type'     => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'res_status' => 0,
                'error'      => $validator->errors()->toArray(),
            ]);
        }

        $shippingMethod = ShippingMethod::find($request->id);
        if (!$shippingMethod) {
            return response()->json([
                'res_status' => 0,
                'message'    => 'Shipping Method not found.',
            ], 404);
        }

        $shippingMethod->update([
            'name'     => $request->name,
            'amount'   => $request->amount,
            'status'   => $request->status,
            'store_id' => $request->filled('store_id') ? $request->store_id : null,
            'type'     => $request->filled('type') ? $request->type : null,
        ]);

        return response()->json([
            'res_status' => 1,
            'message'    => 'Shipping Method updated successfully.',
            'data'       => $shippingMethod,
        ]);
    }

    /**
     * Delete the specified shipping method.
     */
    public function delete(Request $request)
    {
        $shippingMethod = ShippingMethod::find($request->id);
        if ($shippingMethod) {
            $shippingMethod->delete();

            return response()->json([
                'res_status' => 1,
                'message'    => 'Shipping Method deleted successfully.',
            ]);
        }

        return response()->json([
            'res_status' => 0,
            'message'    => 'Shipping Method not found.',
        ], 404);
    }

    /**
     * Toggle status of shipping method.
     */
    public function statusToggle(Request $request)
    {
        $shippingMethod = ShippingMethod::find($request->id);
        if ($shippingMethod) {
            $shippingMethod->status = $shippingMethod->status == 1 ? 0 : 1;
            $shippingMethod->save();

            return response()->json([
                'res_status' => 1,
                'status'     => $shippingMethod->status,
                'message'    => 'Status updated successfully.',
            ]);
        }

        return response()->json([
            'res_status' => 0,
            'message'    => 'Shipping Method not found.',
        ], 404);
    }
}
