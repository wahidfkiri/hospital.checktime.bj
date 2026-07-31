<?php

namespace Vendor\Honoraire\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\HonorariumRun;
use App\Models\SignatairePoste;
use App\Services\HonorariumService;
use App\Support\HonorariumFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Support\CurrentClient;

/**
 * Etats du point 8 du CDC.
 *
 * Les quatre etats lisent la cloture du mois si elle existe, afin que la fiche
 * envoyee au personnel, le recapitulatif du directeur et l'etat de virement
 * affichent exactement les memes montants. A defaut, ils calculent a la volee.
 */
class HonorariumReportController extends Controller
{
    public function __construct(private HonorariumService $honoraria)
    {
    }

    public function index(Request $request)
    {
        $client = $this->currentClient();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        return view('honoraire::reports.index', [
            'client' => $client,
            'year' => (int) $request->input('year', now()->year),
            'month' => (int) $request->input('month', now()->month),
            'employees' => Employee::where('client_id', $client->id)
                ->where('status', 'active')
                ->orderBy('emp_code')
                ->get(['id', 'emp_code', 'first_name', 'last_name']),
            'runs' => HonorariumRun::forClient($client->id)
                ->orderByDesc('period_year')->orderByDesc('period_month')
                ->limit(12)->get(),
        ]);
    }

    /** 8.2 — Fiche de présence et ponctualité (une page par personnel). */
    public function presencePonctualite(Request $request)
    {
        return $this->render($request, 'honoraire::reports.exports.presence-ponctualite', 'fiche_presence_ponctualite', 'portrait');
    }

    /** 8.3 — Fiche de pointage des honoraires (une page par personnel). */
    public function fichePointage(Request $request)
    {
        return $this->render($request, 'honoraire::reports.exports.fiche-pointage', 'fiche_pointage_honoraires', 'landscape');
    }

    /** 8.4 — Point d'assiduité et montant total des honoraires. */
    public function assiduite(Request $request)
    {
        return $this->render($request, 'honoraire::reports.exports.assiduite', 'point_assiduite_honoraires', 'landscape', false);
    }

    /** 8.5 — État de virement des honoraires. */
    public function etatVirement(Request $request)
    {
        return $this->render($request, 'honoraire::reports.exports.etat-virement', 'etat_virement_honoraires', 'portrait', false);
    }

    /**
     * 6.2 — Planning hebdomadaire imprimable.
     * Sur son propre chemin: il se filtre par semaine, pas par mois.
     */
    public function planningHebdo(Request $request)
    {
        $client = $this->currentClient();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        try {
            $validated = $request->validate([
                'week' => 'required|date',
                'employee_id' => 'nullable|integer',
            ]);

            $weekStart = Carbon::parse($validated['week'])->startOfWeek(Carbon::MONDAY);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

            $plannings = $this->honoraria->weeklyPlanning(
                $client->id,
                $weekStart,
                !empty($validated['employee_id']) ? (int) $validated['employee_id'] : null
            );

            if (empty($plannings)) {
                return back()->with('error', 'Aucun personnel actif sur cette semaine.');
            }

            $pdf = Pdf::loadView('honoraire::reports.exports.planning-hebdo', [
                'client' => $client,
                'plannings' => $plannings,
                'weekStart' => $weekStart,
                'weekEnd' => $weekEnd,
                'signatairePostes' => SignatairePoste::where('client_id', $client->id)
                    ->with('signataires')->orderBy('position')->get(),
                'generatedAt' => now(),
            ])->setPaper('A4', 'portrait');

            return $pdf->download('planning_hebdomadaire_' . $weekStart->format('Y-m-d') . '.pdf');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Erreur export planning hebdomadaire: ' . $e->getMessage());

            return back()->with('error', 'Erreur lors de la génération du PDF : ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- interne

    private function currentClient(): ?Client
    {
        return CurrentClient::get();
    }

    /**
     * Tronc commun des quatre etats: validation, chargement des donnees,
     * generation du PDF.
     *
     * @param bool $perEmployee true si l'etat accepte un filtre par personnel
     */
    private function render(Request $request, string $view, string $filePrefix, string $orientation, bool $perEmployee = true)
    {
        $client = $this->currentClient();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        try {
            $rules = [
                'year' => 'required|integer|min:2020|max:2100',
                'month' => 'required|integer|min:1|max:12',
            ];

            if ($perEmployee) {
                $rules['employee_id'] = 'nullable|integer';
            }

            $validated = $request->validate($rules);

            $year = (int) $validated['year'];
            $month = (int) $validated['month'];
            $employeeId = $perEmployee ? ($validated['employee_id'] ?? null) : null;

            $sheets = $this->honoraria->sheetsForPeriod(
                $client->id,
                $year,
                $month,
                $employeeId ? (int) $employeeId : null
            );

            if (empty($sheets)) {
                return back()->with('error', 'Aucune donnée pour ' . HonorariumFormat::period($year, $month) . '.');
            }

            $run = HonorariumRun::forClient($client->id)->forPeriod($year, $month)->first();

            $pdf = Pdf::loadView($view, [
                'client' => $client,
                'year' => $year,
                'month' => $month,
                'sheets' => $sheets,
                'run' => $run,
                'settings' => \App\Models\HonorariumSetting::forClient($client->id),
                'signatairePostes' => SignatairePoste::where('client_id', $client->id)
                    ->with('signataires')->orderBy('position')->get(),
                'generatedAt' => now(),
            ]);

            $pdf->setPaper('A4', $orientation);

            return $pdf->download(sprintf('%s_%04d-%02d.pdf', $filePrefix, $year, $month));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error("Erreur export {$filePrefix}: " . $e->getMessage());

            return back()->with('error', 'Erreur lors de la génération du PDF : ' . $e->getMessage());
        }
    }

}
