<?php

namespace App\Console\Commands\Honoraire;

use App\Jobs\SendHonorariumMail;
use App\Mail\HonorariumMail;
use App\Models\Client;
use App\Models\EmailLog;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\SignatairePoste;
use App\Services\HonorariumService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Socle commun aux envois automatiques du module Honoraires
 * (points 6.2 et 8 du CDC).
 *
 * Chaque commande accepte:
 *   --client=ID   restreindre a un seul client
 *   --dry-run     tout calculer et tout journaliser, sans rien envoyer
 */
abstract class HonorariumMailCommand extends Command
{
    /** Répertoire des pièces jointes en attente d'envoi. */
    public const ATTACHMENT_DIR = 'mail-attachments';

    protected int $sent = 0;
    protected int $skipped = 0;
    protected int $errors = 0;

    public function __construct(protected HonorariumService $honoraria)
    {
        parent::__construct();
    }

    /** Traitement d'un client. */
    abstract protected function handleClient(Client $client): void;

    /**
     * `true` si l'envoi vise le personnel (interrupteur
     * `email_employees_is_active`), `false` s'il vise la direction
     * (interrupteur `email_is_active`).
     */
    abstract protected function targetsEmployees(): bool;

    public function handle(): int
    {
        // Artisan réutilise la même instance de commande d'un appel à l'autre :
        // sans cette remise à zéro, les compteurs s'additionneraient et le code
        // de sortie refléterait les erreurs d'une exécution précédente.
        $this->sent = 0;
        $this->skipped = 0;
        $this->errors = 0;

        $this->info("▶ {$this->description}");

        if ($this->option('dry-run')) {
            $this->warn('Mode simulation : aucun courriel ne sera envoyé.');
        }

        $clients = Client::with('user')
            ->when($this->option('client'), fn ($q) => $q->where('id', $this->option('client')))
            ->get();

        if ($clients->isEmpty()) {
            $this->warn('Aucun client à traiter.');

            return self::SUCCESS;
        }

        foreach ($clients as $client) {
            $label = $client->raison_sociale ?: "Client #{$client->id}";
            $this->line("— {$label}");

            if (!$this->emailsEnabled($client)) {
                $this->skipped++;

                continue;
            }

            try {
                $this->handleClient($client);
            } catch (\Throwable $e) {
                $this->errors++;
                $this->error('  Erreur : ' . $e->getMessage());
                Log::error("[{$this->signature}] client {$client->id} : " . $e->getMessage());
            }
        }

        $this->newLine();

        // Les messages partent en file : la commande les met en attente, c'est
        // le worker qui les remet à Mailtrap.
        $verbe = $this->option('dry-run') ? 'Simulés' : 'Mis en file';
        $this->info("{$verbe} : {$this->sent} | Ignorés : {$this->skipped} | Erreurs : {$this->errors}");

        if ($this->sent > 0 && !$this->option('dry-run')) {
            $this->line('  Traitement par le worker (php artisan queue:work), déjà planifié chaque minute.');
        }

        return $this->errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Respecte les interrupteurs de la page Paramètres. */
    protected function emailsEnabled(Client $client): bool
    {
        $settings = Setting::where('client_id', $client->id)->first();

        if (!$settings) {
            $this->warn('  Aucun paramètre de communication : ignoré.');

            return false;
        }

        $enabled = $this->targetsEmployees()
            ? $settings->email_employees_is_active
            : $settings->email_is_active;

        if (!$enabled) {
            $this->warn('  Envois désactivés dans les paramètres : ignoré.');

            return false;
        }

        return true;
    }

    /** Personnel actif disposant d'une adresse exploitable. */
    protected function mailableEmployees(Client $client)
    {
        return Employee::where('client_id', $client->id)
            ->where('status', 'active')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('emp_code')
            ->get()
            ->filter(function (Employee $employee) {
                if (filter_var($employee->email, FILTER_VALIDATE_EMAIL)) {
                    return true;
                }

                $this->warn("  Adresse invalide ignorée : {$employee->email} ({$employee->emp_code})");
                $this->skipped++;

                return false;
            });
    }

    /** Destinataire des états de direction. */
    protected function directorEmail(Client $client): ?string
    {
        $candidates = [
            Setting::where('client_id', $client->id)->value('email'),
            $client->email,
            $client->user?->email,
        ];

        foreach ($candidates as $email) {
            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        return null;
    }

    protected function renderPdf(string $view, array $data, string $orientation = 'portrait'): string
    {
        return Pdf::loadView($view, $data)->setPaper('A4', $orientation)->output();
    }

    protected function signataires(Client $client)
    {
        return SignatairePoste::where('client_id', $client->id)
            ->with('signataires')
            ->orderBy('position')
            ->get();
    }

    /**
     * Envoie un courriel et le journalise. En simulation, journalise seulement.
     */
    protected function send(
        Client $client,
        string $recipient,
        string $subject,
        string $bodyView,
        array $bodyData,
        ?string $pdf = null,
        ?string $pdfName = null
    ): void {
        $bodyData['clientName'] = $client->raison_sociale ?: 'Presencia';

        if ($this->option('dry-run')) {
            $this->line("  [simulation] {$recipient} — {$subject}");
            $this->sent++;

            return;
        }

        try {
            // La pièce jointe passe par le disque : la charge utile du job
            // reste légère, quel que soit le poids du document.
            $attachmentPath = null;

            if ($pdf !== null && $pdfName !== null) {
                $attachmentPath = self::ATTACHMENT_DIR . '/' . Str::uuid() . '.pdf';
                Storage::put($attachmentPath, $pdf);
            }

            SendHonorariumMail::dispatch(
                $client->id,
                $recipient,
                $subject,
                $bodyView,
                $bodyData,
                $attachmentPath,
                $pdfName
            );

            $this->line("  → {$recipient}");
            $this->sent++;
        } catch (\Throwable $e) {
            $this->errors++;
            $this->error("  ✗ {$recipient} : " . $e->getMessage());
            Log::error("[{$this->signature}] mise en file pour {$recipient} : " . $e->getMessage());
        }
    }

    /**
     * Envoi immédiat, sans passer par la file.
     * Réservé aux diagnostics: `--sync` sur n'importe quelle commande.
     */
    protected function sendNow(
        Client $client,
        string $recipient,
        string $subject,
        string $bodyView,
        array $bodyData,
        ?string $pdf = null,
        ?string $pdfName = null
    ): void {
        $bodyData['clientName'] = $client->raison_sociale ?: 'Presencia';

        Mail::to($recipient)->send(new HonorariumMail($subject, $bodyView, $bodyData, $pdf, $pdfName));

        EmailLog::create([
            'client_id' => $client->id,
            'receiver' => $recipient,
            'subject' => $subject,
            'sent_at' => now(),
        ]);
    }
}
