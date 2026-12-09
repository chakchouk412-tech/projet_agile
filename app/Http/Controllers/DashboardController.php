<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $monthlyTotals = $this->monthlyTotals($user, $start, $end);
        $budget = $user->budgets()->firstOrNew(
            ['month' => $start->month, 'year' => $start->year],
            ['savings_target' => 0]
        );

        return view('dashboard', [
            'income' => $monthlyTotals['income'],
            'expenses' => $monthlyTotals['expenses'],
            'budget' => $budget,
            'recent' => $this->recentTransactions($user),
            'categoryTotals' => $this->categoryExpenseTotals($user, $start, $end),
            'weeklyFlow' => $this->weeklyFlow($user),
        ]);
    }

    private function monthlyTotals(User $user, Carbon $start, Carbon $end): array
    {
        $transactions = $user->transactions()->whereBetween('transaction_date', [$start, $end]);

        return [
            'income' => (clone $transactions)->where('type', Transaction::INCOME)->sum('amount'),
            'expenses' => (clone $transactions)->where('type', Transaction::EXPENSE)->sum('amount'),
        ];
    }

    private function recentTransactions(User $user): Collection
    {
        return $user->transactions()
            ->with('category')
            ->latest('transaction_date')
            ->latest('id')
            ->limit(6)
            ->get();
    }

    private function categoryExpenseTotals(User $user, Carbon $start, Carbon $end): Collection
    {
        return $user->transactions()
            ->where('type', Transaction::EXPENSE)
            ->whereBetween('transaction_date', [$start, $end])
            ->selectRaw('category_id, SUM(amount) as total')
            ->with('category:id,name')
            ->groupBy('category_id')
            ->get();
    }

    private function weeklyFlow(User $user): Collection
    {
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = Carbon::now();
        $transactions = $user->transactions()
            ->whereBetween('transaction_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get(['amount', 'transaction_date', 'type']);
        $dailyTransactions = $transactions->groupBy(
            fn (Transaction $transaction) => $transaction->transaction_date->toDateString()
        );

        return $this->addWeeklyFlowHeights($this->weeklyFlowDays($weekStart, $dailyTransactions));
    }

    private function weeklyFlowDays(Carbon $weekStart, Collection $dailyTransactions): Collection
    {
        return collect(range(0, 6))->map(function (int $offset) use ($weekStart, $dailyTransactions): array {
            $date = $weekStart->copy()->addDays($offset);
            $transactions = $dailyTransactions->get($date->toDateString(), collect());

            return [
                'label' => $date->translatedFormat('D'),
                'is_today' => $date->isToday(),
                'income' => (float) $transactions->where('type', Transaction::INCOME)->sum('amount'),
                'expenses' => (float) $transactions->where('type', Transaction::EXPENSE)->sum('amount'),
            ];
        });
    }

    private function addWeeklyFlowHeights(Collection $weeklyFlow): Collection
    {
        $maxFlow = max((float) $weeklyFlow->max('income'), (float) $weeklyFlow->max('expenses'), 1);

        return $weeklyFlow->map(fn (array $day): array => $day + [
            'income_height' => $day['income'] > 0 ? max(4, $day['income'] / $maxFlow * 100) : 0,
            'expense_height' => $day['expenses'] > 0 ? max(4, $day['expenses'] / $maxFlow * 100) : 0,
        ]);
    }
}