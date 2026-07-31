<?php

namespace App\Console\Commands\Honoraire;

use App\Models\Client;
use App\Models\HonorariumSetting;
use App\Support\HonorariumFormat as F;
use Carbon\Carbon;

/**
 * Point 8.2 du CDC : « Ce fichier sera envoyé à chaque personnel par mail,
 * tous les dimanches à 09H ».
 *
 * L'état est mensuel mais l'envoi hebdomadaire (voir PLAN_MAJ_HONORAIRES.md
 * §1.5) : la fiche porte donc sur le mois en cours arrêté au jour de l'envoi.
 */
class SendWeeklyPresence extends HonorariumMailCommand
{
    protected $signature = 'honoraires:send-weekly-presence
                            {--client= : Limiter à un client}
                            {--dry-run : Simuler sans envoyer}
                            {--date= : Date d\'arrêté (Y-m-d), par défaut aujourd\'hui}';

    protected $description = 'Envoi de la fiche de présence et ponctualité à chaque personnel';

    protected function targetsEmployees(): bool
    {
        return true;
    }

    protected function handleClient(Client $client): void
    {
        $asOf = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        $year = $asOf->year;
        $month = $asOf->month;

        $this->line('  Période : ' . F::period($year, $month) . ' au ' . $asOf->format('d/m/Y'));

        $settings = HonorariumSetting::forClient($client->id);
        $signataires = $this->signataires($client);

        foreach ($this->mailableEmployees($client) as $employee) {
            $sheet = $this->honoraria->computeEmployeeMonth($employee, $year, $month, $settings);

            $pdf = $this->renderPdf('honoraire::reports.exports.presence-ponctualite', [
                'client' => $client,
                'year' => $year,
                'month' => $month,
                'sheets' => [$sheet],
                'run' => null,
                'settings' => $settings,
                'signatairePostes' => $signataires,
                'generatedAt' => now(),
            ]);

            $this->send(
                $client,
                $employee->email,
                'Votre fiche de présence et ponctualité — ' . F::period($year, $month),
                'emails.honoraire.weekly-presence',
                [
                    'employeeName' => $sheet['employee_name'],
                    'period' => F::period($year, $month),
                    'asOf' => $asOf->format('d/m/Y'),
                    'presenceRate' => $sheet['presence_rate'],
                    'punctualityRate' => $sheet['punctuality_rate'],
                    'lateMinutes' => $sheet['late_minutes'] + $sheet['early_leave_minutes'],
                    'absenceCount' => $sheet['absence_count'],
                ],
                $pdf,
                sprintf('presence_ponctualite_%04d-%02d.pdf', $year, $month)
            );
        }
    }
}
