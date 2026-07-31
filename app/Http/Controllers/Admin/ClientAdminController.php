<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\HonorariumRun;
use App\Support\CurrentClient;
use App\Support\PasswordGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Espace du super-admin: pilotage multi-clients et selection du contexte
 * de travail.
 *
 * Une fois un client selectionne, le super-admin navigue dans les ecrans
 * existants exactement comme l'administrateur de ce client.
 */
class ClientAdminController extends Controller
{
    public function index()
    {
        $clients = Client::with('user')->orderBy('id')->get()->map(function (Client $client) {
            return [
                'model' => $client,
                'employees' => Employee::where('client_id', $client->id)->count(),
                'attendances' => DailyAttendance::where('client_id', $client->id)->count(),
                'last_run' => HonorariumRun::forClient($client->id)
                    ->orderByDesc('period_year')->orderByDesc('period_month')->first(),
            ];
        });

        return view('admin.clients.index', [
            'clients' => $clients,
            'selectedId' => session(CurrentClient::SESSION_KEY),
            'stats' => [
                'clients' => $clients->count(),
                'active' => $clients->filter(fn ($row) => $row['model']->is_active)->count(),
                'employees' => Employee::count(),
            ],
        ]);
    }

    /** Entre dans le contexte d'un client. */
    public function select(Request $request, $id)
    {
        $client = Client::find($id);

        if (!$client) {
            return back()->with('error', 'Client introuvable.');
        }

        if (!$client->is_active) {
            return back()->with('error', 'Ce client est désactivé : activez-le avant d\'y entrer.');
        }

        CurrentClient::select($client->id);

        return redirect()->route('dashboard')
            ->with('success', "Vous travaillez désormais dans « {$client->raison_sociale} ».");
    }

    /** Quitte le contexte client. */
    public function release()
    {
        CurrentClient::clear();

        return redirect()->route('admin.clients.index')
            ->with('success', 'Vous avez quitté le contexte client.');
    }

    /**
     * Change le mot de passe du compte administrateur d'un client.
     *
     * Le super-admin peut soit saisir un mot de passe, soit en faire générer
     * un. Dans les deux cas il est retourné une seule fois : rien n'est
     * conservé en clair.
     */
    public function resetPassword(Request $request, $id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        if (!$client->user) {
            return response()->json([
                'success' => false,
                'message' => 'Ce client n\'a aucun compte de connexion associé.',
            ], 409);
        }

        // Garde-fou : cette action vise les comptes clients, pas les pairs.
        if ($client->user->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Ce compte est un super-admin : son mot de passe ne se change pas ici.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'password' => 'nullable|string|min:8|max:64|confirmed',
            ], [
                'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
                'password.confirmed' => 'La confirmation ne correspond pas au mot de passe saisi.',
            ]);

            $password = $validated['password'] ?? PasswordGenerator::make();

            $client->user->update(['password' => Hash::make($password)]);

            // Les sessions ouvertes avec l'ancien mot de passe deviennent
            // caduques si la protection de session est active.
            Log::warning(sprintf(
                'Mot de passe du client #%d (%s) réinitialisé par le super-admin #%d',
                $client->id,
                $client->user->email,
                auth()->id()
            ));

            return response()->json([
                'success' => true,
                'message' => 'Mot de passe modifié',
                'data' => [
                    'email' => $client->user->email,
                    // Affiché une seule fois : il n'est jamais stocké en clair.
                    'password' => $password,
                    'generated' => !isset($validated['password']),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur réinitialisation mot de passe client: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification : ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Active ou désactive un client. */
    public function toggleStatus($id)
    {
        $client = Client::find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        $client->toggleStatus();

        // Ne pas laisser le super-admin dans un client qu'il vient de désactiver.
        if (!$client->is_active && session(CurrentClient::SESSION_KEY) == $client->id) {
            CurrentClient::clear();
        }

        return response()->json([
            'success' => true,
            'message' => $client->is_active ? 'Client activé' : 'Client désactivé',
            'is_active' => $client->is_active,
        ]);
    }
}
