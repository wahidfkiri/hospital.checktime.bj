<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rate extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'speciality_id',
        'staff_profile_id',
        'occupation_type_id',
        'hourly_rate',
        'is_active',
    ];

    protected $casts = [
        'hourly_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function speciality(): BelongsTo
    {
        return $this->belongsTo(Speciality::class);
    }

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }

    public function occupationType(): BelongsTo
    {
        return $this->belongsTo(OccupationType::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    /**
     * Taux applicable a un contexte donne, du plus specifique au plus general.
     * Retourne null si aucun taux ne correspond: l'appelant se rabat alors sur
     * le taux de base du poste (Position::hourly_rate).
     */
    public static function resolve(
        int $clientId,
        int $occupationTypeId,
        ?int $specialityId = null,
        ?int $staffProfileId = null
    ): ?self {
        $candidates = [
            [$specialityId, $staffProfileId],
            [$specialityId, null],
            [null, $staffProfileId],
            [null, null],
        ];

        foreach ($candidates as [$speciality, $profile]) {
            $rate = self::forClient($clientId)
                ->active()
                ->where('occupation_type_id', $occupationTypeId)
                ->where(fn ($q) => $speciality === null
                    ? $q->whereNull('speciality_id')
                    : $q->where('speciality_id', $speciality))
                ->where(fn ($q) => $profile === null
                    ? $q->whereNull('staff_profile_id')
                    : $q->where('staff_profile_id', $profile))
                ->first();

            if ($rate) {
                return $rate;
            }
        }

        return null;
    }
}
