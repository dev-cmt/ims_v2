<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Brand;
use Validator;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::all();
        return view('backEnd.product.brand.index', compact('brands'));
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
            $brand = Brand::create($request->all());
            return $brand;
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

            $brand = Brand::find($request->id)->update($request->all());
            return $brand;
        }
    }

    public function delete(Request $request)
    {
        $brand = Brand::find($request->id)->delete();
        return $brand;
    }
}
