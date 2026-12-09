<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);
        abort_if($month < 1 || $month > 12 || $year < 2000 || $year > 2100, 404);

        $budget = $request->user()->budgets()->firstOrNew(['month' => $month, 'year' => $year], ['savings_target' => 0]);
        $budget->load('lines');

        return view('budgets.index', [
            'budget' => $budget,
            'categories' => $request->user()->categories()->where('type', 'expense')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'savings_target' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'planned' => ['array'],
            'planned.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $this->saveBudget($request->user(), $validated);

        return back()->with('status', 'Budget mis à jour.');
    }

    private function saveBudget(User $user, array $validated): void
    {
        DB::transaction(function () use ($user, $validated): void {
            $budget = $user->budgets()->updateOrCreate(
                ['month' => $validated['month'], 'year' => $validated['year']],
                ['savings_target' => $validated['savings_target']]
            );
            $this->saveBudgetLines($budget, $user, $validated['planned'] ?? []);
        });
    }

    private function saveBudgetLines(Budget $budget, User $user, array $plannedAmounts): void
    {
        $categoryIds = $user->categories()->where('type', 'expense')->pluck('id');

        foreach ($categoryIds as $categoryId) {
            $amount = $plannedAmounts[$categoryId] ?? null;
            if ($amount === null || $amount === '') {
                $budget->lines()->where('category_id', $categoryId)->delete();
                continue;
            }

            $budget->lines()->updateOrCreate(
                ['category_id' => $categoryId],
                ['planned_amount' => $amount]
            );
        }
    }
}