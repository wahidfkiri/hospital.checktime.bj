<?php

namespace App\Services;

use App\Models\AttendanceTransaction;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\Holiday;
use App\Models\HonorariumRun;
use App\Models\HonorariumSetting;
use App\Models\Leave;
use App\Models\Mission;
use App\Models\OccupationType;
use App\Models\Rate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Moteur de calcul des honoraires (points 6 et 8 du CDC).
 *
 * Regles retenues, documentees dans PLAN_MAJ_HONORAIRES.md:
 *
 *  §1.1 heure validee = duree de l'intersection entre l'intervalle planifie et
 *       l'intervalle reellement effectue, plafonnee a la duree planifiee.
 *       retard         = max(0, entree reelle - debut prevu)
 *       depart anticipe = max(0, fin prevue - sortie reelle)
 *       heures sup     = max(0, duree effectuee - duree planifiee)
 *
 *  §1.2 taux applicable = Rate::resolve(specialite, profil, type d'occupation),
 *       et a defaut le taux horaire du poste.
 *
 * Les vacations couvertes par un conge, une permission ou une mission approuves
 * ne comptent ni comme presence ni comme absence: elles sortent du taux de
 * presence et ne sont pas remunerees.
 */
class HonorariumService
{
    /** Cache par client, pour ne pas recharger a chaque employe. */
    private array $occupationTypes = [];
    private array $holidays = [];

    /**
     * Calcule la fiche d'un employe pour un mois donne.
     *
     * @return array<string, mixed>
     */
    public function computeEmployeeMonth(
        Employee $employee,
        int $year,
        int $month,
        ?HonorariumSetting $settings = null
    ): array {
        $settings ??= HonorariumSetting::forClient($employee->client_id);

        $periodStart = Carbon::create($year, $month, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();

        $employee->loadMissing(['position.speciality', 'position.staffProfile', 'bank']);

        $shifts = $this->buildPlannedShifts($employee, $periodStart, $periodEnd);
        $punches = $this->loadPunches($employee, $periodStart, $periodEnd, $settings);
        $absenceCover = $this->loadAbsenceCover($employee, $periodStart, $periodEnd);

        $details = [];
        $sequence = 1;

        foreach ($shifts as $shift) {
            $details[] = $this->analyseShift(
                $employee,
                $shift,
                $punches,
                $absenceCover,
                $settings,
                $sequence++
            );
        }

        return $this->summarise($employee, $details, $settings);
    }

    /**
     * Calcule la fiche de tous les employes actifs d'un client.
     *
     * @return array<int, array<string, mixed>>
     */
    public function computeClientMonth(int $clientId, int $year, int $month, ?int $employeeId = null): array
    {
        $settings = HonorariumSetting::forClient($clientId);

        $employees = Employee::where('client_id', $clientId)
            ->where('status', 'active')
            ->when($employeeId, fn ($q) => $q->where('id', $employeeId))
            ->with(['position.speciality', 'position.staffProfile', 'bank'])
            ->orderBy('emp_code')
            ->get();

        return $employees
            ->map(fn (Employee $employee) => $this->computeEmployeeMonth($employee, $year, $month, $settings))
            ->all();
    }

    /**
     * Fiches du mois telles qu'elles doivent etre restituees: la cloture figee
     * si elle existe, sinon un calcul a la volee.
     *
     * C'est ce qui garantit que la fiche envoyee au personnel, le recapitulatif
     * du directeur et l'etat de virement affichent les memes montants.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sheetsForPeriod(int $clientId, int $year, int $month, ?int $employeeId = null): array
    {
        $run = HonorariumRun::forClient($clientId)->forPeriod($year, $month)->first();

        if (!$run) {
            return $this->computeClientMonth($clientId, $year, $month, $employeeId);
        }

        return $run->lines()
            ->with('details')
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->orderBy('employee_name')
            ->get()
            ->map(fn ($line) => $this->lineToSheet($line))
            ->all();
    }

    /**
     * Remet une ligne de cloture au format produit par le calcul, pour que les
     * vues et les envois ne connaissent qu'une seule structure.
     *
     * @return array<string, mixed>
     */
    private function lineToSheet($line): array
    {
        $sheet = $line->only([
            'employee_id', 'employee_name', 'position_name', 'hourly_rate',
            'bank_name', 'account_number',
            'planned_minutes', 'worked_minutes', 'validated_minutes',
            'late_minutes', 'early_leave_minutes', 'overtime_minutes',
            'planned_shifts', 'attended_shifts', 'absence_count',
            'presence_rate', 'punctuality_rate',
            'gross_amount', 'late_penalty_amount', 'absence_penalty_amount',
            'overtime_bonus_amount', 'net_amount', 'observation',
        ]);

        $sheet['details'] = $line->details->map(fn ($detail) => [
            'sequence' => $detail->sequence,
            'planned_start' => $detail->planned_start,
            'planned_end' => $detail->planned_end,
            'actual_start' => $detail->actual_start,
            'actual_end' => $detail->actual_end,
            'planned_minutes' => $detail->planned_minutes,
            'validated_minutes' => $detail->validated_minutes,
            'late_minutes' => $detail->late_minutes,
            'early_leave_minutes' => $detail->early_leave_minutes,
            'overtime_minutes' => $detail->overtime_minutes,
            'is_absence' => $detail->is_absence,
            'occupation_type_id' => $detail->occupation_type_id,
            'hourly_rate' => (float) $detail->hourly_rate,
            'amount' => (float) $detail->amount,
            'observation' => $detail->observation,
        ])->all();

        return $sheet;
    }

    /**
     * Fige le calcul du mois: ecrit la cloture, ses lignes et le detail de
     * chaque vacation. Ne touche pas a une cloture deja validee ou payee.
     */
    public function generateRun(int $clientId, int $year, int $month, ?int $userId = null): HonorariumRun
    {
        $run = HonorariumRun::firstOrNew([
            'client_id' => $clientId,
            'period_year' => $year,
            'period_month' => $month,
        ]);

        if ($run->exists && !$run->isEditable()) {
            throw new \RuntimeException(
                'La clôture de ' . $run->period_label . ' est ' .
                ($run->status === 'paid' ? 'déjà payée' : 'déjà validée') . '.'
            );
        }

        $sheets = $this->computeClientMonth($clientId, $year, $month);

        return DB::transaction(function () use ($run, $sheets, $userId) {
            $run->status = 'draft';
            $run->generated_at = now();
            $run->total_gross = round(array_sum(array_column($sheets, 'gross_amount')), 2);
            $run->total_net = round(array_sum(array_column($sheets, 'net_amount')), 2);
            $run->save();

            // Recalcul complet: on repart d'une ardoise propre.
            $run->lines()->delete();

            foreach ($sheets as $sheet) {
                $details = $sheet['details'];
                unset($sheet['details'], $sheet['emp_code']);

                $line = $run->lines()->create($sheet);

                foreach ($details as $detail) {
                    unset($detail['is_covered']);
                    $line->details()->create($detail);
                }
            }

            return $run->fresh('lines');
        });
    }

    // ------------------------------------------------------------- planning

    /**
     * Vacations planifiees d'un employe sur une periode quelconque.
     * Utilise par le planning hebdomadaire (point 6.2 du CDC).
     *
     * @return array<int, array{start: Carbon, end: Carbon, schedule_id: int}>
     */
    public function plannedShifts(Employee $employee, Carbon $from, Carbon $to): array
    {
        return $this->buildPlannedShifts($employee, $from->copy()->startOfDay(), $to->copy()->endOfDay());
    }

    /**
     * Planning de la semaine, par employe (point 6.2 du CDC).
     * Les employes sans vacation sont conserves: le planning vide est une
     * information utile, et l'envoi hebdomadaire s'appuie dessus.
     *
     * @return array<int, array<string, mixed>>
     */
    public function weeklyPlanning(int $clientId, Carbon $weekStart, ?int $employeeId = null): array
    {
        $start = $weekStart->copy()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);

        $employees = Employee::where('client_id', $clientId)
            ->where('status', 'active')
            ->when($employeeId, fn ($q) => $q->where('id', $employeeId))
            ->with('position')
            ->orderBy('emp_code')
            ->get();

        return $employees->map(function (Employee $employee) use ($start, $end, $clientId) {
            $shifts = array_map(function (array $shift) use ($clientId) {
                $shift['occupation_type'] = $this->resolveOccupationType($clientId, $shift['start'])?->name;

                return $shift;
            }, $this->plannedShifts($employee, $start, $end));

            return [
                'employee' => $employee,
                'employee_id' => $employee->id,
                'employee_name' => trim($employee->first_name . ' ' . ($employee->last_name ?? '')),
                'position_name' => $employee->position?->name,
                'shifts' => $shifts,
                'total_minutes' => array_sum(array_map(
                    fn ($shift) => $shift['start']->diffInMinutes($shift['end']),
                    $shifts
                )),
            ];
        })->all();
    }

    /**
     * Reconstruit les vacations planifiees de la periode a partir de
     * `employee_schedules`. Une vacation dont l'heure de fin est anterieure ou
     * egale a l'heure de debut se termine le lendemain (garde de nuit, 24h).
     *
     * @return array<int, array{start: Carbon, end: Carbon, schedule_id: int}>
     */
    private function buildPlannedShifts(Employee $employee, Carbon $periodStart, Carbon $periodEnd): array
    {
        $schedules = $employee->schedules()
            ->where('is_active', true)
            ->get();

        $shifts = [];

        foreach ($schedules as $schedule) {
            if (!$schedule->start_time || !$schedule->end_time) {
                continue;
            }

            foreach ($this->scheduleDates($schedule, $periodStart, $periodEnd) as $date) {
                $start = $this->combine($date, $schedule->start_time);
                $end = $this->combine($date, $schedule->end_time);

                if ($end->lessThanOrEqualTo($start)) {
                    $end->addDay();
                }

                // Vacation longue (24h/48h) exprimee via daily_hours.
                if ($schedule->schedule_type === 'rotation' && $schedule->daily_hours > 0) {
                    $end = $start->copy()->addMinutes((int) round((float) $schedule->daily_hours * 60));
                }

                $shifts[] = [
                    'start' => $start,
                    'end' => $end,
                    'schedule_id' => $schedule->id,
                ];
            }
        }

        usort($shifts, fn ($a, $b) => $a['start'] <=> $b['start']);

        // Un meme creneau peut etre decrit par deux regles: on ne le compte qu'une fois.
        $unique = [];
        foreach ($shifts as $shift) {
            $key = $shift['start']->toDateTimeString() . '|' . $shift['end']->toDateTimeString();
            $unique[$key] ??= $shift;
        }

        return array_values($unique);
    }

    /**
     * Dates couvertes par une regle de planning sur la periode.
     *
     * @return array<int, Carbon>
     */
    private function scheduleDates($schedule, Carbon $periodStart, Carbon $periodEnd): array
    {
        // Horaire planifie: une date precise.
        if ($schedule->schedule_type === 'planifie') {
            $date = $schedule->schedule_date ?? $schedule->specific_date;

            if (!$date) {
                return [];
            }

            $date = Carbon::parse($date)->startOfDay();

            return $date->betweenIncluded($periodStart, $periodEnd) ? [$date] : [];
        }

        // Horaires fixes et rotations: on deroule la periode.
        $from = $schedule->start_date
            ? Carbon::parse($schedule->start_date)->startOfDay()->max($periodStart)
            : $periodStart->copy();

        $to = $schedule->end_date
            ? Carbon::parse($schedule->end_date)->endOfDay()->min($periodEnd)
            : $periodEnd->copy();

        if ($from->greaterThan($to)) {
            return [];
        }

        $customDays = is_array($schedule->custom_days) ? array_map('strtolower', $schedule->custom_days) : [];
        $dates = [];
        $cursor = $from->copy();

        while ($cursor->lessThanOrEqualTo($to)) {
            if ($this->matchesSchedule($schedule, $cursor, $customDays)) {
                $dates[] = $cursor->copy();
            }

            $cursor->addDay();
        }

        return $dates;
    }

    private function matchesSchedule($schedule, Carbon $date, array $customDays): bool
    {
        if ($schedule->schedule_type === 'rotation') {
            $work = max(1, (int) ($schedule->work_days_count ?: 1));
            $rest = max(0, (int) ($schedule->rest_days_count ?: 0));
            $cycle = $work + $rest;

            if ($cycle <= 0 || !$schedule->start_date) {
                return false;
            }

            $offset = Carbon::parse($schedule->start_date)->startOfDay()->diffInDays($date);

            return ($offset % $cycle) < $work;
        }

        if ($customDays) {
            return in_array(strtolower($date->locale('en')->dayName), $customDays, true);
        }

        if ($schedule->day_of_week !== null) {
            return (int) $schedule->day_of_week === $date->dayOfWeekIso;
        }

        return false;
    }

    private function combine(Carbon $date, $time): Carbon
    {
        $time = $time instanceof CarbonInterface ? $time->format('H:i:s') : (string) $time;
        [$hour, $minute, $second] = array_pad(explode(':', $time), 3, '0');

        return $date->copy()->setTime((int) $hour, (int) $minute, (int) $second);
    }

    // ------------------------------------------------------------- pointages

    /**
     * Tous les instants de pointage de la periode, elargie de la tolerance
     * pour capter les vacations a cheval sur le mois precedent ou suivant.
     *
     * @return array<int, Carbon> tries chronologiquement
     */
    private function loadPunches(Employee $employee, Carbon $periodStart, Carbon $periodEnd, HonorariumSetting $settings): array
    {
        $margin = max(1, $settings->punch_tolerance_minutes);
        $from = $periodStart->copy()->subMinutes($margin);
        $to = $periodEnd->copy()->addMinutes($margin);

        $punches = AttendanceTransaction::where('employee_id', $employee->id)
            ->whereBetween('punch_time', [$from, $to])
            ->orderBy('punch_time')
            ->pluck('punch_time')
            ->map(fn ($value) => Carbon::parse($value))
            ->all();

        // La table consolidee complete les pointages bruts, souvent partiels.
        $attendances = DailyAttendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
            ->get(['check_in', 'check_out']);

        foreach ($attendances as $attendance) {
            foreach ([$attendance->check_in, $attendance->check_out] as $moment) {
                if ($moment) {
                    $punches[] = Carbon::parse($moment);
                }
            }
        }

        usort($punches, fn (Carbon $a, Carbon $b) => $a <=> $b);

        return $punches;
    }

    /**
     * Periodes d'absence justifiee (conge, permission, mission approuves).
     *
     * @return array<int, array{start: Carbon, end: Carbon, label: string}>
     */
    private function loadAbsenceCover(Employee $employee, Carbon $periodStart, Carbon $periodEnd): array
    {
        $cover = [];

        $leaves = Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $periodEnd)
            ->where('end_date', '>=', $periodStart)
            ->get();

        foreach ($leaves as $leave) {
            $cover[] = [
                'start' => Carbon::parse($leave->start_date)->startOfDay(),
                'end' => Carbon::parse($leave->end_date)->endOfDay(),
                'label' => 'Congé',
            ];
        }

        $permissions = EmployeePermission::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        foreach ($permissions as $permission) {
            $start = $permission->date_debut ?? $permission->date;
            $end = $permission->date_fin ?? $permission->date;

            if (!$start) {
                continue;
            }

            $cover[] = [
                'start' => Carbon::parse($start)->startOfDay(),
                'end' => Carbon::parse($end ?: $start)->endOfDay(),
                'label' => 'Permission',
            ];
        }

        $missions = Mission::where('employee_id', $employee->id)
            ->where('start_date', '<=', $periodEnd)
            ->where('end_date', '>=', $periodStart)
            ->get();

        foreach ($missions as $mission) {
            $cover[] = [
                'start' => Carbon::parse($mission->start_date),
                'end' => Carbon::parse($mission->end_date),
                'label' => 'Mission',
            ];
        }

        return $cover;
    }

    // --------------------------------------------------------------- analyse

    /**
     * Confronte une vacation planifiee aux pointages reels.
     */
    private function analyseShift(
        Employee $employee,
        array $shift,
        array $punches,
        array $absenceCover,
        HonorariumSetting $settings,
        int $sequence
    ): array {
        /** @var Carbon $plannedStart */
        $plannedStart = $shift['start'];
        /** @var Carbon $plannedEnd */
        $plannedEnd = $shift['end'];

        $plannedMinutes = $plannedStart->diffInMinutes($plannedEnd);
        $tolerance = $settings->punch_tolerance_minutes;

        $windowStart = $plannedStart->copy()->subMinutes($tolerance);
        $windowEnd = $plannedEnd->copy()->addMinutes($tolerance);

        $matched = array_values(array_filter(
            $punches,
            fn (Carbon $punch) => $punch->betweenIncluded($windowStart, $windowEnd)
        ));

        $actualStart = $matched ? $matched[0] : null;
        $actualEnd = count($matched) > 1 ? end($matched) : null;

        $occupationType = $this->resolveOccupationType($employee->client_id, $plannedStart);
        $hourlyRate = $this->resolveHourlyRate($employee, $occupationType);

        $detail = [
            'sequence' => $sequence,
            'planned_start' => $plannedStart,
            'planned_end' => $plannedEnd,
            'actual_start' => $actualStart,
            'actual_end' => $actualEnd,
            'planned_minutes' => $plannedMinutes,
            'validated_minutes' => 0,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'is_absence' => false,
            'is_covered' => false,
            'occupation_type_id' => $occupationType?->id,
            'hourly_rate' => $hourlyRate,
            'amount' => 0.0,
            'observation' => null,
        ];

        // Absence justifiee: ni presence, ni absence, ni remuneration.
        if ($label = $this->coverLabel($absenceCover, $plannedStart, $plannedEnd)) {
            $detail['is_covered'] = true;
            $detail['observation'] = $label;

            return $detail;
        }

        // Aucun pointage: absence non justifiee.
        if (!$actualStart) {
            $detail['is_absence'] = true;
            $detail['observation'] = 'Absence non justifiée';

            return $detail;
        }

        // Un seul pointage: entree sans sortie, rien de validable.
        if (!$actualEnd) {
            $detail['late_minutes'] = max(0, $plannedStart->diffInMinutes($actualStart, false));
            $detail['early_leave_minutes'] = $plannedMinutes;
            $detail['observation'] = 'Pointage de sortie manquant';

            return $detail;
        }

        // §1.1: intersection prevu / effectue, plafonnee a la duree prevue.
        $overlapStart = $actualStart->greaterThan($plannedStart) ? $actualStart : $plannedStart;
        $overlapEnd = $actualEnd->lessThan($plannedEnd) ? $actualEnd : $plannedEnd;

        $validated = $overlapEnd->greaterThan($overlapStart)
            ? min($overlapStart->diffInMinutes($overlapEnd), $plannedMinutes)
            : 0;

        $detail['validated_minutes'] = $validated;
        $detail['late_minutes'] = max(0, $plannedStart->diffInMinutes($actualStart, false));
        $detail['early_leave_minutes'] = max(0, $actualEnd->diffInMinutes($plannedEnd, false));
        $detail['overtime_minutes'] = max(0, $actualStart->diffInMinutes($actualEnd) - $plannedMinutes);
        $detail['amount'] = round($validated / 60 * $hourlyRate, 2);

        return $detail;
    }

    private function coverLabel(array $absenceCover, Carbon $start, Carbon $end): ?string
    {
        foreach ($absenceCover as $cover) {
            if ($start->lessThanOrEqualTo($cover['end']) && $end->greaterThanOrEqualTo($cover['start'])) {
                return $cover['label'];
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ taux

    /**
     * Type d'occupation applicable: jour ferie d'abord, puis week-end, puis
     * creneau horaire.
     */
    private function resolveOccupationType(int $clientId, Carbon $moment): ?OccupationType
    {
        $types = $this->occupationTypes[$clientId] ??= OccupationType::forClient($clientId)
            ->active()
            ->get();

        if ($types->isEmpty()) {
            return null;
        }

        if ($this->isHoliday($clientId, $moment)) {
            if ($type = $types->firstWhere('applies_to_holiday', true)) {
                return $type;
            }
        }

        if ($moment->isWeekend()) {
            if ($type = $types->firstWhere('applies_to_weekend', true)) {
                return $type;
            }
        }

        $minutes = $moment->hour * 60 + $moment->minute;

        foreach ($types as $type) {
            if (!$type->start_time || !$type->end_time) {
                continue;
            }

            $from = $type->start_time->hour * 60 + $type->start_time->minute;
            $to = $type->end_time->hour * 60 + $type->end_time->minute;

            // Creneau a cheval sur minuit (ex: 19h00 -> 07h00).
            $inRange = $from <= $to
                ? ($minutes >= $from && $minutes < $to)
                : ($minutes >= $from || $minutes < $to);

            if ($inRange) {
                return $type;
            }
        }

        return null;
    }

    private function isHoliday(int $clientId, Carbon $date): bool
    {
        $holidays = $this->holidays[$clientId] ??= Holiday::where('client_id', $clientId)
            ->where('is_working_day', false)
            ->get()
            ->map(fn ($holiday) => [
                'date' => Carbon::parse($holiday->holiday_date),
                'recurring' => (bool) $holiday->is_recurring,
            ]);

        foreach ($holidays as $holiday) {
            if ($holiday['recurring']) {
                if ($holiday['date']->format('m-d') === $date->format('m-d')) {
                    return true;
                }
            } elseif ($holiday['date']->isSameDay($date)) {
                return true;
            }
        }

        return false;
    }

    /**
     * §1.2: le taux contextuel l'emporte, sinon le taux de base du poste.
     */
    private function resolveHourlyRate(Employee $employee, ?OccupationType $occupationType): float
    {
        $position = $employee->position;

        if ($occupationType) {
            $rate = Rate::resolve(
                $employee->client_id,
                $occupationType->id,
                $position?->speciality_id,
                $position?->staff_profile_id
            );

            if ($rate) {
                return (float) $rate->hourly_rate;
            }
        }

        return (float) ($position?->hourly_rate ?? 0);
    }

    // --------------------------------------------------------------- totaux

    /**
     * Agrege les vacations et applique les penalites et avantages du point 6.1.
     */
    private function summarise(Employee $employee, array $details, HonorariumSetting $settings): array
    {
        $sum = fn (string $key) => array_sum(array_column($details, $key));

        $plannedShifts = count($details);
        $coveredShifts = count(array_filter($details, fn ($d) => $d['is_covered']));
        $absenceCount = count(array_filter($details, fn ($d) => $d['is_absence']));
        $attendedShifts = count(array_filter($details, fn ($d) => !$d['is_absence'] && !$d['is_covered'] && $d['actual_start']));
        $lateShifts = count(array_filter($details, fn ($d) => $d['late_minutes'] > 0));

        // Les vacations couvertes sortent du calcul du taux de presence.
        $countableShifts = $plannedShifts - $coveredShifts;

        $lateMinutes = $sum('late_minutes');
        $overtimeMinutes = $sum('overtime_minutes');
        $gross = round(array_sum(array_column($details, 'amount')), 2);

        $absencePenalty = 0.0;
        $latePenalty = 0.0;
        $overtimeBonus = 0.0;

        if ($settings->penalty_enabled) {
            $absencePenalty = $gross * $this->penaltyRatio(
                $absenceCount,
                $settings->absence_count_threshold,
                (float) $settings->absence_penalty_percent,
                $settings->penalty_mode
            );

            $latePenalty = $gross * $this->penaltyRatio(
                $lateMinutes,
                $settings->late_minutes_threshold,
                (float) $settings->late_penalty_percent,
                $settings->penalty_mode
            );
        }

        if ($settings->overtime_enabled) {
            $overtimeBonus = $gross * $this->penaltyRatio(
                $overtimeMinutes,
                $settings->overtime_minutes_threshold,
                (float) $settings->overtime_bonus_percent,
                $settings->penalty_mode
            );
        }

        // Les penalites ne peuvent pas rendre le montant negatif.
        $totalPenalty = min($absencePenalty + $latePenalty, $gross);

        if ($absencePenalty + $latePenalty > 0) {
            $scale = $totalPenalty / ($absencePenalty + $latePenalty);
            $absencePenalty *= $scale;
            $latePenalty *= $scale;
        }

        $net = $gross - $absencePenalty - $latePenalty + $overtimeBonus;

        $observations = array_values(array_unique(array_filter(array_column($details, 'observation'))));

        return [
            'employee_id' => $employee->id,
            'emp_code' => $employee->emp_code,
            'employee_name' => trim($employee->first_name . ' ' . ($employee->last_name ?? '')),
            'position_name' => $employee->position?->name,
            'hourly_rate' => $employee->position ? (float) $employee->position->hourly_rate : 0.0,
            'bank_name' => $employee->bank?->name,
            'account_number' => $employee->account_number,

            'planned_minutes' => $sum('planned_minutes'),
            'worked_minutes' => $sum('validated_minutes') + $overtimeMinutes,
            'validated_minutes' => $sum('validated_minutes'),
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $sum('early_leave_minutes'),
            'overtime_minutes' => $overtimeMinutes,

            'planned_shifts' => $plannedShifts,
            'attended_shifts' => $attendedShifts,
            'absence_count' => $absenceCount,
            'presence_rate' => $countableShifts > 0
                ? round($attendedShifts / $countableShifts * 100, 2)
                : 0.0,
            'punctuality_rate' => $attendedShifts > 0
                ? round(($attendedShifts - $lateShifts) / $attendedShifts * 100, 2)
                : 0.0,

            'gross_amount' => $gross,
            'late_penalty_amount' => round($latePenalty, 2),
            'absence_penalty_amount' => round($absencePenalty, 2),
            'overtime_bonus_amount' => round($overtimeBonus, 2),
            'net_amount' => round($net, 2),

            'observation' => $observations ? implode(' ; ', $observations) : null,
            'details' => $details,
        ];
    }

    /**
     * Part du brut a prelever ou a ajouter.
     * `once` applique le pourcentage une fois des le seuil atteint,
     * `per_tranche` l'applique par tranche entamee.
     */
    private function penaltyRatio(int $observed, int $threshold, float $percent, string $mode): float
    {
        if ($threshold <= 0 || $observed < $threshold || $percent <= 0) {
            return 0.0;
        }

        $times = $mode === 'once' ? 1 : intdiv($observed, $threshold);

        return $times * $percent / 100;
    }
}
