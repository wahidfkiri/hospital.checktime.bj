<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use App\Models\Client;
use App\Models\Employee;
use App\Support\CurrentClient;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }


public function login(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|email',
        'password' => 'required|min:6',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    $credentials = $request->only('email', 'password');
    $remember = $request->has('remember');

    // Essayer d'authentifier
    if (Auth::attempt($credentials, $remember)) {

        $user = Auth::user();

        // Chaque rôle a son point d'entrée.
        if ($user->hasRole('super-admin')) {
            $request->session()->regenerate();
            CurrentClient::clear();

            return response()->json([
                'success' => true,
                'redirect' => route('admin.clients.index'),
                'message' => 'Connexion réussie !',
            ]);
        }

        if ($user->hasRole('employee')) {
            $employee = Employee::where('user_id', $user->id)->with('client')->first();

            if (!$employee || !$employee->client || !$employee->client->is_active) {
                Auth::logout();

                return response()->json([
                    'success' => false,
                    'message' => 'Votre accès est inactif. Contactez votre administration.',
                ], 403);
            }

            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'redirect' => route('espace.dashboard'),
                'message' => 'Connexion réussie !',
            ]);
        }

        if (!$user->hasRole('client')) {
            Auth::logout();

            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas autorisé à vous connecter ici.'
            ], 403);
        }

        // Rôle client : sa fiche doit exister et être active.
        $client = Client::where('user_id', $user->id)->first();

        if (!$client) {
            Auth::logout();

            return response()->json([
                'success' => false,
                'message' => 'Aucun client n\'est associé à ce compte.',
            ], 403);
        }

        if (!$client->is_active) {
            Auth::logout();
            return response()->json([
                'success' => false,
                'message' => 'Votre compte client est désactivé. Contactez l\'administration.',
                'is_active' => false,
                'client_data' => [
                    'id' => $client->id,
                ]
            ], 403);
        }

        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'redirect' => route('dashboard'),
            'message' => 'Connexion réussie!'
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => 'Les identifiants ne correspondent pas à nos enregistrements.'
    ], 401);
}


    public function logout(Request $request)
    {
        CurrentClient::clear();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}