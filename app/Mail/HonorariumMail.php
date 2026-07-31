<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Message unique des quatre envois automatiques du module Honoraires
 * (points 6.2 et 8 du CDC).
 *
 * Seuls changent l'objet, le corps et la pièce jointe: un mailable
 * paramétrable évite quatre classes quasi identiques.
 */
class HonorariumMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private string $subjectLine,
        private string $bodyView,
        private array $bodyData,
        private ?string $pdfContent = null,
        private ?string $pdfFilename = null
    ) {
    }

    public function build(): static
    {
        $mail = $this->subject($this->subjectLine)
            ->view($this->bodyView)
            ->with($this->bodyData);

        if ($this->pdfContent && $this->pdfFilename) {
            $mail->attachData($this->pdfContent, $this->pdfFilename, ['mime' => 'application/pdf']);
        }

        return $mail;
    }
}
