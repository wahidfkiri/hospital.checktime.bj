<?php

namespace App\Models;

use App\Reports\PresencePonctualiteColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modele d'edition d'un rapport : les colonnes qu'un client veut voir sortir
 * sur son PDF, et quelques options de mise en page.
 *
 * Chaque modele appartient a un client ; aucune requete ne doit omettre le
 * filtre `client_id`, sans quoi un client verrait les modeles d'un autre.
 */
class ReportTemplate extends Model
{
    protected $fillable = [
        'client_id',
        'report_key',
        'name',
        'description',
        'columns',
        'options',
        'is_default',
        'created_by',
    ];

    protected $casts = [
        'columns' => 'array',
        'options' => 'array',
        'is_default' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeForReport(Builder $query, string $reportKey): Builder
    {
        return $query->where('report_key', $reportKey);
    }

    /**
     * Colonnes du modele, debarrassees des cles devenues inconnues (une colonne
     * retiree du catalogue ne doit pas casser un modele enregistre).
     *
     * @return array<int, string>
     */
    public function resolvedColumns(): array
    {
        $colonnes = PresencePonctualiteColumns::sanitize($this->columns ?? []);

        return $colonnes ?: PresencePonctualiteColumns::defaultKeys();
    }

    public function resolvedOptions(): array
    {
        return PresencePonctualiteColumns::normalizeOptions($this->options);
    }

    /**
     * Designe ce modele comme celui propose d'office, en retirant la marque aux
     * autres modeles du meme client et du meme rapport.
     */
    public function markAsDefault(): void
    {
        static::forClient($this->client_id)
            ->forReport($this->report_key)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        $this->forceFill(['is_default' => true])->save();
    }

    /**
     * Garantit qu'un client dispose toujours d'au moins un modele.
     *
     * Le modele livre reproduit l'edition d'origine : l'export reste donc
     * identique tant que personne n'a rien parametre.
     */
    public static function ensureDefaultFor(int $clientId, string $reportKey = PresencePonctualiteColumns::REPORT_KEY): self
    {
        $existant = static::forClient($clientId)->forReport($reportKey)
            ->orderByDesc('is_default')->orderBy('id')->first();

        if ($existant) {
            return $existant;
        }

        return static::create([
            'client_id' => $clientId,
            'report_key' => $reportKey,
            'name' => 'Modèle standard',
            'description' => "Reprend la présentation d'origine du rapport.",
            'columns' => PresencePonctualiteColumns::defaultKeys(),
            'options' => PresencePonctualiteColumns::normalizeOptions(null),
            'is_default' => true,
        ]);
    }

    /**
     * Modele a utiliser pour un export : celui demande s'il appartient bien au
     * client, sinon celui par defaut.
     */
    public static function resolveFor(int $clientId, $templateId = null, string $reportKey = PresencePonctualiteColumns::REPORT_KEY): self
    {
        if (!empty($templateId)) {
            $modele = static::forClient($clientId)->forReport($reportKey)->find($templateId);

            if ($modele) {
                return $modele;
            }
        }

        return static::ensureDefaultFor($clientId, $reportKey);
    }
}
