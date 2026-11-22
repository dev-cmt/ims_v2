<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PaymentMethod;
use Validator;

class PaymentMethodController extends Controller
{

    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $paymentMethods = PaymentMethod::orderBy('id','desc')->paginate($this->paginate_value);
        return view('backEnd.settings.paymentMethod.index', compact('paymentMethods'));
    }


    public function store(Request $request){
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $paymentMethod = PaymentMethod::create($request->all());
            return $paymentMethod;
        }
    }


    public function update(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {

            $paymentMethod = PaymentMethod::find($request->id)->update($request->all());
            return $paymentMethod;
        }
    }


    public function delete(Request $request)
    {
        $paymentMethod = PaymentMethod::find($request->id)->delete();
        return $paymentMethod;
    }


}
