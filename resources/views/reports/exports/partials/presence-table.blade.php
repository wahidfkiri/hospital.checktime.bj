{{--
    Un tableau du rapport présence & ponctualité.

    Extrait en partiel parce qu'il sert deux dispositions : un tableau unique
    portant toutes les colonnes, ou un tableau par section — chacun sur sa page.

    Variables attendues : $tableColumns (colonnes de CE tableau), $catalogue,
    $lignes, $options, $matriculeSousLeNom, $classeTaux.
--}}
@php
    use App\Reports\PresencePonctualiteColumns;

    // Regroupement des en-têtes : les colonnes d'une même section arrivent
    // contiguës, l'ordre suivant celui du catalogue.
    $blocs = [];
    foreach ($tableColumns as $cle) {
        $def = $catalogue[$cle];
        $dernier = count($blocs) - 1;

        if ($def['grouped'] && $dernier >= 0 && $blocs[$dernier]['group'] === $def['group']) {
            $blocs[$dernier]['columns'][] = $cle;
            continue;
        }

        $blocs[] = [
            'group' => $def['group'],
            'label' => $def['group_label'],
            'grouped' => $def['grouped'],
            'columns' => [$cle],
        ];
    }

    $totaux = PresencePonctualiteColumns::totals($tableColumns, $lignes->all());

    // Position de la première colonne totalisable : celles qui la précèdent
    // sont fusionnées pour porter le libellé « TOTAUX ».
    $premierTotal = null;
    foreach ($tableColumns as $i => $cle) {
        if (($catalogue[$cle]['total'] ?? null) !== null) {
            $premierTotal = $i;
            break;
        }
    }

    $afficherTotaux = $options['show_totals'] && $premierTotal !== null && $lignes->isNotEmpty();
@endphp

<table>
    <thead>
        <tr>
            @foreach($blocs as $bloc)
                @if($bloc['grouped'])
                    <th colspan="{{ count($bloc['columns']) }}" class="section-title">{{ $bloc['label'] }}</th>
                @else
                    @php $cle = $bloc['columns'][0]; @endphp
                    <th rowspan="2" style="width: {{ $catalogue[$cle]['width'] }};">{{ $catalogue[$cle]['label'] }}</th>
                @endif
            @endforeach
        </tr>
        <tr class="sub-header">
            @foreach($blocs as $bloc)
                @if($bloc['grouped'])
                    @foreach($bloc['columns'] as $cle)
                        <th style="width: {{ $catalogue[$cle]['width'] }};">{{ $catalogue[$cle]['label'] }}</th>
                    @endforeach
                @endif
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($lignes as $index => $employee)
            <tr>
                @foreach($tableColumns as $cle)
                    @php
                        $def = $catalogue[$cle];
                        $valeur = PresencePonctualiteColumns::value($cle, $employee, $index);
                    @endphp

                    @if($cle === 'employee_name')
                        <td class="employee-name">
                            {{ $valeur }}
                            @if($matriculeSousLeNom)
                                <br><small style="color: #666;">({{ $employee['employee_code'] }})</small>
                            @endif
                        </td>
                    @elseif($cle === 'observation')
                        <td class="cell-observation">
                            {{ $valeur }}
                            <br><span class="total-rate">Total taux: {{ number_format($employee['total_rate'], 1) }}%</span>
                        </td>
                    @elseif($def['type'] === 'percent')
                        <td><span class="{{ $classeTaux($valeur) }}">{{ $valeur }}%</span></td>
                    @else
                        <td class="cell-{{ $def['align'] === 'left' ? 'left' : 'center' }}">{{ $valeur }}</td>
                    @endif
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($tableColumns) }}" style="padding: 12px;">
                    Aucune donnée sur la période sélectionnée.
                </td>
            </tr>
        @endforelse

        @if($afficherTotaux)
            <tr class="total-row">
                @if($premierTotal > 0)
                    <td colspan="{{ $premierTotal }}" style="text-align: right;"><strong>TOTAUX / MOYENNES :</strong></td>
                @endif

                @foreach(array_slice($tableColumns, $premierTotal) as $cle)
                    @php $valeur = $totaux[$cle] ?? ''; @endphp

                    @if($catalogue[$cle]['type'] === 'percent' && $valeur !== '')
                        <td><strong class="{{ $classeTaux((float) $valeur) }}">{{ $valeur }}%</strong></td>
                    @else
                        <td><strong>{{ $valeur !== '' ? $valeur : '-' }}</strong></td>
                    @endif
                @endforeach
            </tr>
        @endif
    </tbody>
</table>
