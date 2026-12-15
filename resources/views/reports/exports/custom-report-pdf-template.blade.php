{{--
    Édition PDF du rapport d'assiduité et de ponctualité, pilotée par un modèle.

    Les colonnes ne sont plus écrites en dur : elles proviennent de $columns
    (clés validées contre le catalogue) et sont décrites par $catalogue.
    Le modèle « standard » livré par défaut reproduit exactement la mise en page
    d'origine, pour qu'aucune édition déjà en usage ne change de forme.

    Deux dispositions :
      - single      : un seul tableau portant toutes les colonnes retenues ;
      - per_section : un tableau par section, chacun sur sa propre page.

    Variables attendues : $columns, $catalogue, $options, $report_data, $client,
    $start_date, $end_date, $export_date, $period_days, $total_employees,
    $signatairePostes, $template_name.
--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rapport Présence &amp; Ponctualité - {{ $start_date }} au {{ $end_date }}</title>
    <style>
        @page { margin: 20px; font-family: DejaVu Sans, sans-serif; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.3; color: #000; }

        .header { text-align: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #000; }
        .client-logo { position: absolute; left: 0; top: 0; max-width: 150px; max-height: 70px; object-fit: contain; }
        .header-content { text-align: center; padding-top: 5px; }
        .title { font-size: 16px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; }
        .period-info { text-align: center; margin-bottom: 10px; font-size: 11px; font-weight: bold; }
        .client-info { text-align: left; font-size: 10px; }

        .sort-info { text-align: center; font-size: 9px; font-style: italic; margin-bottom: 5px; color: #555; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #000; padding: 4px 3px; font-size: 9px; text-align: center; vertical-align: middle; }
        th { background-color: #e8e8e8; font-weight: bold; }
        .section-title { background-color: #d0d0d0; text-transform: uppercase; }
        .sub-header th { background-color: #f0f0f0; }

        .employee-name { text-align: left; font-weight: bold; }
        .cell-left { text-align: left; }
        .cell-center { text-align: center; }
        .cell-observation { text-align: left; font-size: 8px; }

        .rate-high { color: #008000; font-weight: bold; }
        .rate-medium { color: #ff9900; font-weight: bold; }
        .rate-low { color: #ff0000; font-weight: bold; }

        .total-row { background-color: #e8e8e8; font-weight: bold; }
        .total-rate { color: #666; font-size: 7px; }

        /* Disposition « un tableau par page » */
        .page-suivante { page-break-before: always; }
        .titre-section {
            font-size: 13px; font-weight: bold; text-transform: uppercase;
            margin: 0 0 8px 0; padding-bottom: 4px; border-bottom: 1px solid #000;
        }
        .rappel-periode { font-size: 9px; color: #555; margin-bottom: 8px; }

        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 8px; color: #666; }
    </style>
</head>
<body>
@php
    use App\Reports\PresencePonctualiteColumns;

    // Le matricule n'apparaît sous le nom que s'il n'a pas sa propre colonne.
    $matriculeSousLeNom = in_array('employee_name', $columns, true)
        && !in_array('employee_code', $columns, true);

    // Classement inchangé : somme des deux taux, décroissante.
    $lignes = collect($report_data)->map(function ($employee) {
        $employee['total_rate'] = floatval($employee['presence_data']['rate'] ?? 0)
            + floatval($employee['ponctualite_data']['rate'] ?? 0);

        return $employee;
    })->sortByDesc('total_rate')->values();

    $classeTaux = fn ($taux) => $taux >= 90 ? 'rate-high' : ($taux >= 80 ? 'rate-medium' : 'rate-low');

    $groupes = PresencePonctualiteColumns::groups();

    /*
     * Découpage en tableaux distincts.
     *
     * Les colonnes d'identification ne forment pas une page à elles seules :
     * elles sont reprises en tête de chaque tableau, faute de quoi une page
     * « Ponctualité » ne serait qu'une colonne de chiffres sans savoir à qui
     * ils se rapportent.
     */
    $colonnesIdentite = array_values(array_intersect(
        array_keys($groupes['identite']['columns']), $columns
    ));

    $sections = [];
    foreach ($groupes as $cleGroupe => $groupe) {
        if ($cleGroupe === 'identite') {
            continue;
        }

        $propres = array_values(array_intersect(array_keys($groupe['columns']), $columns));

        if (empty($propres)) {
            continue;
        }

        $sections[] = [
            'label' => $groupe['label'],
            'columns' => array_merge($colonnesIdentite, $propres),
        ];
    }

    /*
     * Repli sur le tableau unique quand le découpage n'a pas de sens : aucune
     * section de données retenue (le modèle ne porte que de l'identification),
     * ou une seule — une seule section ne gagne rien à être « séparée ».
     */
    $parSection = $options['layout'] === 'per_section' && count($sections) >= 2;

    // Sans colonne d'identification, les lignes seraient anonymes d'une page à
    // l'autre : on rétablit au moins le nom.
    if ($parSection && empty($colonnesIdentite)) {
        foreach ($sections as $i => $section) {
            $sections[$i]['columns'] = array_merge(['employee_name'], $section['columns']);
        }
    }
@endphp

    <div class="header">
        @if(isset($client->logo) && $client->logo)
            <img src="<?php echo $_SERVER["DOCUMENT_ROOT"]; ?>/storage/app/public/<?php echo $client->logo; ?>" alt="{{ $client->raison_sociale }}" class="client-logo">
        @endif
        <div class="header-content">
            <div class="title">RAPPORT DE PRÉSENCE &amp; PONCTUALITÉ</div>
            <div class="period-info">
                Période : {{ \Carbon\Carbon::parse($start_date)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($end_date)->format('d/m/Y') }}
                ({{ $period_days }} jours)
            </div>
            <div class="client-info">
                Client : {{ $client->name }} |
                Employés : {{ $total_employees }} |
                Modèle : {{ $template_name }} |
                Exporté le : {{ $export_date->format('d/m/Y à H:i') }}
            </div>
        </div>
    </div>

    <div class="sort-info">
        Les employés sont classés par ordre décroissant de la somme des taux de présence et ponctualité
    </div>

    @if($parSection)
        @foreach($sections as $rang => $section)
            {{-- La première section reste sous l'en-tête ; les suivantes ouvrent une page. --}}
            <div @class(['page-suivante' => $rang > 0])>
                <div class="titre-section">{{ $section['label'] }}</div>
                <div class="rappel-periode">
                    {{ $client->name }} — période du
                    {{ \Carbon\Carbon::parse($start_date)->format('d/m/Y') }} au
                    {{ \Carbon\Carbon::parse($end_date)->format('d/m/Y') }}
                    ({{ $rang + 1 }}/{{ count($sections) }})
                </div>

                @include('reports.exports.partials.presence-table', [
                    'tableColumns' => $section['columns'],
                    'catalogue' => $catalogue,
                    'lignes' => $lignes,
                    'options' => $options,
                    'matriculeSousLeNom' => $matriculeSousLeNom,
                    'classeTaux' => $classeTaux,
                ])
            </div>
        @endforeach
    @else
        @include('reports.exports.partials.presence-table', [
            'tableColumns' => $columns,
            'catalogue' => $catalogue,
            'lignes' => $lignes,
            'options' => $options,
            'matriculeSousLeNom' => $matriculeSousLeNom,
            'classeTaux' => $classeTaux,
        ])
    @endif

    @if($options['show_signatures'])
        @include('reports.exports.partials.signataires', ['signatairePostes' => $signatairePostes ?? collect()])
    @endif

    <div style="margin-top: 15px; font-size: 8px; color: #666;">
        <p><strong>Légende :</strong></p>
        <p>
            • <span style="color: #008000;">Taux ≥ 90%</span> : Excellent |
            • <span style="color: #ff9900;">Taux 80-89%</span> : Satisfaisant |
            • <span style="color: #ff0000;">Taux &lt; 80%</span> : À améliorer
        </p>
        <p><strong>Notes :</strong>
            1. Les employés sont classés par ordre décroissant de la somme des taux de présence et ponctualité.<br>
            2. Les statistiques portent uniquement sur les jours ouvrés (lundi-vendredi).<br>
            3. Les weekends et jours fériés ne sont pas inclus dans le calcul.</p>
    </div>

    <div class="footer">
        <span class="page-number"></span> |
        Rapport généré par le logiciel PRESENCIA le {{ $export_date->format('d/m/Y à H:i') }}
    </div>
</body>
</html>
