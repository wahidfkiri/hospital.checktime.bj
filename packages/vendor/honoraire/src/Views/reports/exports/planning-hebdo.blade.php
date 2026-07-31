{{-- Point 6.2 du CDC : planning hebdomadaire des honoraires. --}}
@php
    use App\Support\HonorariumFormat as F;

    $dayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Planning du {{ $weekStart->format('d/m/Y') }} au {{ $weekEnd->format('d/m/Y') }}</title>
    @include('honoraire::reports.exports.partials.styles')
</head>
<body>

@foreach($plannings as $planning)
    <div class="employee-block">
        @include('honoraire::reports.exports.partials.header', [
            'title' => 'Planning hebdomadaire',
        ])

        <div class="meta">
            <strong>Nom :</strong> {{ $planning['employee_name'] }}
            @if($planning['position_name']) &nbsp;—&nbsp; {{ $planning['position_name'] }} @endif
            <span style="float: right;">
                <strong>Semaine du</strong> {{ $weekStart->format('d/m/Y') }}
                <strong>au</strong> {{ $weekEnd->format('d/m/Y') }}
            </span>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">N°</th>
                    <th style="width: 15%;">Jour</th>
                    <th style="width: 25%;">Date et heure de début</th>
                    <th style="width: 25%;">Date et heure de fin</th>
                    <th style="width: 15%;">Durée</th>
                    <th style="width: 15%;">Type d'occupation</th>
                </tr>
            </thead>
            <tbody>
                @forelse($planning['shifts'] as $index => $shift)
                    <tr>
                        <td class="text-center">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $dayNames[$shift['start']->dayOfWeekIso - 1] }}</td>
                        <td class="text-center">{{ F::moment($shift['start']) }}</td>
                        <td class="text-center">{{ F::moment($shift['end']) }}</td>
                        <td class="text-center">{{ F::duration($shift['start']->diffInMinutes($shift['end'])) }}</td>
                        <td class="text-center">{{ $shift['occupation_type'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 14px;">
                            Aucune vacation planifiée sur cette semaine.
                        </td>
                    </tr>
                @endforelse

                @if(count($planning['shifts']))
                    <tr class="total-row">
                        <td colspan="4" class="text-right">TOTAL</td>
                        <td class="text-center">{{ F::duration($planning['total_minutes']) }}</td>
                        <td></td>
                    </tr>
                @endif
            </tbody>
        </table>

        @include('reports.exports.partials.signataires', ['signatairePostes' => $signatairePostes])

        <div class="footer-note">Généré le {{ $generatedAt->format('d/m/Y à H:i') }}</div>
    </div>
@endforeach

</body>
</html>
