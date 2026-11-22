<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use Validator;

class ExpenseController extends Controller
{
    public function __construct()
    {
        $this->paginate_value = 50;
    }

    public function index()
    {
        $expenseCategories = ExpenseCategory::all();
        $paymentMethods = PaymentMethod::where('status', 1)->get();
        $expense = Expense::with('get_expense_category', 'get_payment_method')->orderBy('id','desc')->paginate($this->paginate_value);
        return view('backEnd.expense.index', compact('expense', 'expenseCategories', 'paymentMethods'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $input = array_merge($request->all(),[
                'date' => Carbon::parse($request->date)->format('Y-m-d')
            ]);
            $expense = Expense::create($input);
            return $expense;
        }
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json(['res_status' => 0, 'error' => $validator->errors()->toArray()]);
        } else {
            $input = array_merge($request->all(),[
                'date' => Carbon::parse($request->date)->format('Y-m-d')
            ]);
            $expense = Expense::find($request->id)->update($input);
            return $expense;
        }
    }

    public function delete(Request $request)
    {
        $expense = Expense::find($request->id)->delete();
        return $expense;
    }
}
