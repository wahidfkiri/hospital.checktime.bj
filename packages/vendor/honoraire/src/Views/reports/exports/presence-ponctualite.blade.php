{{-- Point 8.2 du CDC : fiche de présence et ponctualité, une page par personnel. --}}
@php
    use App\Support\HonorariumFormat as F;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche de présence et ponctualité — {{ F::period($year, $month) }}</title>
    @include('honoraire::reports.exports.partials.styles')
</head>
<body>

@foreach($sheets as $sheet)
    <div class="employee-block">
        @include('honoraire::reports.exports.partials.header', [
            'title' => 'Fiche de présence et ponctualité',
        ])

        <div class="meta">
            <strong>Nom :</strong> {{ $sheet['employee_name'] }}
            @if($sheet['position_name']) &nbsp;—&nbsp; {{ $sheet['position_name'] }} @endif
            <span style="float: right;"><strong>Période du :</strong> {{ F::periodRange($year, $month) }}</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">N°</th>
                    <th colspan="2">Horaire prévu</th>
                    <th colspan="2">Horaire effectué</th>
                    <th rowspan="2" style="width: 10%;">Heure validée</th>
                    <th rowspan="2" style="width: 12%;">Cumul de retard et départ anticipé (min)</th>
                    <th rowspan="2" style="width: 8%;">Nombre d'absence</th>
                    <th rowspan="2" style="width: 16%;">Observation</th>
                </tr>
                <tr>
                    <th style="width: 12%;">Date et heure de début</th>
                    <th style="width: 12%;">Date et heure de fin</th>
                    <th style="width: 12%;">Date et heure de début</th>
                    <th style="width: 12%;">Date et heure de fin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sheet['details'] as $detail)
                    <tr class="{{ $detail['is_absence'] ? 'absence' : '' }}">
                        <td class="text-center">{{ str_pad($detail['sequence'], 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="text-center">{{ F::moment($detail['planned_start']) }}</td>
                        <td class="text-center">{{ F::moment($detail['planned_end']) }}</td>
                        <td class="text-center">{{ F::moment($detail['actual_start']) }}</td>
                        <td class="text-center">{{ F::moment($detail['actual_end']) }}</td>
                        <td class="text-center">{{ F::duration($detail['validated_minutes']) }}</td>
                        <td class="text-center">{{ $detail['late_minutes'] + $detail['early_leave_minutes'] }}</td>
                        <td class="text-center">{{ $detail['is_absence'] ? 1 : 0 }}</td>
                        <td>{{ $detail['observation'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted" style="padding: 14px;">
                            Aucune vacation planifiée sur cette période.
                        </td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="5" class="text-right">TOTAL</td>
                    <td class="text-center">{{ F::duration($sheet['validated_minutes']) }}</td>
                    <td class="text-center">{{ $sheet['late_minutes'] + $sheet['early_leave_minutes'] }}</td>
                    <td class="text-center">{{ $sheet['absence_count'] }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-line">
                <strong>Taux de présence :</strong> {{ $sheet['presence_rate'] }} %
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Taux de ponctualité :</strong> {{ $sheet['punctuality_rate'] }} %
            </div>
            <div class="summary-line">
                <strong>Vacations planifiées :</strong> {{ $sheet['planned_shifts'] }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Vacations honorées :</strong> {{ $sheet['attended_shifts'] }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Absences non justifiées :</strong> {{ $sheet['absence_count'] }}
            </div>
        </div>

        @include('reports.exports.partials.signataires', ['signatairePostes' => $signatairePostes])

        <div class="footer-note">
            Généré le {{ $generatedAt->format('d/m/Y à H:i') }}
            @if($run) — clôture {{ $run->status === 'draft' ? 'provisoire' : ($run->status === 'paid' ? 'payée' : 'validée') }} @endif
        </div>
    </div>
@endforeach

</body>
</html>
