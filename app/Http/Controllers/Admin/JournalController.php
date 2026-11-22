<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\Account;
use DB;

class JournalController extends Controller
{
    public function index()
    {
        $journals = JournalEntry::with('items.account')->paginate(10);
        $accounts = Account::all();
        $selectJournals = JournalEntry::select('description')->groupBy('description')->pluck('description');
        return view('backEnd.journal.index', compact('journals', 'accounts', 'selectJournals'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'entry_date' => 'required|date',
            'description' => 'nullable|string',
            'accounts.*' => 'required|exists:accounts,id',
            'types.*' => 'required|in:debit,credit',
            'amounts.*' => 'required|numeric|min:0.01'
        ]);

        DB::transaction(function () use ($request) {
            $journal = JournalEntry::create([
                'entry_date' => $request->entry_date,
                'description' => $request->description,
            ]);

            foreach ($request->accounts as $key => $account_id) {
                $type = $request->types[$key];
                $amount = $request->amounts[$key];

                JournalEntryItem::create([
                    'journal_entry_id' => $journal->id,
                    'account_id' => $account_id,
                    'type' => $type,
                    'amount' => $amount
                ]);

                // Update account balance
                $account = Account::find($account_id);
                if ($type == 'debit') $account->balance += $amount;
                else $account->balance -= $amount;
                $account->save();
            }
        });

        return response()->json(['res_status' => 1, 'message' => 'Journal entry recorded successfully']);
    }


    // Update existing journal
    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:journal_entries,id',
            'entry_date' => 'required|date',
            'description' => 'nullable|string',
            'accounts.*' => 'required|exists:accounts,id',
            'types.*' => 'required|in:debit,credit',
            'amounts.*' => 'required|numeric|min:0.01'
        ]);

        DB::transaction(function() use($request) {
            $journal = JournalEntry::findOrFail($request->id);

            // Reverse old journal items balances
            foreach($journal->items as $item){
                $account = Account::find($item->account_id);
                if($item->type == 'debit') $account->balance -= $item->amount;
                else $account->balance += $item->amount;
                $account->save();
            }

            // Update journal entry
            $journal->update([
                'entry_date' => $request->entry_date,
                'description' => $request->description,
            ]);

            // Delete old items
            $journal->items()->delete();

            // Insert new items and update balances
            foreach($request->accounts as $key => $account_id){
                $type = $request->types[$key];
                $amount = $request->amounts[$key];

                JournalEntryItem::create([
                    'journal_entry_id' => $journal->id,
                    'account_id' => $account_id,
                    'type' => $type,
                    'amount' => $amount,
                ]);

                $account = Account::find($account_id);
                if($type == 'debit') $account->balance += $amount;
                else $account->balance -= $amount;
                $account->save();
            }
        });

        return response()->json(['res_status'=>1, 'message'=>'Journal entry updated successfully']);
    }


    // Delete journal entry
    public function delete($id)
    {
        $journal = JournalEntry::findOrFail($id);
        $journal->items()->delete();
        $journal->delete();

        return redirect()->back()->with('success', 'Journal Entry Deleted Successfully!');
    }
}
