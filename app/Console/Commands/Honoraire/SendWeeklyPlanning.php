<?php

namespace App\Console\Commands\Honoraire;

use App\Models\Client;
use App\Support\HonorariumFormat as F;
use Carbon\Carbon;

/**
 * Point 6.2 du CDC : « envoyer le planning de la semaine le Dimanche à 10h
 * par mail à chaque personnel ».
 *
 * Envoyé le dimanche, le planning porte donc sur la semaine qui commence
 * le lendemain.
 */
class SendWeeklyPlanning extends HonorariumMailCommand
{
    protected $signature = 'honoraires:send-weekly-planning
                            {--client= : Limiter à un client}
                            {--dry-run : Simuler sans envoyer}
                            {--week= : Lundi de la semaine visée (Y-m-d), par défaut la semaine à venir}';

    protected $description = 'Envoi du planning hebdomadaire des honoraires à chaque personnel';

    protected function targetsEmployees(): bool
    {
        return true;
    }

    protected function handleClient(Client $client): void
    {
        $weekStart = $this->option('week')
            ? Carbon::parse($this->option('week'))->startOfWeek(Carbon::MONDAY)
            : now()->addDay()->startOfWeek(Carbon::MONDAY);

        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        $this->line("  Semaine du {$weekStart->format('d/m/Y')} au {$weekEnd->format('d/m/Y')}");

        $plannings = collect($this->honoraria->weeklyPlanning($client->id, $weekStart))
            ->keyBy('employee_id');

        foreach ($this->mailableEmployees($client) as $employee) {
            $planning = $plannings->get($employee->id);

            if (!$planning) {
                continue;
            }

            $pdf = $this->renderPdf('honoraire::reports.exports.planning-hebdo', [
                'client' => $client,
                'plannings' => [$planning],
                'weekStart' => $weekStart,
                'weekEnd' => $weekEnd,
                'signatairePostes' => $this->signataires($client),
                'generatedAt' => now(),
            ]);

            $this->send(
                $client,
                $employee->email,
                'Votre planning du ' . $weekStart->format('d/m/Y') . ' au ' . $weekEnd->format('d/m/Y'),
                'emails.honoraire.weekly-planning',
                [
                    'employeeName' => $planning['employee_name'],
                    'weekStart' => $weekStart->format('d/m/Y'),
                    'weekEnd' => $weekEnd->format('d/m/Y'),
                    'shiftCount' => count($planning['shifts']),
                    'totalDuration' => F::duration($planning['total_minutes']),
                ],
                $pdf,
                'planning_' . $weekStart->format('Y-m-d') . '.pdf'
            );
        }
    }
}
