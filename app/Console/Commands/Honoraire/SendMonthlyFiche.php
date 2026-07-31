<?php

namespace App\Console\Commands\Honoraire;

use App\Models\Client;
use App\Models\HonorariumSetting;
use App\Support\HonorariumFormat as F;
use Carbon\Carbon;

/**
 * Point 8.3 du CDC : « Ce fichier sera envoyé à chaque professeur par mail,
 * tous les 1er jours d'un nouveau mois à 09H ».
 *
 * Exécutée le 1er, la commande porte donc sur le mois écoulé.
 */
class SendMonthlyFiche extends HonorariumMailCommand
{
    protected $signature = 'honoraires:send-monthly-fiche
                            {--client= : Limiter à un client}
                            {--dry-run : Simuler sans envoyer}
                            {--period= : Mois visé (Y-m), par défaut le mois précédent}';

    protected $description = 'Envoi de la fiche de pointage des honoraires à chaque personnel';

    protected function targetsEmployees(): bool
    {
        return true;
    }

    protected function handleClient(Client $client): void
    {
        $period = $this->option('period')
            ? Carbon::createFromFormat('Y-m', $this->option('period'))->startOfMonth()
            : now()->subMonthNoOverflow()->startOfMonth();

        $year = $period->year;
        $month = $period->month;

        $this->line('  Période : ' . F::period($year, $month));

        $settings = HonorariumSetting::forClient($client->id);
        $signataires = $this->signataires($client);

        // Les montants proviennent de la clôture si elle existe.
        $sheets = collect($this->honoraria->sheetsForPeriod($client->id, $year, $month))
            ->keyBy('employee_id');

        foreach ($this->mailableEmployees($client) as $employee) {
            $sheet = $sheets->get($employee->id);

            if (!$sheet) {
                continue;
            }

            $pdf = $this->renderPdf('honoraire::reports.exports.fiche-pointage', [
                'client' => $client,
                'year' => $year,
                'month' => $month,
                'sheets' => [$sheet],
                'run' => null,
                'settings' => $settings,
                'signatairePostes' => $signataires,
                'generatedAt' => now(),
            ], 'landscape');

            $this->send(
                $client,
                $employee->email,
                'Votre fiche de pointage des honoraires — ' . F::period($year, $month),
                'emails.honoraire.monthly-fiche',
                [
                    'employeeName' => $sheet['employee_name'],
                    'period' => F::period($year, $month),
                    'validatedDuration' => F::duration($sheet['validated_minutes']),
                    'gross' => F::money($sheet['gross_amount']),
                    'latePenalty' => F::money($sheet['late_penalty_amount']),
                    'absencePenalty' => F::money($sheet['absence_penalty_amount']),
                    'overtimeBonus' => F::money($sheet['overtime_bonus_amount']),
                    'net' => F::money($sheet['net_amount']),
                ],
                $pdf,
                sprintf('fiche_honoraires_%04d-%02d.pdf', $year, $month)
            );
        }
    }
}
