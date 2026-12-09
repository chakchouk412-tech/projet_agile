<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->user()->transactions()->with('category')->latest('transaction_date')->latest('id');
        if ($request->filled('type') && in_array($request->string('type')->toString(), [Transaction::INCOME, Transaction::EXPENSE], true)) {
            $query->where('type', $request->string('type')->toString());
        }

        return view('transactions.index', [
            'transactions' => $query->paginate(12)->withQueryString(),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'transaction_date' => ['required', 'date'],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $request->user()->id)
                    ->where('type', $request->input('type')),
            ],
            'source' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->transactions()->create($validated);

        return back()->with('status', 'Mouvement enregistré.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);
        $transaction->delete();

        return back()->with('status', 'Mouvement supprimé.');
    }
}