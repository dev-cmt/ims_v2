<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Attribute;
use App\Models\AttributeItem;
use Validator;

class AttributeItemController extends Controller
{
    public function index()
    {
        $attributes = Attribute::all();
        $attributeItems = AttributeItem::all();
        return view('backEnd.product.attributeItem.index', compact('attributes', 'attributeItems'));
    }

    public function store(Request $request)
    {
        // dd($request->all);
        $validator = Validator::make($request->all(), [
            'attribute_id' => 'required',
            'name' => 'required',
            'sku' => 'required',
            'price' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $attributeItem = AttributeItem::create($request->all());
            return $attributeItem;
        }
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'attribute_id' => 'required',
            'name' => 'required',
            'sku' => 'required',
            'price' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {

            $attributeItem = AttributeItem::find($request->id)->update($request->all());
            return $attributeItem;
        }
    }

    public function delete(Request $request)
    {
        $attributeItem = AttributeItem::find($request->id)->delete();
        return $attributeItem;
    }
}
