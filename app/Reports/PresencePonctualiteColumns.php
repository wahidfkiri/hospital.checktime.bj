<?php

namespace App\Reports;

/**
 * Catalogue des colonnes disponibles pour le rapport d'assiduite et de
 * ponctualite.
 *
 * Source unique de verite : la page de parametrage coche dans ce catalogue, la
 * validation d'un modele s'y refere, et le PDF s'y refere pour libeller, aligner
 * et totaliser. Ajouter une colonne au rapport revient donc a ajouter une entree
 * ici, sans toucher ni au controleur ni a la vue.
 *
 * Les sections marquees `grouped` recoivent un en-tete fusionne sur deux lignes
 * (« PRESENCE AU POSTE », « PONCTUALITE ») ; les autres restent des colonnes
 * simples, comme sur l'edition d'origine.
 */
class PresencePonctualiteColumns
{
    public const REPORT_KEY = 'presence-ponctualite';

    /**
     * @return array<string, array{label: string, grouped: bool, columns: array<string, array>}>
     */
    public static function groups(): array
    {
        return [
            'identite' => [
                'label' => 'Identification',
                'grouped' => false,
                'columns' => [
                    'order_number' => [
                        'label' => "N° d'ordre", 'align' => 'center', 'width' => '5%', 'type' => 'text',
                    ],
                    'employee_code' => [
                        'label' => 'Matricule', 'align' => 'center', 'width' => '7%', 'type' => 'text',
                    ],
                    'employee_name' => [
                        'label' => 'Nom et Prénoms', 'align' => 'left', 'width' => '18%', 'type' => 'text',
                    ],
                    'department_name' => [
                        'label' => 'Département', 'align' => 'left', 'width' => '12%', 'type' => 'text',
                    ],
                ],
            ],

            'presence' => [
                'label' => 'PRÉSENCE AU POSTE',
                'grouped' => true,
                'columns' => [
                    'present' => [
                        'label' => 'Présence', 'align' => 'center', 'width' => '6%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'absent' => [
                        'label' => 'Absence', 'align' => 'center', 'width' => '6%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'presence_rate' => [
                        'label' => 'Taux de présence', 'align' => 'center', 'width' => '9%',
                        'type' => 'percent', 'total' => 'avg',
                    ],
                    'present_days_display' => [
                        'label' => 'Détail', 'align' => 'center', 'width' => '8%', 'type' => 'text',
                    ],
                ],
            ],

            'ponctualite' => [
                'label' => 'PONCTUALITÉ',
                'grouped' => true,
                'columns' => [
                    'on_time' => [
                        'label' => "À l'heure", 'align' => 'center', 'width' => '6%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'late' => [
                        'label' => 'Retard', 'align' => 'center', 'width' => '6%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'early_leave' => [
                        'label' => 'Départ anticipé', 'align' => 'center', 'width' => '7%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'half_day' => [
                        'label' => 'Demi-journée', 'align' => 'center', 'width' => '7%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'ponctualite_rate' => [
                        'label' => 'Taux de ponctualité', 'align' => 'center', 'width' => '9%',
                        'type' => 'percent', 'total' => 'avg',
                    ],
                ],
            ],

            'observations' => [
                'label' => 'Observations',
                'grouped' => false,
                'columns' => [
                    'mission_count' => [
                        'label' => 'Missions', 'align' => 'center', 'width' => '6%',
                        'type' => 'number', 'total' => 'sum',
                    ],
                    'observation' => [
                        'label' => 'Observation', 'align' => 'left', 'width' => '20%', 'type' => 'text',
                    ],
                ],
            ],
        ];
    }

    /**
     * Catalogue aplati : cle de colonne => definition enrichie de sa section.
     *
     * @return array<string, array>
     */
    public static function all(): array
    {
        $flat = [];

        foreach (static::groups() as $groupKey => $group) {
            foreach ($group['columns'] as $key => $definition) {
                $flat[$key] = $definition + [
                    'group' => $groupKey,
                    'group_label' => $group['label'],
                    'grouped' => $group['grouped'],
                ];
            }
        }

        return $flat;
    }

    /**
     * Colonnes du modele livre par defaut : elles reproduisent a l'identique
     * l'edition existante, pour qu'aucun rapport deja en usage ne change de
     * forme du seul fait de l'ajout des modeles.
     *
     * @return array<int, string>
     */
    public static function defaultKeys(): array
    {
        return [
            'order_number',
            'employee_name',
            'present',
            'absent',
            'presence_rate',
            'present_days_display',
            'on_time',
            'late',
            'ponctualite_rate',
            'observation',
        ];
    }

    /**
     * Ne conserve que des cles connues, sans doublon, et les remet dans l'ordre
     * du catalogue : l'ordre d'affichage ne depend donc pas de l'ordre dans
     * lequel l'utilisateur a coche les cases.
     *
     * @param  array<int, mixed>  $keys
     * @return array<int, string>
     */
    public static function sanitize(array $keys): array
    {
        $connues = array_keys(static::all());
        $retenues = array_intersect($connues, array_map('strval', $keys));

        return array_values($retenues);
    }

    /**
     * Valeur d'une colonne pour une ligne du rapport.
     *
     * @param  array  $row  Ligne produite par CustomReportController
     */
    public static function value(string $key, array $row, int $index)
    {
        switch ($key) {
            case 'order_number':
                return $index + 1;
            case 'employee_code':
                return $row['employee_code'] ?? '';
            case 'employee_name':
                return $row['employee_name'] ?? '';
            case 'department_name':
                return $row['department_name'] ?? '';

            case 'present':
                return $row['presence_data']['present'] ?? 0;
            case 'absent':
                return $row['presence_data']['absent'] ?? 0;
            case 'presence_rate':
                return $row['presence_data']['rate'] ?? 0;
            case 'present_days_display':
                return $row['presence_data']['present_days_display'] ?? '';

            case 'on_time':
                return $row['ponctualite_data']['on_time'] ?? 0;
            case 'late':
                return $row['ponctualite_data']['late'] ?? 0;
            case 'early_leave':
                return $row['ponctualite_data']['early_leave'] ?? 0;
            case 'half_day':
                return $row['ponctualite_data']['half_day'] ?? 0;
            case 'ponctualite_rate':
                return $row['ponctualite_data']['rate'] ?? 0;

            case 'mission_count':
                return count($row['mission_dates'] ?? []);
            case 'observation':
                return $row['observation'] ?? '';
        }

        return '';
    }

    /**
     * Ligne de totaux, calculee a partir des colonnes reellement retenues.
     *
     * Les effectifs se somment, les taux se moyennent, le reste n'a pas de
     * total et reste vide.
     *
     * @param  array<int, string>  $keys
     * @param  array<int, array>   $rows
     * @return array<string, string>
     */
    public static function totals(array $keys, array $rows): array
    {
        $catalogue = static::all();
        $totaux = [];
        $nombre = count($rows);

        foreach ($keys as $key) {
            $mode = $catalogue[$key]['total'] ?? null;

            if ($mode === null || $nombre === 0) {
                $totaux[$key] = '';
                continue;
            }

            $valeurs = [];
            foreach ($rows as $index => $row) {
                $valeurs[] = (float) static::value($key, $row, $index);
            }

            // Valeur nue : le signe « % » est ajoute par la vue, comme pour les
            // cellules du corps du tableau, afin que les deux se presentent
            // identiquement.
            $totaux[$key] = $mode === 'sum'
                ? (string) (int) array_sum($valeurs)
                : (string) round(array_sum($valeurs) / $nombre, 1);
        }

        return $totaux;
    }

    /**
     * Options de mise en page, completees par leurs valeurs par defaut.
     */
    public static function normalizeOptions(?array $options): array
    {
        $options = $options ?? [];

        return [
            'orientation' => in_array($options['orientation'] ?? null, ['portrait', 'landscape'], true)
                ? $options['orientation']
                : 'landscape',
            /*
             * single      : un seul tableau portant toutes les colonnes.
             * per_section : un tableau par section, chacun sur sa propre page.
             * Valeur par defaut `single`, pour que les modeles enregistres avant
             * l'ajout de cette option gardent leur mise en page.
             */
            'layout' => in_array($options['layout'] ?? null, ['single', 'per_section'], true)
                ? $options['layout']
                : 'single',
            /*
             * standard   : le rapport d'assiduite seul ;
             * department : l'edition detaillee, qui ajoute une synthese par
             *              service et le releve des heures d'arrivee/depart.
             * Le bouton d'export est unique : c'est le modele qui decide de
             * l'edition produite.
             */
            'edition' => in_array($options['edition'] ?? null, ['standard', 'department'], true)
                ? $options['edition']
                : 'standard',
            'show_totals' => (bool) ($options['show_totals'] ?? true),
            'show_signatures' => (bool) ($options['show_signatures'] ?? true),
        ];
    }
}
