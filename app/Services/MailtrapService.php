<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Client de l'API Mailtrap.
 *
 * Deux modes, choisis par `services.mailtrap.transport` :
 *
 *   sandbox  -> sandbox.api.mailtrap.io : le message est capturé dans une
 *               boîte de test, jamais délivré. Mode de développement.
 *   send     -> send.api.mailtrap.io : envoi réel. Exige un domaine
 *               d'expédition vérifié côté Mailtrap.
 *
 * Le service est utilisé de deux façons :
 *   - directement, pour un envoi ponctuel ou un diagnostic ;
 *   - via App\Mail\Transport\MailtrapTransport, qui branche Mailtrap sur
 *     Mail::to(), donc sur tout le code d'envoi existant.
 */
class MailtrapService
{
    private const API_BASE = 'https://mailtrap.io/api';

    /** Instant du dernier appel d'envoi, pour espacer les suivants. */
    private static ?float $lastSentAt = null;

    public function __construct(private array $config)
    {
    }

    public static function make(): self
    {
        return new self(config('services.mailtrap', []));
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['token']);
    }

    public function transport(): string
    {
        return $this->config['transport'] ?? 'sandbox';
    }

    /**
     * Envoie un message.
     *
     * @param array{
     *   to: array<int, array{email: string, name?: string}>,
     *   subject: string,
     *   html?: string,
     *   text?: string,
     *   from?: array{email: string, name?: string},
     *   cc?: array, bcc?: array, headers?: array, category?: string,
     *   attachments?: array<int, array{content: string, filename: string, type?: string, disposition?: string}>
     * } $message
     *
     * @return array{success: bool, message_ids?: array, status: int, body: array}
     */
    public function send(array $message): array
    {
        $this->assertConfigured();

        $payload = array_filter([
            'from' => $message['from'] ?? $this->defaultFrom(),
            'to' => $message['to'],
            'cc' => $message['cc'] ?? null,
            'bcc' => $message['bcc'] ?? null,
            'subject' => $message['subject'],
            'html' => $message['html'] ?? null,
            'text' => $message['text'] ?? null,
            'attachments' => $message['attachments'] ?? null,
            'headers' => $message['headers'] ?? null,
            'category' => $message['category'] ?? ($this->config['category'] ?? null),
        ], fn ($value) => $value !== null && $value !== []);

        $url = $this->sendUrl();
        $maxAttempts = max(1, (int) ($this->config['max_retries'] ?? 3));
        $attempt = 0;

        while (true) {
            $attempt++;
            $this->throttle();

            $response = $this->client()->post($url, $payload);
            self::$lastSentAt = microtime(true);
            $body = $response->json() ?? [];

            if ($response->successful()) {
                return [
                    'success' => (bool) ($body['success'] ?? true),
                    'message_ids' => $body['message_ids'] ?? [],
                    'status' => $response->status(),
                    'body' => $body,
                ];
            }

            // Mailtrap renvoie les motifs dans `errors`, plus parlants que le
            // code HTTP.
            $reason = implode(' ; ', (array) ($body['errors'] ?? $body['error'] ?? ['erreur inconnue']));

            // La limite de débit est transitoire : on patiente et on réessaie.
            // Les envois en masse (un message par employé) la déclenchent
            // systématiquement sur les plans d'entrée de gamme.
            if ($this->isRateLimited($response->status(), $reason) && $attempt < $maxAttempts) {
                $wait = $this->backoffSeconds($attempt);

                Log::warning("Mailtrap : débit dépassé, nouvelle tentative dans {$wait}s ({$attempt}/{$maxAttempts}).");
                sleep($wait);

                continue;
            }

            Log::error("Mailtrap : envoi refusé (HTTP {$response->status()}) — {$reason}");

            return [
                'success' => false,
                'status' => $response->status(),
                'error' => $reason,
                'attempts' => $attempt,
                'body' => $body,
            ];
        }
    }

    /**
     * Respecte un intervalle minimal entre deux envois.
     *
     * Sans cela, une commande qui boucle sur le personnel enchaîne les appels
     * en quelques millisecondes et se fait rejeter dès le deuxième message.
     */
    private function throttle(): void
    {
        $interval = (int) ($this->config['min_interval_ms'] ?? 0);

        if ($interval <= 0 || self::$lastSentAt === null) {
            return;
        }

        $elapsed = (microtime(true) - self::$lastSentAt) * 1000;

        if ($elapsed < $interval) {
            usleep((int) (($interval - $elapsed) * 1000));
        }
    }

    private function isRateLimited(int $status, string $reason): bool
    {
        return $status === 429 || stripos($reason, 'too many emails') !== false;
    }

    /** Attente croissante : 2s, 4s, 8s… plafonnée à 30s. */
    private function backoffSeconds(int $attempt): int
    {
        return min(30, 2 ** $attempt);
    }

    /**
     * Envoi simplifié, avec pièces jointes lues sur le disque.
     *
     * @param array<int, string> $files chemins absolus
     */
    public function sendMail(
        string|array $to,
        string $subject,
        string $html,
        array $files = [],
        ?string $text = null
    ): array {
        $recipients = array_map(
            fn ($address) => is_array($address) ? $address : ['email' => $address],
            is_array($to) ? $to : [$to]
        );

        $attachments = [];

        foreach ($files as $path) {
            if (!is_file($path)) {
                throw new RuntimeException("Pièce jointe introuvable : {$path}");
            }

            $attachments[] = [
                'filename' => basename($path),
                'content' => base64_encode(file_get_contents($path)),
                'type' => $this->mimeType($path),
                'disposition' => 'attachment',
            ];
        }

        return $this->send(array_filter([
            'to' => $recipients,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
            'attachments' => $attachments,
        ], fn ($v) => $v !== null && $v !== []));
    }

    /** Comptes accessibles avec ce jeton : sert de test d'authentification. */
    public function accounts(): array
    {
        $this->assertConfigured();

        $response = $this->client()->get(self::API_BASE . '/accounts');

        return [
            'success' => $response->successful(),
            'status' => $response->status(),
            'data' => $response->json() ?? [],
        ];
    }

    /** État de vérification des domaines d'expédition. */
    public function sendingDomains(): array
    {
        $this->assertConfigured();

        $accountId = $this->config['account_id'] ?? null;

        if (!$accountId) {
            $accounts = $this->accounts();
            $accountId = $accounts['data'][0]['id'] ?? null;
        }

        if (!$accountId) {
            return ['success' => false, 'error' => 'Aucun compte Mailtrap accessible.', 'data' => []];
        }

        $response = $this->client()->get(self::API_BASE . "/accounts/{$accountId}/sending_domains");
        $domains = $response->json('data') ?? [];

        return [
            'success' => $response->successful(),
            'status' => $response->status(),
            'data' => array_map(function (array $domain) {
                $records = $domain['dns_records'] ?? [];
                $verified = array_filter($records, fn ($r) => ($r['status'] ?? '') === 'pass');

                return [
                    'domain' => $domain['domain_name'] ?? '?',
                    'id' => $domain['id'] ?? null,
                    'verified' => count($verified) === count($records) && $records !== [],
                    'records_ok' => count($verified),
                    'records_total' => count($records),
                    'missing' => array_values(array_map(
                        fn ($r) => ['type' => $r['type'], 'name' => $r['domain'], 'value' => $r['value']],
                        array_filter($records, fn ($r) => ($r['status'] ?? '') !== 'pass')
                    )),
                ];
            }, $domains),
        ];
    }

    // ------------------------------------------------------------------ interne

    private function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'Jeton Mailtrap absent : renseignez MAILTRAP_API_TOKEN dans le fichier .env.'
            );
        }
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders([
            'Api-Token' => $this->config['token'],
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->timeout($this->config['timeout'] ?? 30);
    }

    /** Point d'entrée d'envoi, selon le mode retenu. */
    private function sendUrl(): string
    {
        if ($this->transport() === 'sandbox') {
            $inbox = $this->config['inbox_id'] ?? null;

            if (!$inbox) {
                throw new RuntimeException(
                    'Mode sandbox : MAILTRAP_INBOX_ID doit désigner la boîte de test.'
                );
            }

            return "https://sandbox.api.mailtrap.io/api/send/{$inbox}";
        }

        return 'https://send.api.mailtrap.io/api/send';
    }

    private function defaultFrom(): array
    {
        return array_filter([
            'email' => $this->config['from']['address'] ?? config('mail.from.address'),
            'name' => $this->config['from']['name'] ?? config('mail.from.name'),
        ]);
    }

    private function mimeType(string $path): string
    {
        $known = [
            'pdf' => 'application/pdf',
            'csv' => 'text/csv',
            'txt' => 'text/plain',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $known[$extension] ?? 'application/octet-stream';
    }
}
