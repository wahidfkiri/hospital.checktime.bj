<?php
// app/Models/Setting.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'email',
        // Copie du jeton d'API biométrique. `access_configs.general_token`
        // reste la valeur de référence : toute écriture passe par
        // App\Support\ClientApiToken, qui tient les deux tables alignées.
        'general_token',
        'email_is_active',
        'email_employees_is_active',
        'sms_is_active',
        'sms_credit',
    ];

    protected $casts = [
        'email_is_active' => 'boolean',
        'sms_is_active' => 'boolean',
        'email_employees_is_active' => 'boolean',
        'sms_credit' => 'integer',
    ];

    /**
     * Get the client that owns the setting
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        if ($column === 'sms_credit') {
            $newValue = max(0, $this->sms_credit - $amount);
            $this->sms_credit = $newValue;
            $this->save();
            return $this;
        }
        
        // For other columns, use parent method
        return parent::decrement($column, $amount, $extra);
    }

    /**
     * Tolérance de retard (minutes) appliquée par les rapports. Aucun réglage
     * n'existe pour l'instant (la table settings n'est pas en clé/valeur).
     */
    public static function lateToleranceMinutes(): int
    {
        return 0;
    }

}