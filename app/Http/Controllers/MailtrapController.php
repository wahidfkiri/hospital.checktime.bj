<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Services\MailtrapService;
use App\Support\CurrentClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Diagnostic et envoi de test via l'API Mailtrap.
 *
 * Sert à vérifier la configuration depuis l'interface sans passer par la
 * ligne de commande : validité du jeton, mode d'envoi, état de vérification
 * des domaines d'expédition, et envoi d'un message d'essai.
 */
class MailtrapController extends Controller
{
    public function __construct(private MailtrapService $mailtrap)
    {
    }

    /** État de la configuration : jeton, mode, domaines. */
    public function status()
    {
        if (!$this->mailtrap->isConfigured()) {
            return response()->json([
                'success' => false,
                'configured' => false,
                'message' => 'MAILTRAP_API_TOKEN absent du fichier .env.',
            ], 409);
        }

        try {
            $accounts = $this->mailtrap->accounts();

            if (!$accounts['success']) {
                return response()->json([
                    'success' => false,
                    'configured' => true,
                    'message' => 'Jeton refusé par Mailtrap (HTTP ' . $accounts['status'] . ').',
                ], 401);
            }

            $domains = $this->mailtrap->sendingDomains();

            return response()->json([
                'success' => true,
                'configured' => true,
                'transport' => $this->mailtrap->transport(),
                'accounts' => $accounts['data'],
                'domains' => $domains['data'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Diagnostic Mailtrap : ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Envoie un message d'essai, avec pièce jointe facultative.
     */
    public function sendTest(Request $request)
    {
        $validated = $request->validate([
            'to' => 'required|email',
            'subject' => 'nullable|string|max:255',
            'with_attachment' => 'nullable|boolean',
        ]);

        $client = CurrentClient::get();
        $clientName = $client?->raison_sociale ?? 'Checktime Hopital';

        $subject = $validated['subject'] ?? "Test d'envoi — {$clientName}";

        $html = view('emails.mailtrap-test', [
            'clientName' => $clientName,
            'transport' => $this->mailtrap->transport(),
            'sentAt' => now(),
        ])->render();

        $files = [];

        // Pièce jointe de démonstration, générée à la volée.
        if ($request->boolean('with_attachment')) {
            $files[] = $this->sampleAttachment($clientName);
        }

        try {
            $result = $this->mailtrap->sendMail($validated['to'], $subject, $html, $files);

            if ($result['success']) {
                EmailLog::create([
                    'client_id' => $client?->id,
                    'receiver' => $validated['to'],
                    'subject' => $subject,
                    'sent_at' => now(),
                ]);
            }

            return response()->json([
                'success' => $result['success'],
                'message' => $result['success']
                    ? 'Message transmis à Mailtrap' . ($this->mailtrap->transport() === 'sandbox'
                        ? ' (capturé dans la boîte de test, non délivré).'
                        : '.')
                    : ($result['error'] ?? 'Envoi refusé.'),
                'transport' => $this->mailtrap->transport(),
                'message_ids' => $result['message_ids'] ?? [],
            ], $result['success'] ? 200 : 422);
        } catch (\Throwable $e) {
            Log::error('Envoi de test Mailtrap : ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        } finally {
            // Le fichier temporaire ne doit pas survivre à la requête.
            foreach ($files as $path) {
                @unlink($path);
            }
        }
    }

    /** Petit PDF d'essai, pour vérifier le transport des pièces jointes. */
    private function sampleAttachment(string $clientName): string
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML(
            '<!doctype html><html><head><meta charset="utf-8"></head>'
            . '<body style="font-family:DejaVu Sans,sans-serif;padding:40px;color:#1B3A6B;">'
            . '<h1 style="font-size:20px;">Pièce jointe de test</h1>'
            . '<p>Ce document confirme que les pièces jointes transitent correctement '
            . 'par l\'API Mailtrap.</p>'
            . '<p><strong>Client :</strong> ' . e($clientName) . '<br>'
            . '<strong>Généré le :</strong> ' . now()->format('d/m/Y à H:i:s') . '</p>'
            . '</body></html>'
        )->setPaper('A4');

        $path = storage_path('app/mailtrap-test-' . uniqid() . '.pdf');
        file_put_contents($path, $pdf->output());

        return $path;
    }
}
