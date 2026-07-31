<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HonorariumLineDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'line_id',
        'sequence',
        'planned_start',
        'planned_end',
        'actual_start',
        'actual_end',
        'planned_minutes',
        'validated_minutes',
        'late_minutes',
        'early_leave_minutes',
        'overtime_minutes',
        'is_absence',
        'occupation_type_id',
        'hourly_rate',
        'amount',
        'observation',
    ];

    protected $casts = [
        'planned_start' => 'datetime',
        'planned_end' => 'datetime',
        'actual_start' => 'datetime',
        'actual_end' => 'datetime',
        'is_absence' => 'boolean',
        'hourly_rate' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(HonorariumLine::class, 'line_id');
    }

    public function occupationType(): BelongsTo
    {
        return $this->belongsTo(OccupationType::class);
    }
}
