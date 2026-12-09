<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['category_name', 'planned_amount', 'actual_amount', 'variance'];

    protected function casts(): array
    {
        return ['planned_amount' => 'decimal:2', 'actual_amount' => 'decimal:2', 'variance' => 'decimal:2'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}