<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HonorariumSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'penalty_enabled',
        'absence_count_threshold',
        'absence_penalty_percent',
        'late_minutes_threshold',
        'late_penalty_percent',
        'overtime_enabled',
        'overtime_minutes_threshold',
        'overtime_bonus_percent',
        'penalty_mode',
        'punch_tolerance_minutes',
    ];

    protected $casts = [
        'penalty_enabled' => 'boolean',
        'overtime_enabled' => 'boolean',
        'absence_count_threshold' => 'integer',
        'late_minutes_threshold' => 'integer',
        'overtime_minutes_threshold' => 'integer',
        'punch_tolerance_minutes' => 'integer',
        'absence_penalty_percent' => 'decimal:2',
        'late_penalty_percent' => 'decimal:2',
        'overtime_bonus_percent' => 'decimal:2',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Parametres du client, crees aux valeurs du CDC s'ils n'existent pas.
     */
    public static function forClient(int $clientId): self
    {
        return self::firstOrCreate(['client_id' => $clientId]);
    }
}
