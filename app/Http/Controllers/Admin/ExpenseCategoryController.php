<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ExpenseCategory;
use Validator;

class ExpenseCategoryController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $expenseCategories = ExpenseCategory::orderBy('id','desc')->paginate($this->paginate_value);
        return view('backEnd.expenseCategory.index', compact('expenseCategories'));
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
            $expenseCategory = ExpenseCategory::create($request->all());
            return $expenseCategory;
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

            $expenseCategory = ExpenseCategory::find($request->id)->update($request->all());
            return $expenseCategory;
        }
    }


    public function delete(Request $request)
    {
        $expenseCategory = ExpenseCategory::find($request->id)->delete();
        return $expenseCategory;
    }
}
