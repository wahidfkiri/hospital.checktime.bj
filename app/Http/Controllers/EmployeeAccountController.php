<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Support\CurrentClient;
use App\Support\PasswordGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ouverture et fermeture des acces au portail du personnel.
 *
 * Les employes proviennent de la synchronisation biometrique et n'ont pas de
 * compte par defaut: l'administrateur du client decide qui peut se connecter.
 */
class EmployeeAccountController extends Controller
{
    public function store(Request $request, $id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $employee = Employee::where('client_id', $client->id)->find($id);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employé introuvable'], 404);
        }

        if ($employee->hasAccount()) {
            return response()->json([
                'success' => false,
                'message' => 'Cet employé dispose déjà d\'un accès.',
            ], 409);
        }

        // L'identifiant est l'e-mail de la fiche personnel; il reste modifiable
        // au moment de créer l'accès, et devient obligatoire si la fiche n'en
        // porte pas.
        $request->merge([
            'email' => $request->filled('email') ? $request->input('email') : $employee->email,
        ]);

        try {
            $validated = $request->validate([
                'email' => [
                    'required', 'email', 'max:255',
                    Rule::unique('users', 'email'),
                ],
                'password' => 'nullable|string|min:8|max:64',
            ], [
                'email.required' => "Cet employé n'a pas d'adresse e-mail : renseignez-en une pour créer son accès.",
                'email.unique' => 'Cette adresse est déjà utilisée par un autre compte.',
            ]);

            // Sans mot de passe fourni, on en génère un à communiquer une fois.
            $password = $validated['password'] ?? PasswordGenerator::make();

            $user = User::create([
                'name' => trim($employee->first_name . ' ' . ($employee->last_name ?? '')),
                'email' => $validated['email'],
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            $user->assignRole('employee');
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $employee->update(['user_id' => $user->id]);

            Log::info("Accès employé créé: {$validated['email']} (employé {$employee->id}, client {$client->id})");

            return response()->json([
                'success' => true,
                'message' => 'Accès créé avec succès',
                'data' => [
                    'email' => $validated['email'],
                    // Affiché une seule fois: il n'est pas stocké en clair.
                    'password' => $password,
                    'generated' => !isset($validated['password']),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création accès employé: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création : ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Révoque l'accès sans toucher à la fiche personnel. */
    public function destroy($id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $employee = Employee::where('client_id', $client->id)->find($id);

        if (!$employee || !$employee->hasAccount()) {
            return response()->json(['success' => false, 'message' => 'Aucun accès à révoquer'], 404);
        }

        $user = $employee->user;
        $employee->update(['user_id' => null]);
        $user?->delete();

        Log::info("Accès employé révoqué (employé {$employee->id}, client {$client->id})");

        return response()->json(['success' => true, 'message' => 'Accès révoqué']);
    }

    /** Réinitialise le mot de passe et le retourne une seule fois. */
    public function resetPassword($id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $employee = Employee::where('client_id', $client->id)->find($id);

        if (!$employee || !$employee->hasAccount()) {
            return response()->json(['success' => false, 'message' => 'Aucun accès pour cet employé'], 404);
        }

        $password = PasswordGenerator::make();
        $employee->user->update(['password' => Hash::make($password)]);

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe réinitialisé',
            'data' => ['email' => $employee->user->email, 'password' => $password],
        ]);
    }
}
