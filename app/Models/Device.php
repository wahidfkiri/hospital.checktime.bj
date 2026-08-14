<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Device extends Model
{
    protected $fillable = ['client_id','device_sn','ip','alias','terminal_name','area_name','last_sync','last_synced_at'];

    protected $casts = [
        'alias' => 'encrypted',
        'terminal_name' => 'encrypted',
        'area_name' => 'encrypted',
        'ip' => 'encrypted',
        // Non chiffrees : le statut se calcule en SQL, ce que le chiffrement
        // applicatif rendrait impossible.
        'last_sync' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Delai sans activite au-dela duquel le terminal est declare hors ligne.
     */
    public static function offlineAfterSeconds(): int
    {
        return (int) config('checktime.devices.offline_after', 180);
    }

    /**
     * Instant pivot : une activite anterieure signifie « hors ligne ».
     *
     * Expose separement pour que le badge affiche et le filtre SQL partagent
     * exactement la meme definition.
     */
    public static function onlineSince(): Carbon
    {
        return now()->subSeconds(static::offlineAfterSeconds());
    }

    /**
     * `last_sync` porte la derniere activite remontee par le terminal lui-meme,
     * convertie en UTC a l'enregistrement. C'est elle qui dit si l'appareil
     * repond encore, et non `last_synced_at` qui date notre propre passage.
     */
    public function isOnline(): bool
    {
        return $this->last_sync !== null
            && $this->last_sync->greaterThanOrEqualTo(static::onlineSince());
    }
}
