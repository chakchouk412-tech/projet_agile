<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Report;
use App\Models\ReportLine;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportGenerator
{
    public function generate(int $userId, int $month, int $year): Report
    {
        $reportPreview = $this->preview($userId, $month, $year);

        return DB::transaction(fn (): Report => $this->save($reportPreview));
    }

    public function preview(int $userId, int $month, int $year): Report
    {
        $budget = $this->budgetForPeriod($userId, $month, $year);
        $transactions = $this->transactionsForPeriod($userId, $month, $year);
        $income = (float) $transactions->where('type', Transaction::INCOME)->sum('amount');
        $expenses = (float) $transactions->where('type', Transaction::EXPENSE)->sum('amount');
        $savingsTarget = (float) ($budget?->savings_target ?? 0);
        $report = new Report([
            'user_id' => $userId,
            'budget_id' => $budget?->id,
            'month' => $month,
            'year' => $year,
            'total_income' => $income,
            'total_expenses' => $expenses,
            'actual_savings' => $income - $expenses,
            'savings_target' => $savingsTarget,
            'balance' => $income - $expenses,
        ]);
        $report->setRelation('lines', $this->reportLines($transactions, $budget));

        return $report;
    }

    private function budgetForPeriod(int $userId, int $month, int $year): ?Budget
    {
        return Budget::with('lines.category')
            ->where('user_id', $userId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();
    }

    private function transactionsForPeriod(int $userId, int $month, int $year): Collection
    {
        return Transaction::with('category')
            ->where('user_id', $userId)
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->get();
    }

    private function reportLines(Collection $transactions, ?Budget $budget): Collection
    {
        $expenses = $transactions->where('type', Transaction::EXPENSE);
        $plannedByCategory = $budget?->lines->keyBy('category_id') ?? collect();
        $categoryIds = $expenses->pluck('category_id')
            ->merge($plannedByCategory->keys())
            ->filter()
            ->unique();

        return $categoryIds->map(
            fn (int|string $categoryId): ReportLine => $this->reportLine($categoryId, $expenses, $plannedByCategory)
        );
    }

    private function reportLine(int|string $categoryId, Collection $expenses, Collection $plannedByCategory): ReportLine
    {
        $category = $expenses->firstWhere('category_id', $categoryId)?->category
            ?? $plannedByCategory->get($categoryId)?->category;
        $actual = (float) $expenses->where('category_id', $categoryId)->sum('amount');
        $planned = (float) ($plannedByCategory->get($categoryId)?->planned_amount ?? 0);

        return new ReportLine([
            'category_name' => $category?->name ?? 'Sans catégorie',
            'planned_amount' => $planned,
            'actual_amount' => $actual,
            'variance' => $actual - $planned,
        ]);
    }

    private function save(Report $preview): Report
    {
        $report = Report::query()->updateOrCreate(
            ['user_id' => $preview->user_id, 'month' => $preview->month, 'year' => $preview->year],
            $this->reportAttributes($preview)
        );
        $report->lines()->delete();
        $report->lines()->createMany(
            $preview->lines->map(fn (ReportLine $line): array => $this->lineAttributes($line))->all()
        );

        return $report->load('lines');
    }

    private function reportAttributes(Report $report): array
    {
        return [
            'budget_id' => $report->budget_id,
            'total_income' => $report->total_income,
            'total_expenses' => $report->total_expenses,
            'actual_savings' => $report->actual_savings,
            'savings_target' => $report->savings_target,
            'balance' => $report->balance,
        ];
    }

    private function lineAttributes(ReportLine $line): array
    {
        return [
            'category_name' => $line->category_name,
            'planned_amount' => $line->planned_amount,
            'actual_amount' => $line->actual_amount,
            'variance' => $line->variance,
        ];
    }
}