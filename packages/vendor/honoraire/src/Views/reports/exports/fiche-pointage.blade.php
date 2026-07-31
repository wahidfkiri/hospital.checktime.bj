{{-- Point 8.3 du CDC : fiche de pointage des honoraires, une page par personnel. --}}
@php
    use App\Support\HonorariumFormat as F;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche de pointage des honoraires — {{ F::period($year, $month) }}</title>
    @include('honoraire::reports.exports.partials.styles')
</head>
<body>

@foreach($sheets as $sheet)
    @php
        $penalties = $sheet['late_penalty_amount'] + $sheet['absence_penalty_amount'];
    @endphp
    <div class="employee-block">
        @include('honoraire::reports.exports.partials.header', [
            'title' => 'Fiche de pointage des honoraires',
        ])

        <div class="meta">
            <strong>Nom :</strong> {{ $sheet['employee_name'] }}
            @if($sheet['position_name']) &nbsp;—&nbsp; {{ $sheet['position_name'] }} @endif
            <span style="float: right;"><strong>Mois :</strong> {{ F::period($year, $month) }}</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">N°</th>
                    <th colspan="2">Horaire prévu</th>
                    <th colspan="2">Horaire effectué</th>
                    <th rowspan="2" style="width: 11%;">Heure validée</th>
                    <th rowspan="2" style="width: 11%;">Taux horaire</th>
                    <th rowspan="2" style="width: 13%;">Montant</th>
                </tr>
                <tr>
                    <th style="width: 14%;">Date et heure de début</th>
                    <th style="width: 14%;">Date et heure de fin</th>
                    <th style="width: 14%;">Date et heure de début</th>
                    <th style="width: 14%;">Date et heure de fin</th>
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
                        <td class="text-right">{{ F::money($detail['hourly_rate']) }}</td>
                        <td class="text-right">{{ F::money($detail['amount']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding: 14px;">
                            Aucune vacation planifiée sur cette période.
                        </td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="5" class="text-right">TOTAL</td>
                    <td class="text-center">{{ F::duration($sheet['validated_minutes']) }}</td>
                    <td></td>
                    <td class="text-right">{{ F::money($sheet['gross_amount']) }} F CFA</td>
                </tr>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-line">
                Montant total : <strong>{{ F::money($sheet['gross_amount']) }} F CFA</strong>
            </div>

            <div class="summary-line">
                Pénalité de retard
                ({{ (float) $settings->late_penalty_percent }} % au-delà de
                {{ $settings->late_minutes_threshold }} min cumulées — {{ $sheet['late_minutes'] }} min constatées)
                : <strong>− {{ F::money($sheet['late_penalty_amount']) }} F CFA</strong>
            </div>

            <div class="summary-line">
                Pénalité d'absence
                ({{ (float) $settings->absence_penalty_percent }} % par tranche de
                {{ $settings->absence_count_threshold }} absence(s) — {{ $sheet['absence_count'] }} constatée(s))
                : <strong>− {{ F::money($sheet['absence_penalty_amount']) }} F CFA</strong>
            </div>

            @if($sheet['overtime_bonus_amount'] > 0)
                <div class="summary-line">
                    Avantage heures supplémentaires
                    ({{ (float) $settings->overtime_bonus_percent }} % — {{ $sheet['overtime_minutes'] }} min)
                    : <strong>+ {{ F::money($sheet['overtime_bonus_amount']) }} F CFA</strong>
                </div>
            @endif

            <div class="summary-total">
                MONTANT TOTAL À PAYER : {{ F::money($sheet['net_amount']) }} F CFA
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
