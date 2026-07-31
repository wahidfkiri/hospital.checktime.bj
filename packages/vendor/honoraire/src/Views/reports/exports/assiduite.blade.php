{{-- Point 8.4 du CDC : point d'assiduité et montant total des honoraires. --}}
@php
    use App\Support\HonorariumFormat as F;

    $totalNet = array_sum(array_column($sheets, 'net_amount'));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Points des présences, ponctualités et montant total des honoraires — {{ F::period($year, $month) }}</title>
    @include('honoraire::reports.exports.partials.styles')
</head>
<body>

@include('honoraire::reports.exports.partials.header', [
    'title' => 'Points des présences, ponctualités et montant total des honoraires',
])

<div class="meta">
    <strong>Mois :</strong> {{ F::period($year, $month) }}
    <span style="float: right;"><strong>Personnel :</strong> {{ count($sheets) }}</span>
</div>

<table>
    <thead>
        <tr>
            <th rowspan="2" style="width: 4%;">N°</th>
            <th rowspan="2" style="width: 20%;">Nom</th>
            <th colspan="2">Présence</th>
            <th colspan="2">Ponctualité</th>
            <th rowspan="2" style="width: 14%;">Montant payé en F CFA</th>
            <th rowspan="2" style="width: 18%;">Observation</th>
        </tr>
        <tr>
            <th style="width: 10%;">Taux de présence</th>
            <th style="width: 9%;">Nombre d'absence</th>
            <th style="width: 10%;">Taux de ponctualité</th>
            <th style="width: 15%;">Cumul de retard et départ anticipé (min)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sheets as $index => $sheet)
            <tr>
                <td class="text-center">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                <td>
                    {{ $sheet['employee_name'] }}
                    @if($sheet['position_name'])
                        <br><span class="text-muted" style="font-size: 8px;">{{ $sheet['position_name'] }}</span>
                    @endif
                </td>
                <td class="text-center">{{ $sheet['presence_rate'] }} %</td>
                <td class="text-center">{{ $sheet['absence_count'] }}</td>
                <td class="text-center">{{ $sheet['punctuality_rate'] }} %</td>
                <td class="text-center">{{ $sheet['late_minutes'] + $sheet['early_leave_minutes'] }}</td>
                <td class="text-right bold">{{ F::money($sheet['net_amount']) }}</td>
                <td style="font-size: 8px;">{{ $sheet['observation'] }}</td>
            </tr>
        @endforeach

        <tr class="total-row">
            <td colspan="6" class="text-right">MONTANT TOTAL</td>
            <td class="text-right">{{ F::money($totalNet) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>

@include('reports.exports.partials.signataires', ['signatairePostes' => $signatairePostes])

<div class="footer-note">
    Généré le {{ $generatedAt->format('d/m/Y à H:i') }}
    @if($run) — clôture {{ $run->status === 'draft' ? 'provisoire' : ($run->status === 'paid' ? 'payée' : 'validée') }} @endif
</div>

</body>
</html>
