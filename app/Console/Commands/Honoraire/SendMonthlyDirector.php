<?php

namespace App\Console\Commands\Honoraire;

use App\Models\Client;
use App\Models\HonorariumRun;
use App\Models\HonorariumSetting;
use App\Support\HonorariumFormat as F;
use Carbon\Carbon;

/**
 * Point 8.4 du CDC : « Ce fichier sera envoyé au Directeur par mail,
 * tous les 1er jours d'un nouveau mois à 10H ».
 *
 * Exécutée le 1er, la commande porte donc sur le mois écoulé.
 */
class SendMonthlyDirector extends HonorariumMailCommand
{
    protected $signature = 'honoraires:send-monthly-director
                            {--client= : Limiter à un client}
                            {--dry-run : Simuler sans envoyer}
                            {--period= : Mois visé (Y-m), par défaut le mois précédent}';

    protected $description = "Envoi du point d'assiduité et du montant total des honoraires au Directeur";

    protected function targetsEmployees(): bool
    {
        return false;
    }

    protected function handleClient(Client $client): void
    {
        $period = $this->option('period')
            ? Carbon::createFromFormat('Y-m', $this->option('period'))->startOfMonth()
            : now()->subMonthNoOverflow()->startOfMonth();

        $year = $period->year;
        $month = $period->month;

        $recipient = $this->directorEmail($client);

        if (!$recipient) {
            $this->warn('  Aucune adresse de direction exploitable : ignoré.');
            $this->skipped++;

            return;
        }

        $sheets = $this->honoraria->sheetsForPeriod($client->id, $year, $month);

        if (empty($sheets)) {
            $this->warn('  Aucune donnée sur la période : ignoré.');
            $this->skipped++;

            return;
        }

        $run = HonorariumRun::forClient($client->id)->forPeriod($year, $month)->first();

        $pdf = $this->renderPdf('honoraire::reports.exports.assiduite', [
            'client' => $client,
            'year' => $year,
            'month' => $month,
            'sheets' => $sheets,
            'run' => $run,
            'settings' => HonorariumSetting::forClient($client->id),
            'signatairePostes' => $this->signataires($client),
            'generatedAt' => now(),
        ], 'landscape');

        $this->send(
            $client,
            $recipient,
            "Point d'assiduité et honoraires — " . F::period($year, $month),
            'emails.honoraire.monthly-director',
            [
                'directorName' => $client->directeur,
                'period' => F::period($year, $month),
                'employeeCount' => count($sheets),
                'absenceCount' => array_sum(array_column($sheets, 'absence_count')),
                'gross' => F::money(array_sum(array_column($sheets, 'gross_amount'))),
                'net' => F::money(array_sum(array_column($sheets, 'net_amount'))),
                'runStatus' => $run?->status ?? 'none',
            ],
            $pdf,
            sprintf('point_assiduite_%04d-%02d.pdf', $year, $month)
        );
    }
}
