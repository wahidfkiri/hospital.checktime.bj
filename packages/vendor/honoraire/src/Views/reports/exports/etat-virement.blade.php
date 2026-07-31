{{-- Point 8.5 du CDC : état de virement des honoraires (destiné à la banque). --}}
@php
    use App\Support\HonorariumFormat as F;

    // Un virement sans montant n'a pas lieu d'être.
    $payables = array_values(array_filter($sheets, fn ($sheet) => $sheet['net_amount'] > 0));
    $totalNet = array_sum(array_column($payables, 'net_amount'));
    $missingBank = array_filter($payables, fn ($sheet) => !$sheet['bank_name'] || !$sheet['account_number']);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>État de virement des honoraires — {{ F::period($year, $month) }}</title>
    @include('honoraire::reports.exports.partials.styles')
</head>
<body>

@include('honoraire::reports.exports.partials.header', [
    'title' => 'État de virement des honoraires',
])

<div class="meta">
    <strong>Mois :</strong> {{ F::period($year, $month) }}
    <span style="float: right;"><strong>Bénéficiaires :</strong> {{ count($payables) }}</span>
</div>

<table>
    <thead>
        <tr>
            <th style="width: 5%;">N°</th>
            <th style="width: 32%;">Nom du personnel</th>
            <th style="width: 18%;">Montant payé en F CFA</th>
            <th style="width: 22%;">Nom de la banque</th>
            <th style="width: 23%;">Numéro de compte</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payables as $index => $sheet)
            <tr>
                <td class="text-center">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                <td>{{ $sheet['employee_name'] }}</td>
                <td class="text-right bold">{{ F::money($sheet['net_amount']) }}</td>
                <td>{{ $sheet['bank_name'] ?: '—' }}</td>
                <td>{{ $sheet['account_number'] ?: '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center text-muted" style="padding: 14px;">
                    Aucun montant à virer sur cette période.
                </td>
            </tr>
        @endforelse

        <tr class="total-row">
            <td colspan="2" class="text-right">TOTAL</td>
            <td class="text-right">{{ F::money($totalNet) }}</td>
            <td colspan="2"></td>
        </tr>
    </tbody>
</table>

@if(count($missingBank))
    <div class="summary">
        <strong>Attention :</strong> {{ count($missingBank) }} bénéficiaire(s) sans banque ou sans numéro
        de compte renseigné. Complétez leur fiche dans <em>Gestion des employés</em> avant transmission
        à la banque.
    </div>
@endif

@include('reports.exports.partials.signataires', ['signatairePostes' => $signatairePostes])

<div class="footer-note">
    Généré le {{ $generatedAt->format('d/m/Y à H:i') }}
    @if($run) — clôture {{ $run->status === 'draft' ? 'provisoire' : ($run->status === 'paid' ? 'payée' : 'validée') }} @endif
</div>

</body>
</html>
