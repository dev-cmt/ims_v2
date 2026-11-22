<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourierController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $couriers = Courier::paginate($this->paginate_value);
        //dd($couriers);
        return view('backEnd.couriers.index', compact('couriers'));
    }

    public function Store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $category = Courier::create($request->all());
            return $category;
        }
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $category = Courier::find($request->id)->update($request->all());
            return $category;
        }
    }

    public function delete(Request $request)
    {
        $category = Courier::find($request->id)->delete();
        return $category;
    }

    public function codUpdate(Request $request)
    {
        Courier::find($request->id)->update([
            'cod_charge_percentage' => $request->cod_charge_percentage
        ]);
        return back()->with('success','COD Updated Successfully');
    }

    public function statusToggle(Request $request)
    {
        $courier = Courier::find($request->id);
        if ($courier) {
            $courier->status = $request->status;
            $courier->save();
            return response()->json([
                'res_status' => 1,
                'status' => $courier->status,
                'message' => 'Courier status updated successfully'
            ]);
        }
        return response()->json(['res_status' => 0, 'message' => 'Courier not found']);
    }
}
