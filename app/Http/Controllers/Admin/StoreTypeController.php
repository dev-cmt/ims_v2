<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StoreType;
use Validator;

class StoreTypeController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $storeTypes = StoreType::orderBy('id','desc')->paginate($this->paginate_value);
        return view('backEnd.settings.storeType.index', compact('storeTypes'));
    }


    public function store(Request $request){
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $storeType = StoreType::create($request->all());
            return $storeType;
        }
    }


    public function update(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {

            $storeType = StoreType::find($request->id)->update($request->all());
            return $storeType;
        }
    }


    public function delete(Request $request)
    {
        $storeType = StoreType::find($request->id)->delete();
        return $storeType;
    }
}
