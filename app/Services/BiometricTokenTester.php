<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verification d'un jeton d'API biometrique aupres du serveur distant.
 *
 * Un jeton invalide ne se voit pas : il s'enregistre sans erreur, puis toutes
 * les synchronisations echouent en silence. La verification a l'enregistrement
 * evite ce mode de panne differe.
 *
 * Trois issues sont distinguees, car elles n'appellent pas la meme reaction :
 *   valid       le serveur reconnait le jeton ;
 *   invalid     le serveur le refuse explicitement (401/403) ;
 *   unreachable le serveur n'a pas repondu — on ne peut rien conclure du jeton.
 */
class BiometricTokenTester
{
    public const VALID = 'valid';
    public const INVALID = 'invalid';
    public const UNREACHABLE = 'unreachable';

    /**
     * @return array{status: string, ok: bool, message: string, details: array}
     */
    public function test(?string $token): array
    {
        $token = trim((string) $token);

        if ($token === '') {
            return $this->resultat(self::INVALID, 'Aucun jeton fourni.');
        }

        $base = rtrim((string) config('checktime.base_url'), '/');

        try {
            // `page_size=1` : on veut le compteur et le code de retour, pas les données.
            $reponse = Http::withHeaders([
                'Authorization' => 'Token ' . $token,
                'Accept' => 'application/json',
            ])->timeout(20)->get($base . '/personnel/api/employees/', ['page_size' => 1]);
        } catch (\Throwable $e) {
            Log::warning('Test de jeton biométrique : serveur injoignable — ' . $e->getMessage());

            return $this->resultat(
                self::UNREACHABLE,
                "Le serveur biométrique n'a pas répondu ({$base}). Le jeton n'a pas pu être vérifié."
            );
        }

        if (in_array($reponse->status(), [401, 403], true)) {
            return $this->resultat(self::INVALID, 'Le serveur biométrique refuse ce jeton (HTTP ' . $reponse->status() . ').');
        }

        if (!$reponse->successful()) {
            return $this->resultat(
                self::UNREACHABLE,
                'Réponse inattendue du serveur biométrique (HTTP ' . $reponse->status() . ').'
            );
        }

        $employes = $reponse->json();
        $details = [
            'employees' => $employes['count'] ?? null,
            'company' => null,
            'terminals' => null,
        ];

        // Complement d'information : le nom de la structure rattachee au jeton
        // permet au super-admin de verifier qu'il ne s'est pas trompe de client.
        try {
            $terminaux = Http::withHeaders([
                'Authorization' => 'Token ' . $token,
                'Accept' => 'application/json',
            ])->timeout(20)->get($base . '/iclock/api/terminals/', ['page_size' => 1]);

            if ($terminaux->successful()) {
                $donnees = $terminaux->json();
                $details['terminals'] = $donnees['count'] ?? null;
                $details['company'] = $donnees['data'][0]['company']['name'] ?? null;
            }
        } catch (\Throwable $e) {
            // Sans consequence : le jeton est deja valide.
        }

        $resume = 'Jeton valide';
        if ($details['company']) {
            $resume .= " — structure « {$details['company']} »";
        }
        if ($details['employees'] !== null) {
            $resume .= " — {$details['employees']} employé(s)";
        }
        if ($details['terminals'] !== null) {
            $resume .= ", {$details['terminals']} terminal(aux)";
        }

        return $this->resultat(self::VALID, $resume . '.', $details);
    }

    private function resultat(string $status, string $message, array $details = []): array
    {
        return [
            'status' => $status,
            'ok' => $status === self::VALID,
            'message' => $message,
            'details' => $details,
        ];
    }
}
