<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $fillable = ['user_id', 'budget_id', 'month', 'year', 'total_income', 'total_expenses', 'actual_savings', 'savings_target', 'balance'];

    protected function casts(): array
    {
        return ['total_income' => 'decimal:2', 'total_expenses' => 'decimal:2', 'actual_savings' => 'decimal:2', 'savings_target' => 'decimal:2', 'balance' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReportLine::class);
    }
}