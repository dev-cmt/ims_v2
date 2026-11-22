<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;
use App\Models\Customer;
use Validator;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $customers = Customer::with('get_store')->orderBy('id', 'desc')->paginate($this->paginate_value);
        $stores = DB::table('stores')->where('status', 1)->pluck('name', 'id');
        return view('backEnd.customer.index', compact('customers', 'stores'));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'phone' => 'required',
            'balance' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $request_all = $request->all();
            $request_all['is_wholesale'] = $request->has('is_wholesale') ? 1 : 0;
            if (!empty($request_all['store'])) {
                $request_all['store_id'] = is_array($request_all['store']) ? ($request_all['store'][0] ?? null) : $request_all['store'];
            }
            DB::transaction(function () use ($request_all) {
                return Customer::create($request_all);
            });
            return response()->json(['res_status' => 1, 'message' => 'Customer created successfully']);
        }
    }

    public function update(Request $request)
    {
        // dd($request->all())
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'phone' => 'required',
            'balance' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $request_all = $request->all();
            $request_all['is_wholesale'] = $request->has('is_wholesale') ? 1 : 0;
            if (!empty($request_all['store'])) {
                $request_all['store_id'] = is_array($request_all['store']) ? ($request_all['store'][0] ?? null) : $request_all['store'];
            }
            DB::transaction(function () use ($request_all) {
                $customer = Customer::find($request_all['id']);
                if ($customer) {
                    $customer->update($request_all);
                }
                return $customer;
            });
            return response()->json(['res_status' => 1, 'message' => 'Customer updated successfully']);
        }
    }

    public function delete(Request $request)
    {
        $customer = Customer::find($request->id)->delete();
        return $customer;
    }
}
