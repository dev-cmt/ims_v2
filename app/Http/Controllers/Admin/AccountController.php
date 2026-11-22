<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Account;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::paginate(10);
        return view('backEnd.account.index', compact('accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:accounts,name',
            'type' => 'required|in:asset,liability,equity,revenue,expense'
        ]);

        Account::create($request->all());
        return response()->json(['res_status' => 1, 'message' => 'Account added successfully']);
    }

    public function update(Request $request)
    {
        $account = Account::find($request->id);
        $account->update($request->only('name', 'type'));
        return response()->json(['res_status' => 1, 'message' => 'Account updated successfully']);
    }

    public function destroy($id)
    {
        Account::destroy($id);
        return response()->json(['res_status' => 1, 'message' => 'Account deleted successfully']);
    }
}
