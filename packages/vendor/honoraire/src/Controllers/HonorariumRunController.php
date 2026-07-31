<?php

namespace Vendor\Honoraire\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\HonorariumRun;
use App\Services\HonorariumService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Support\CurrentClient;

/**
 * Calcul mensuel des honoraires (point 6 du CDC).
 *
 * Trois etapes: apercu (calcul a la volee, aucune ecriture), generation
 * (fige la cloture en brouillon), puis validation et mise en paiement.
 */
class HonorariumRunController extends Controller
{
    public function __construct(private HonorariumService $honoraria)
    {
    }

    public function index(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        return view('honoraire::runs.index', [
            'client' => $client,
            'year' => $year,
            'month' => $month,
            'run' => HonorariumRun::forClient($client->id)->forPeriod($year, $month)->first(),
            'runs' => HonorariumRun::forClient($client->id)
                ->orderByDesc('period_year')->orderByDesc('period_month')
                ->limit(12)->get(),
            'employees' => Employee::where('client_id', $client->id)
                ->where('status', 'active')
                ->orderBy('emp_code')
                ->get(['id', 'emp_code', 'first_name', 'last_name']),
        ]);
    }

    /**
     * Apercu du mois sans rien ecrire en base.
     */
    public function preview(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        try {
            $validated = $request->validate([
                'year' => 'required|integer|min:2020|max:2100',
                'month' => 'required|integer|min:1|max:12',
                'employee_id' => 'nullable|integer|exists:employees,id',
            ]);

            $sheets = $this->honoraria->computeClientMonth(
                $client->id,
                $validated['year'],
                $validated['month'],
                $validated['employee_id'] ?? null
            );

            // Le detail par vacation alourdit inutilement la reponse de la liste.
            $rows = array_map(function (array $sheet) {
                unset($sheet['details'], $sheet['account_number']);

                return $sheet;
            }, $sheets);

            return response()->json([
                'success' => true,
                'data' => $rows,
                'totals' => [
                    'gross' => round(array_sum(array_column($rows, 'gross_amount')), 2),
                    'net' => round(array_sum(array_column($rows, 'net_amount')), 2),
                    'employees' => count($rows),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur aperçu honoraires: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detail d'un employe: une ligne par vacation.
     */
    public function employeeDetail(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:2100',
            'month' => 'required|integer|min:1|max:12',
            'employee_id' => 'required|integer',
        ]);

        $employee = Employee::where('client_id', $client->id)->find($validated['employee_id']);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employé non trouvé'], 404);
        }

        $sheet = $this->honoraria->computeEmployeeMonth($employee, $validated['year'], $validated['month']);

        return response()->json(['success' => true, 'data' => $sheet]);
    }

    /**
     * Fige le calcul du mois en brouillon.
     */
    public function generate(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        try {
            $validated = $request->validate([
                'year' => 'required|integer|min:2020|max:2100',
                'month' => 'required|integer|min:1|max:12',
            ]);

            $run = $this->honoraria->generateRun(
                $client->id,
                $validated['year'],
                $validated['month'],
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Clôture générée pour ' . $run->period_label,
                'data' => [
                    'id' => $run->id,
                    'status' => $run->status,
                    'total_gross' => $run->total_gross,
                    'total_net' => $run->total_net,
                    'lines' => $run->lines->count(),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (\Exception $e) {
            Log::error('Erreur génération clôture honoraires: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Passe une cloture de brouillon a validee, puis de validee a payee.
     */
    public function updateStatus(Request $request, $id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:draft,validated,paid',
        ]);

        $run = HonorariumRun::forClient($client->id)->find($id);

        if (!$run) {
            return response()->json(['success' => false, 'message' => 'Clôture introuvable'], 404);
        }

        $allowed = [
            'draft' => ['validated'],
            'validated' => ['paid', 'draft'],
            'paid' => [],
        ];

        if (!in_array($validated['status'], $allowed[$run->status], true)) {
            return response()->json([
                'success' => false,
                'message' => "Transition impossible de « {$run->status} » vers « {$validated['status']} ».",
            ], 409);
        }

        $run->status = $validated['status'];

        if ($validated['status'] === 'validated') {
            $run->validated_at = now();
            $run->validated_by = auth()->id();
        } elseif ($validated['status'] === 'draft') {
            $run->validated_at = null;
            $run->validated_by = null;
        }

        $run->save();

        return response()->json([
            'success' => true,
            'message' => 'Statut mis à jour',
            'status' => $run->status,
        ]);
    }
}
