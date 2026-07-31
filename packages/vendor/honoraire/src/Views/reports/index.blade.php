@extends('layouts.app')

@section('content')
@php
    $monthNames = [
        1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
        'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
    ];

    $reports = [
        [
            'route' => 'honoraires.reports.presence-ponctualite',
            'title' => 'Fiche de présence et ponctualité',
            'reference' => 'Point 8.2',
            'icon' => 'bi-clipboard-check',
            'description' => "Une page par personnel : horaires prévus et effectués, heures validées, cumul de retard et départ anticipé, absences.",
            'per_employee' => true,
        ],
        [
            'route' => 'honoraires.reports.fiche-pointage',
            'title' => 'Fiche de pointage des honoraires',
            'reference' => 'Point 8.3',
            'icon' => 'bi-receipt',
            'description' => "Une page par personnel : heures validées, taux horaire, montant, puis le montant total à payer après pénalités.",
            'per_employee' => true,
        ],
        [
            'route' => 'honoraires.reports.assiduite',
            'title' => "Point d'assiduité et montant total",
            'reference' => 'Point 8.4',
            'icon' => 'bi-bar-chart',
            'description' => "Récapitulatif d'une ligne par personnel, destiné au Directeur : taux de présence et de ponctualité, montant payé.",
            'per_employee' => false,
        ],
        [
            'route' => 'honoraires.reports.etat-virement',
            'title' => 'État de virement des honoraires',
            'reference' => 'Point 8.5',
            'icon' => 'bi-bank',
            'description' => "Destiné à la banque : montant, nom de la banque et numéro de compte de chaque bénéficiaire.",
            'per_employee' => false,
        ],
    ];
@endphp

<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>États des honoraires</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Tableau de bord</a></li>
                                <li class="breadcrumb-item active">États des honoraires</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <section class="section">
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Période</h5>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="shared_month" class="form-label">Mois</label>
                                <select class="form-select" id="shared_month">
                                    @foreach($monthNames as $value => $label)
                                        <option value="{{ $value }}" @selected($value === $month)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="shared_year" class="form-label">Année</label>
                                <input type="number" class="form-control" id="shared_year" value="{{ $year }}" min="2020" max="2100">
                            </div>
                            <div class="col-md-4">
                                <label for="shared_employee" class="form-label">Personnel</label>
                                <select class="form-select" id="shared_employee">
                                    <option value="">Tout le personnel</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}">
                                            {{ $employee->emp_code }} — {{ $employee->first_name }} {{ $employee->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">Ne s'applique qu'aux fiches individuelles.</div>
                            </div>
                            <div class="col-md-2">
                                <div id="run-hint" class="small text-muted"></div>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Si une clôture existe pour le mois choisi, les états reprennent ses montants figés.
                            Sinon, ils sont calculés à la volée. Générez la clôture depuis
                            <a href="{{ route('honoraires.runs.index') }}">Calcul du mois</a> avant l'envoi au personnel.
                        </div>
                    </div>
                </div>

                <div class="row">
                    @foreach($reports as $report)
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="bi {{ $report['icon'] }} fs-3 me-3 text-primary"></i>
                                        <div>
                                            <h5 class="mb-0">{{ $report['title'] }}</h5>
                                            <span class="badge bg-light text-dark">{{ $report['reference'] }}</span>
                                        </div>
                                    </div>
                                    <p class="text-muted flex-grow-1">{{ $report['description'] }}</p>

                                    <form method="POST" action="{{ route($report['route']) }}" class="report-form" target="_blank">
                                        @csrf
                                        <input type="hidden" name="year" class="field-year">
                                        <input type="hidden" name="month" class="field-month">
                                        @if($report['per_employee'])
                                            <input type="hidden" name="employee_id" class="field-employee">
                                        @endif
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-file-earmark-pdf me-1"></i> Générer le PDF
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-2">
                            <i class="bi bi-calendar-week fs-3 me-3 text-primary"></i>
                            <div>
                                <h5 class="mb-0">Planning hebdomadaire</h5>
                                <span class="badge bg-light text-dark">Point 6.2</span>
                            </div>
                        </div>
                        <p class="text-muted">
                            Planning d'une semaine donnée, envoyé chaque dimanche à 10h au personnel.
                            Se filtre par semaine, indépendamment de la période choisie ci-dessus.
                        </p>

                        <form method="POST" action="{{ route('honoraires.reports.planning-hebdo') }}" target="_blank">
                            @csrf
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <label for="week" class="form-label">Semaine du</label>
                                    <input type="date" class="form-control" id="week" name="week"
                                           value="{{ now()->startOfWeek()->format('Y-m-d') }}" required>
                                    <div class="form-text">N'importe quel jour de la semaine visée.</div>
                                </div>
                                <div class="col-md-5">
                                    <label for="planning_employee" class="form-label">Personnel</label>
                                    <select class="form-select" id="planning_employee" name="employee_id">
                                        <option value="">Tout le personnel</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}">
                                                {{ $employee->emp_code }} — {{ $employee->first_name }} {{ $employee->last_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> Générer le PDF
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Clôtures disponibles</h5></div>
                    <div class="card-body">
                        @if($runs->isEmpty())
                            <p class="text-muted mb-0">
                                Aucune clôture enregistrée. Les états seront calculés à la volée.
                            </p>
                        @else
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($runs as $item)
                                    @php
                                        $class = ['draft' => 'bg-secondary', 'validated' => 'bg-success', 'paid' => 'bg-primary'][$item->status];
                                        $label = ['draft' => 'brouillon', 'validated' => 'validée', 'paid' => 'payée'][$item->status];
                                    @endphp
                                    <span class="badge {{ $class }} p-2 run-badge"
                                          data-year="{{ $item->period_year }}" data-month="{{ $item->period_month }}"
                                          style="cursor: pointer;">
                                        {{ $item->period_label }} — {{ $label }}
                                    </span>
                                @endforeach
                            </div>
                            <div class="form-text mt-2">Cliquez sur une clôture pour sélectionner sa période.</div>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    // Les quatre formulaires partagent la meme periode.
    function syncForms() {
        $('.field-year').val($('#shared_year').val());
        $('.field-month').val($('#shared_month').val());
        $('.field-employee').val($('#shared_employee').val());
    }

    $('#shared_year, #shared_month, #shared_employee').on('change input', syncForms);
    $('.run-badge').on('click', function () {
        $('#shared_year').val($(this).data('year'));
        $('#shared_month').val($(this).data('month'));
        syncForms();
    });

    syncForms();
});
</script>
@endsection
