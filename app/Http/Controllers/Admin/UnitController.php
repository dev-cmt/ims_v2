<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Unit;
use Validator;

class UnitController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $units = Unit::orderBy('id', 'desc')->paginate($this->paginate_value);
        return view('backEnd.product.unit.index', compact('units'));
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
            $unit = Unit::create($request->all());
            return $unit;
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

            $unit = Unit::find($request->id)->update($request->all());
            return $unit;
        }
    }

    public function delete(Request $request)
    {
        $unit = Unit::find($request->id)->delete();
        return $unit;
    }
}
