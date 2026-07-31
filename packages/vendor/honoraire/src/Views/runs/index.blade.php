@extends('layouts.app')

@section('content')
@php
    $monthNames = [
        1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
        'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
    ];
    $statusBadges = [
        'draft' => ['Brouillon', 'bg-secondary'],
        'validated' => ['Validée', 'bg-success'],
        'paid' => ['Payée', 'bg-primary'],
    ];
@endphp

<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>Calcul des honoraires</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Tableau de bord</a></li>
                                <li class="breadcrumb-item active">Calcul des honoraires</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <section class="section">
                <div class="card">
                    <div class="card-header">
                        <div class="row align-items-end">
                            <div class="col-md-2">
                                <label for="filter_month" class="form-label">Mois</label>
                                <select class="form-select" id="filter_month">
                                    @foreach($monthNames as $value => $label)
                                        <option value="{{ $value }}" @selected($value === $month)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="filter_year" class="form-label">Année</label>
                                <input type="number" class="form-control" id="filter_year" value="{{ $year }}" min="2020" max="2100">
                            </div>
                            <div class="col-md-3">
                                <label for="filter_employee" class="form-label">Personnel</label>
                                <select class="form-select" id="filter_employee">
                                    <option value="">Tout le personnel</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}">
                                            {{ $employee->emp_code }} — {{ $employee->first_name }} {{ $employee->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label d-block">&nbsp;</label>
                                <button type="button" class="btn btn-primary" id="preview-btn">
                                    <i class="bi bi-calculator me-1"></i> Calculer l'aperçu
                                </button>
                                @can('honoraire.runs.generate')
                                <button type="button" class="btn btn-success" id="generate-btn">
                                    <i class="bi bi-lock me-1"></i> Générer la clôture
                                </button>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div id="run-status" class="alert d-none"></div>

                        <div class="row mb-3 d-none" id="totals-row">
                            <div class="col-md-4">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-1">Personnel concerné</h6>
                                        <h4 class="mb-0" id="total-employees">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-1">Montant brut</h6>
                                        <h4 class="mb-0" id="total-gross">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-1">Montant net à payer</h6>
                                        <h4 class="mb-0 text-success" id="total-net">-</h4>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="preview-table" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        <th>Nom</th>
                                        <th>Poste</th>
                                        <th class="text-end">Heures validées</th>
                                        <th class="text-end">Retard (min)</th>
                                        <th class="text-end">Absences</th>
                                        <th class="text-end">Présence</th>
                                        <th class="text-end">Ponctualité</th>
                                        <th class="text-end">Brut</th>
                                        <th class="text-end">Pénalités</th>
                                        <th class="text-end">Bonus</th>
                                        <th class="text-end">Net (F CFA)</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="13" class="text-center text-muted py-4">
                                            Choisissez une période puis lancez le calcul.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Clôtures récentes</h5></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Période</th>
                                        <th>Statut</th>
                                        <th class="text-end">Brut</th>
                                        <th class="text-end">Net</th>
                                        <th>Générée le</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($runs as $item)
                                        @php([$label, $class] = $statusBadges[$item->status])
                                        <tr>
                                            <td>{{ $item->period_label }}</td>
                                            <td><span class="badge {{ $class }}">{{ $label }}</span></td>
                                            <td class="text-end">{{ number_format((float) $item->total_gross, 0, ',', ' ') }}</td>
                                            <td class="text-end">{{ number_format((float) $item->total_net, 0, ',', ' ') }}</td>
                                            <td>{{ $item->generated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                            <td>
                                                @can('honoraire.runs.validate')
                                                    @if($item->status === 'draft')
                                                        <button class="btn btn-sm btn-success status-btn"
                                                                data-id="{{ $item->id }}" data-status="validated">Valider</button>
                                                    @elseif($item->status === 'validated')
                                                        <button class="btn btn-sm btn-primary status-btn"
                                                                data-id="{{ $item->id }}" data-status="paid">Marquer payée</button>
                                                        <button class="btn btn-sm btn-outline-secondary status-btn"
                                                                data-id="{{ $item->id }}" data-status="draft">Rouvrir</button>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-3">Aucune clôture enregistrée.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Detail par vacation -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Détail des vacations</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th rowspan="2" class="align-middle">N°</th>
                                <th colspan="2" class="text-center">Horaire prévu</th>
                                <th colspan="2" class="text-center">Horaire effectué</th>
                                <th rowspan="2" class="align-middle text-end">Heure validée</th>
                                <th rowspan="2" class="align-middle text-end">Retard + départ anticipé</th>
                                <th rowspan="2" class="align-middle text-end">Taux</th>
                                <th rowspan="2" class="align-middle text-end">Montant</th>
                                <th rowspan="2" class="align-middle">Observation</th>
                            </tr>
                            <tr>
                                <th>Début</th><th>Fin</th><th>Début</th><th>Fin</th>
                            </tr>
                        </thead>
                        <tbody id="detail-body"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    const urls = {
        preview:  "{{ route('honoraires.runs.preview') }}",
        detail:   "{{ route('honoraires.runs.detail') }}",
        generate: "{{ route('honoraires.runs.generate') }}",
        status:   "{{ route('honoraires.runs.status', ['id' => '__ID__']) }}"
    };

    function money(value) {
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(value || 0);
    }

    function duration(minutes) {
        if (!minutes) return '0h';
        const h = Math.floor(minutes / 60);
        const m = minutes % 60;
        return h + 'h' + (m ? String(m).padStart(2, '0') + 'min' : '');
    }

    function moment(value) {
        if (!value) return '<span class="text-muted">—</span>';
        const d = new Date(value.replace(' ', 'T'));
        return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' })
             + ' ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    }

    function period() {
        return { year: $('#filter_year').val(), month: $('#filter_month').val() };
    }

    function toast(icon, title) {
        Swal.fire({
            toast: true, position: 'top-end', icon: icon, title: title,
            showConfirmButton: false, timer: 3000, timerProgressBar: true
        });
    }

    $('#preview-btn').on('click', function () {
        const payload = period();
        payload.employee_id = $('#filter_employee').val() || null;

        $('#preview-table tbody').html(
            '<tr><td colspan="13" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Calcul en cours…</td></tr>'
        );

        $.post(urls.preview, payload)
            .done(function (response) {
                const rows = response.data || [];

                $('#total-employees').text(response.totals.employees);
                $('#total-gross').text(money(response.totals.gross) + ' F CFA');
                $('#total-net').text(money(response.totals.net) + ' F CFA');
                $('#totals-row').removeClass('d-none');

                if (!rows.length) {
                    $('#preview-table tbody').html(
                        '<tr><td colspan="13" class="text-center text-muted py-4">Aucun personnel actif sur cette période.</td></tr>'
                    );
                    return;
                }

                const html = rows.map(function (row, index) {
                    return `<tr>
                        <td>${String(index + 1).padStart(2, '0')}</td>
                        <td>${row.employee_name}</td>
                        <td>${row.position_name || '<span class="text-muted">Aucun poste</span>'}</td>
                        <td class="text-end">${duration(row.validated_minutes)}</td>
                        <td class="text-end">${row.late_minutes}</td>
                        <td class="text-end">${row.absence_count}</td>
                        <td class="text-end">${row.presence_rate}&nbsp;%</td>
                        <td class="text-end">${row.punctuality_rate}&nbsp;%</td>
                        <td class="text-end">${money(row.gross_amount)}</td>
                        <td class="text-end text-danger">${money(row.late_penalty_amount + row.absence_penalty_amount)}</td>
                        <td class="text-end text-success">${money(row.overtime_bonus_amount)}</td>
                        <td class="text-end fw-bold">${money(row.net_amount)}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-info detail-btn" data-id="${row.employee_id}"
                                    data-name="${row.employee_name}" title="Détail des vacations">
                                <i class="bi bi-list-ul"></i>
                            </button>
                        </td>
                    </tr>`;
                }).join('');

                $('#preview-table tbody').html(html);
            })
            .fail(function (xhr) {
                $('#preview-table tbody').html(
                    '<tr><td colspan="13" class="text-center text-danger py-4">Échec du calcul.</td></tr>'
                );
                Swal.fire('Erreur', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'error');
            });
    });

    $('#preview-table').on('click', '.detail-btn', function () {
        const payload = period();
        payload.employee_id = $(this).data('id');

        $('#detailModalLabel').text('Détail des vacations — ' + $(this).data('name'));
        $('#detail-body').html('<tr><td colspan="10" class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></td></tr>');
        new bootstrap.Modal('#detailModal').show();

        $.post(urls.detail, payload).done(function (response) {
            const details = response.data.details || [];

            if (!details.length) {
                $('#detail-body').html('<tr><td colspan="10" class="text-center text-muted py-3">Aucune vacation planifiée sur ce mois.</td></tr>');
                return;
            }

            $('#detail-body').html(details.map(function (d) {
                return `<tr class="${d.is_absence ? 'table-danger' : ''}">
                    <td>${String(d.sequence).padStart(2, '0')}</td>
                    <td>${moment(d.planned_start)}</td>
                    <td>${moment(d.planned_end)}</td>
                    <td>${moment(d.actual_start)}</td>
                    <td>${moment(d.actual_end)}</td>
                    <td class="text-end">${duration(d.validated_minutes)}</td>
                    <td class="text-end">${d.late_minutes + d.early_leave_minutes}</td>
                    <td class="text-end">${money(d.hourly_rate)}</td>
                    <td class="text-end">${money(d.amount)}</td>
                    <td>${d.observation || ''}</td>
                </tr>`;
            }).join(''));
        });
    });

    $('#generate-btn').on('click', function () {
        Swal.fire({
            title: 'Générer la clôture ?',
            text: 'Le calcul du mois sera figé en brouillon. Un recalcul écrasera le brouillon existant.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Générer',
            cancelButtonText: 'Annuler'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.post(urls.generate, period())
                .done(function (response) {
                    toast('success', response.message);
                    setTimeout(() => window.location.reload(), 1200);
                })
                .fail(function (xhr) {
                    Swal.fire('Génération impossible', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'warning');
                });
        });
    });

    $('.status-btn').on('click', function () {
        const id = $(this).data('id');
        const status = $(this).data('status');

        $.ajax({
            url: urls.status.replace('__ID__', id),
            type: 'POST',
            data: { _method: 'PUT', status: status }
        })
            .done(function (response) {
                toast('success', response.message);
                setTimeout(() => window.location.reload(), 900);
            })
            .fail(function (xhr) {
                Swal.fire('Erreur', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'warning');
            });
    });
});
</script>
@endsection
