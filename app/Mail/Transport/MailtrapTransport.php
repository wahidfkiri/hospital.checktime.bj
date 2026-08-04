<?php

namespace App\Mail\Transport;

use App\Services\MailtrapService;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transport Symfony s'appuyant sur l'API HTTP de Mailtrap.
 *
 * Déclaré comme transport Laravel (`MAIL_MAILER=mailtrap`), il permet à tout
 * le code d'envoi existant — Mail::to(...)->send(...), donc les quatre
 * commandes d'honoraires et les rapports de présence — de passer par Mailtrap
 * sans la moindre modification.
 *
 * Les pièces jointes sont converties en base64, comme l'exige l'API.
 */
class MailtrapTransport extends AbstractTransport
{
    public function __construct(private MailtrapService $mailtrap)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $payload = array_filter([
            'from' => $this->address($email->getFrom()[0] ?? null),
            'to' => $this->addresses($email->getTo()),
            'cc' => $this->addresses($email->getCc()),
            'bcc' => $this->addresses($email->getBcc()),
            'subject' => $email->getSubject() ?? '',
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'attachments' => $this->attachments($email),
            'headers' => $this->headers($email),
        ], fn ($value) => $value !== null && $value !== []);

        $result = $this->mailtrap->send($payload);

        if (!($result['success'] ?? false)) {
            throw new \RuntimeException(
                'Mailtrap a refusé le message : ' . ($result['error'] ?? 'raison inconnue')
            );
        }

        // Permet à Laravel de tracer l'identifiant renvoyé par Mailtrap.
        if (!empty($result['message_ids'][0])) {
            $message->setMessageId($result['message_ids'][0]);
        }
    }

    /** @param array<int, Address> $addresses */
    private function addresses(array $addresses): array
    {
        return array_values(array_filter(array_map([$this, 'address'], $addresses)));
    }

    private function address(?Address $address): ?array
    {
        if (!$address) {
            return null;
        }

        return array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName() ?: null,
        ]);
    }

    private function attachments(Email $email): array
    {
        $attachments = [];

        foreach ($email->getAttachments() as $attachment) {
            $headers = $attachment->getPreparedHeaders();
            $filename = $headers->getHeaderParameter('Content-Disposition', 'filename');
            $disposition = $headers->getHeaderBody('Content-Disposition') ?: 'attachment';

            $item = [
                'filename' => $filename ?: 'piece-jointe',
                'content' => base64_encode($attachment->getBody()),
                'type' => $attachment->getMediaType() . '/' . $attachment->getMediaSubtype(),
                'disposition' => $disposition,
            ];

            // Les images intégrées au corps HTML ont besoin de leur identifiant.
            if ($disposition === 'inline') {
                $item['content_id'] = $headers->getHeaderParameter('Content-Disposition', 'name')
                    ?: $item['filename'];
            }

            $attachments[] = $item;
        }

        return $attachments;
    }

    /** En-têtes personnalisés, hors en-têtes gérés par l'API. */
    private function headers(Email $email): array
    {
        $reserved = [
            'from', 'to', 'cc', 'bcc', 'subject', 'reply-to',
            'content-type', 'mime-version', 'date', 'message-id',
        ];

        $headers = [];

        foreach ($email->getHeaders()->all() as $header) {
            if (!in_array(strtolower($header->getName()), $reserved, true)) {
                $headers[$header->getName()] = $header->getBodyAsString();
            }
        }

        return $headers;
    }

    public function __toString(): string
    {
        return 'mailtrap://' . $this->mailtrap->transport();
    }
}
