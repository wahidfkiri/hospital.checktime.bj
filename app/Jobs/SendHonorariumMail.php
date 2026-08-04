<?php

namespace App\Jobs;

use App\Mail\HonorariumMail;
use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Envoi différé d'un courriel d'honoraires.
 *
 * Les commandes de rapport mettent un job par destinataire en file plutôt que
 * d'envoyer en ligne : une coupure réseau ou un rejet temporaire de Mailtrap
 * n'interrompt plus la campagne, et le message est simplement réessayé.
 *
 * La pièce jointe transite par le disque, pas par la charge utile du job :
 * quarante fiches d'environ un mégaoctet encombreraient la table `jobs`.
 */
class SendHonorariumMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Trois tentatives, espacées, avant abandon. */
    public int $tries = 3;

    public array $backoff = [30, 120];

    /** Au-delà, l'envoi est considéré comme perdu. */
    public int $timeout = 120;

    public function __construct(
        public ?int $clientId,
        public string $recipient,
        public string $subject,
        public string $bodyView,
        public array $bodyData,
        public ?string $attachmentPath = null,
        public ?string $attachmentName = null
    ) {
    }

    public function handle(): void
    {
        $content = null;

        if ($this->attachmentPath) {
            if (!Storage::exists($this->attachmentPath)) {
                Log::warning("Pièce jointe absente, envoi sans document : {$this->attachmentPath}");
            } else {
                $content = Storage::get($this->attachmentPath);
            }
        }

        Mail::to($this->recipient)->send(new HonorariumMail(
            $this->subject,
            $this->bodyView,
            $this->bodyData,
            $content,
            $content ? $this->attachmentName : null
        ));

        EmailLog::create([
            'client_id' => $this->clientId,
            'receiver' => $this->recipient,
            'subject' => $this->subject,
            'sent_at' => now(),
        ]);

        // Le fichier n'est supprimé qu'une fois l'envoi abouti : il doit
        // survivre aux tentatives intermédiaires.
        $this->discardAttachment();
    }

    public function failed(Throwable $e): void
    {
        Log::error("Envoi définitivement échoué vers {$this->recipient} : " . $e->getMessage());

        $this->discardAttachment();
    }

    private function discardAttachment(): void
    {
        if ($this->attachmentPath && Storage::exists($this->attachmentPath)) {
            Storage::delete($this->attachmentPath);
        }
    }
}
