<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Mission;
use App\Models\SignatairePoste;
use App\Services\HonorariumService;
use App\Support\HonorariumFormat as F;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Espace personnel d'un employe.
 *
 * Cloisonnement: toutes les lectures partent de la fiche personnel liee au
 * compte connecte. Aucun identifiant d'employe n'est accepte depuis la
 * requete, un employe ne peut donc pas consulter les donnees d'un collegue.
 */
class EmployeeSpaceController extends Controller
{
    public function __construct(private HonorariumService $honoraria)
    {
    }

    /** Fiche personnel du compte connecte. */
    private function employee(): ?Employee
    {
        return Employee::where('user_id', auth()->id())
            ->with(['client', 'position', 'bank'])
            ->first();
    }

    public function dashboard(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403, 'Aucune fiche personnel n\'est rattachée à votre compte.');
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $sheet = $this->honoraria->computeEmployeeMonth($employee, $year, $month);

        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $shifts = $this->honoraria->plannedShifts($employee, $weekStart, $weekStart->copy()->endOfWeek());

        return view('espace.dashboard', [
            'employee' => $employee,
            'client' => $employee->client,
            'year' => $year,
            'month' => $month,
            'sheet' => $sheet,
            'weekStart' => $weekStart,
            'weekShifts' => $shifts,
            'nextShift' => collect($shifts)->first(fn ($s) => $s['start']->isFuture()),
            'recentAttendances' => DailyAttendance::where('employee_id', $employee->id)
                ->orderByDesc('attendance_date')->limit(10)->get(),
            'pendingRequests' => [
                'permissions' => EmployeePermission::where('employee_id', $employee->id)
                    ->where('status', 'pending')->count(),
                'leaves' => Leave::where('employee_id', $employee->id)
                    ->where('status', 'pending')->count(),
            ],
        ]);
    }

    /** Planning de la semaine demandée. */
    public function planning(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403);
        }

        $weekStart = $request->filled('week')
            ? Carbon::parse($request->input('week'))->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);

        return view('espace.planning', [
            'employee' => $employee,
            'client' => $employee->client,
            'weekStart' => $weekStart,
            'weekEnd' => $weekStart->copy()->endOfWeek(Carbon::SUNDAY),
            'shifts' => $this->honoraria->plannedShifts($employee, $weekStart, $weekStart->copy()->endOfWeek()),
        ]);
    }

    /** Pointages et assiduité du mois. */
    public function presence(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403);
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        return view('espace.presence', [
            'employee' => $employee,
            'client' => $employee->client,
            'year' => $year,
            'month' => $month,
            'sheet' => $this->honoraria->computeEmployeeMonth($employee, $year, $month),
        ]);
    }

    /** Fiche d'honoraires du mois. */
    public function honoraires(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403);
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        // La clôture figée prime, comme pour les états de l'administration.
        $sheets = $this->honoraria->sheetsForPeriod($employee->client_id, $year, $month, $employee->id);

        return view('espace.honoraires', [
            'employee' => $employee,
            'client' => $employee->client,
            'year' => $year,
            'month' => $month,
            'sheet' => $sheets[0] ?? null,
        ]);
    }

    /** Demandes de permission, congé et mission. */
    public function demandes()
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403);
        }

        return view('espace.demandes', [
            'employee' => $employee,
            'client' => $employee->client,
            'permissions' => EmployeePermission::where('employee_id', $employee->id)
                ->orderByDesc('created_at')->limit(50)->get(),
            'leaves' => Leave::with('type')->where('employee_id', $employee->id)
                ->orderByDesc('created_at')->limit(50)->get(),
            'missions' => Mission::where('employee_id', $employee->id)
                ->orderByDesc('start_date')->limit(50)->get(),
            'leaveTypes' => LeaveType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /** Dépose une demande de permission. */
    public function storePermission(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Fiche introuvable'], 403);
        }

        try {
            $validated = $request->validate([
                'date' => 'required|date',
                'start_time' => 'nullable|date_format:H:i',
                'end_time' => 'nullable|date_format:H:i|after:start_time',
                'raison' => 'required|string|max:1000',
            ]);

            EmployeePermission::create($validated + [
                'client_id' => $employee->client_id,
                'employee_id' => $employee->id,
                'status' => 'pending',
            ]);

            return response()->json(['success' => true, 'message' => 'Demande de permission envoyée.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur demande de permission: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Erreur lors de l\'envoi.'], 500);
        }
    }

    /** Dépose une demande de congé. */
    public function storeLeave(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Fiche introuvable'], 403);
        }

        try {
            $validated = $request->validate([
                'type_id' => 'required|exists:leave_types,id',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'reason' => 'nullable|string|max:1000',
            ]);

            Leave::create($validated + [
                'client_id' => $employee->client_id,
                'employee_id' => $employee->id,
                'status' => 'pending',
            ]);

            return response()->json(['success' => true, 'message' => 'Demande de congé envoyée.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur demande de congé: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Erreur lors de l\'envoi.'], 500);
        }
    }

    /** Export PDF de sa propre fiche d'honoraires. */
    public function exportHonoraires(Request $request)
    {
        $employee = $this->employee();

        if (!$employee) {
            abort(403);
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $sheets = $this->honoraria->sheetsForPeriod($employee->client_id, $year, $month, $employee->id);

        if (empty($sheets)) {
            return back()->with('error', 'Aucune donnée pour ' . F::period($year, $month) . '.');
        }

        $pdf = Pdf::loadView('honoraire::reports.exports.fiche-pointage', [
            'client' => $employee->client,
            'year' => $year,
            'month' => $month,
            'sheets' => $sheets,
            'run' => null,
            'settings' => \App\Models\HonorariumSetting::forClient($employee->client_id),
            'signatairePostes' => SignatairePoste::where('client_id', $employee->client_id)
                ->with('signataires')->get(),
            'generatedAt' => now(),
        ])->setPaper('A4', 'landscape');

        return $pdf->download(sprintf('mes_honoraires_%04d-%02d.pdf', $year, $month));
    }
}
