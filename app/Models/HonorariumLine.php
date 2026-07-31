<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HonorariumLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'run_id',
        'employee_id',
        'employee_name',
        'position_name',
        'hourly_rate',
        'bank_name',
        'account_number',
        'planned_minutes',
        'worked_minutes',
        'validated_minutes',
        'late_minutes',
        'early_leave_minutes',
        'overtime_minutes',
        'planned_shifts',
        'attended_shifts',
        'absence_count',
        'presence_rate',
        'punctuality_rate',
        'gross_amount',
        'late_penalty_amount',
        'absence_penalty_amount',
        'overtime_bonus_amount',
        'net_amount',
        'observation',
    ];

    protected $casts = [
        'hourly_rate' => 'decimal:2',
        'presence_rate' => 'decimal:2',
        'punctuality_rate' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'late_penalty_amount' => 'decimal:2',
        'absence_penalty_amount' => 'decimal:2',
        'overtime_bonus_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        // Meme traitement que Employee::account_number.
        'account_number' => 'encrypted',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(HonorariumRun::class, 'run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(HonorariumLineDetail::class, 'line_id')->orderBy('sequence');
    }
}
