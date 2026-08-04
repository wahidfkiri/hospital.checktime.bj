<?php

namespace App\Console;

use App\Jobs\SyncZonesJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
{
    // Synchronisation automatique toutes les heures
    $schedule->job(new SyncZonesJob(), 'zones', 'database')->hourly();
    
    // Synchronisation forcée tous les jours à 2h du matin
    $schedule->job(new SyncZonesJob(null, true), 'zones-high', 'database')->dailyAt('02:00');
    
    // Nettoyage hebdomadaire
    $schedule->command('zones:cleanup')->weekly();
    
    /*
     * Traitement de la file.
     *
     * En hébergement mutualisé, faute de pouvoir maintenir un processus, on
     * lance un worker éphémère chaque minute.
     *
     * Sur un serveur dédié ou un VPS, préférez un worker permanent géré par
     * systemd : il démarre plus vite, redémarre seul, et surtout il traite les
     * messages dans UN SEUL processus — condition nécessaire à l'espacement des
     * envois Mailtrap, qui est par processus.
     *
     * Poser QUEUE_WORKER_VIA_SCHEDULER=false dans .env lorsqu'un worker
     * systemd est en place, sous peine d'avoir deux workers concurrents.
     */
    if (env('QUEUE_WORKER_VIA_SCHEDULER', true)) {
        $schedule->command('queue:work --stop-when-empty')
            ->everyMinute()
            ->withoutOverlapping();
    }

        $schedule->command('attendance:send-weekly-reports')
        ->weeklyOn(Schedule::SATURDAY, '9:00')
        ->timezone('Africa/Casablanca'); 

         $schedule->command('reports:send-monthly-rh')
        ->monthlyOn(31, '9:00') // S'exécutera le 31 à 17h
        ->timezone('Africa/Casablanca');
        
         $schedule->command('attendance:send-weekly-sms')
        ->weeklyOn(Schedule::SATURDAY, '9:00')
        ->timezone('Africa/Casablanca');

    // ── Module Honoraires (points 6.2 et 8 du CDC) ──────────────
    // Fuseau UEMOA (UTC+1), les montants étant libellés en F CFA.
    // Les commandes existantes ci-dessus restent en Africa/Casablanca :
    // à harmoniser avec le client (voir PLAN_MAJ_HONORAIRES.md §1.6).
    $honoraireTz = 'Africa/Porto-Novo';

    // 6.2 — planning de la semaine à venir, à chaque personnel
    $schedule->command('honoraires:send-weekly-planning')
        ->weeklyOn(Schedule::SUNDAY, '10:00')
        ->timezone($honoraireTz)
        ->withoutOverlapping();

    // 8.2 — fiche de présence et ponctualité, à chaque personnel
    $schedule->command('honoraires:send-weekly-presence')
        ->weeklyOn(Schedule::SUNDAY, '09:00')
        ->timezone($honoraireTz)
        ->withoutOverlapping();

    // 8.3 — fiche de pointage des honoraires du mois écoulé, à chaque personnel
    $schedule->command('honoraires:send-monthly-fiche')
        ->monthlyOn(1, '09:00')
        ->timezone($honoraireTz)
        ->withoutOverlapping();

    // 8.4 — point d'assiduité et montant total, au Directeur
    $schedule->command('honoraires:send-monthly-director')
        ->monthlyOn(1, '10:00')
        ->timezone($honoraireTz)
        ->withoutOverlapping();
}

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
    
//     protected $commands = [
//     \App\Console\Commands\ClearExpiredPasswordTokens::class,
//     \App\Console\Commands\SyncAttendanceCommand::class,
// ];
}
