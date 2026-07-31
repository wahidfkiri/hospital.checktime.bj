<?php

namespace Vendor\Honoraire\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\HonorariumSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Support\CurrentClient;

/**
 * Point 6.1 du CDC: regles des penalites et avantages.
 * Un seul jeu de parametres par client.
 */
class HonorariumSettingController extends Controller
{
    public function index()
    {
        $client = CurrentClient::get();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        return view('honoraire::settings.index', [
            'client' => $client,
            'settings' => HonorariumSetting::forClient($client->id),
        ]);
    }

    public function update(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        try {
            $validated = $request->validate([
                'absence_count_threshold' => 'required|integer|min:1|max:365',
                'absence_penalty_percent' => 'required|numeric|min:0|max:100',
                'late_minutes_threshold' => 'required|integer|min:1|max:10080',
                'late_penalty_percent' => 'required|numeric|min:0|max:100',
                'overtime_minutes_threshold' => 'required|integer|min:1|max:10080',
                'overtime_bonus_percent' => 'required|numeric|min:0|max:100',
                'penalty_mode' => 'required|in:once,per_tranche',
                'punch_tolerance_minutes' => 'required|integer|min:0|max:1440',
            ]);

            $validated['penalty_enabled'] = $request->boolean('penalty_enabled');
            $validated['overtime_enabled'] = $request->boolean('overtime_enabled');

            $settings = HonorariumSetting::forClient($client->id);
            $settings->update($validated);

            Log::info("Règles d'honoraires mises à jour (client {$client->id})");

            return response()->json([
                'success' => true,
                'message' => 'Règles enregistrées avec succès',
                'data' => $settings->fresh(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error("Erreur enregistrement règles d'honoraires: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement: ' . $e->getMessage(),
            ], 500);
        }
    }
}
