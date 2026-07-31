@extends('layouts.app')

@section('content')
<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>Règles des pénalités et avantages</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Tableau de bord</a></li>
                                <li class="breadcrumb-item active">Règles des honoraires</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <section class="section">
                <form id="settingsForm">
                    @csrf

                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Pénalités de retard et d'absence</h5>
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="penalty_enabled" value="0">
                                <input class="form-check-input" type="checkbox" id="penalty_enabled" name="penalty_enabled"
                                       value="1" @checked($settings->penalty_enabled)>
                                <label class="form-check-label" for="penalty_enabled">Activé</label>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="rule-line mb-3">
                                Si
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="absence_count_threshold" name="absence_count_threshold"
                                       value="{{ $settings->absence_count_threshold }}" min="1" max="365" required>
                                absence(s) non justifiée(s), alors prélever
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="absence_penalty_percent" name="absence_penalty_percent"
                                       value="{{ (float) $settings->absence_penalty_percent }}" min="0" max="100" step="0.01" required>
                                % du montant à payer.
                                <div class="invalid-feedback" id="absence_count_threshold-error"></div>
                                <div class="invalid-feedback" id="absence_penalty_percent-error"></div>
                            </div>

                            <div class="rule-line">
                                Si
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="late_minutes_threshold" name="late_minutes_threshold"
                                       value="{{ $settings->late_minutes_threshold }}" min="1" max="10080" required>
                                minutes de retard cumulé par mois, alors prélever
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="late_penalty_percent" name="late_penalty_percent"
                                       value="{{ (float) $settings->late_penalty_percent }}" min="0" max="100" step="0.01" required>
                                % du montant à payer.
                                <div class="invalid-feedback" id="late_minutes_threshold-error"></div>
                                <div class="invalid-feedback" id="late_penalty_percent-error"></div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Avantage heures supplémentaires</h5>
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="overtime_enabled" value="0">
                                <input class="form-check-input" type="checkbox" id="overtime_enabled" name="overtime_enabled"
                                       value="1" @checked($settings->overtime_enabled)>
                                <label class="form-check-label" for="overtime_enabled">Activé</label>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="rule-line">
                                Si
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="overtime_minutes_threshold" name="overtime_minutes_threshold"
                                       value="{{ $settings->overtime_minutes_threshold }}" min="1" max="10080" required>
                                minutes d'heures supplémentaires par mois, alors ajouter
                                <input type="number" class="form-control d-inline-block inline-value"
                                       id="overtime_bonus_percent" name="overtime_bonus_percent"
                                       value="{{ (float) $settings->overtime_bonus_percent }}" min="0" max="100" step="0.01" required>
                                % du montant à payer.
                                <div class="invalid-feedback" id="overtime_minutes_threshold-error"></div>
                                <div class="invalid-feedback" id="overtime_bonus_percent-error"></div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Mode de calcul</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="penalty_mode" class="form-label">Application des seuils</label>
                                    <select class="form-select" id="penalty_mode" name="penalty_mode" required>
                                        <option value="per_tranche" @selected($settings->penalty_mode === 'per_tranche')>
                                            Par tranche entamée
                                        </option>
                                        <option value="once" @selected($settings->penalty_mode === 'once')>
                                            Une seule fois dès le seuil atteint
                                        </option>
                                    </select>
                                    <div class="form-text">
                                        Exemple avec un seuil de 30 min et 5&nbsp;%&nbsp;: pour 60 min de retard,
                                        « par tranche » prélève 10&nbsp;%, « une seule fois » prélève 5&nbsp;%.
                                    </div>
                                    <div class="invalid-feedback" id="penalty_mode-error"></div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="punch_tolerance_minutes" class="form-label">
                                        Tolérance d'appariement des pointages (minutes)
                                    </label>
                                    <input type="number" class="form-control" id="punch_tolerance_minutes"
                                           name="punch_tolerance_minutes" value="{{ $settings->punch_tolerance_minutes }}"
                                           min="0" max="1440" required>
                                    <div class="form-text">
                                        Fenêtre autour de la vacation planifiée dans laquelle un pointage lui est rattaché.
                                    </div>
                                    <div class="invalid-feedback" id="punch_tolerance_minutes-error"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body d-flex justify-content-end align-items-center">
                            @can('honoraire.settings.manage')
                                <button type="submit" class="btn btn-primary" id="submit-btn">
                                    <span id="submit-text">Enregistrer les règles</span>
                                    <span id="submit-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                                </button>
                            @else
                                <span class="text-muted">
                                    <i class="bi bi-lock me-1"></i>
                                    Consultation seule : vous n'avez pas le droit de modifier ces règles.
                                </span>
                            @endcan
                        </div>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>

<style>
    .rule-line {
        font-size: 1.05rem;
        line-height: 2.6;
    }

    .rule-line .inline-value {
        width: 6.5rem;
        display: inline-block;
        text-align: center;
        font-weight: 600;
    }
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    @cannot('honoraire.settings.manage')
        // Consultation seule : le serveur refuse déjà l'écriture, on grise l'interface.
        $('#settingsForm').find('input, select, textarea').prop('disabled', true);
    @endcannot

    $('#settingsForm').on('submit', function (e) {
        e.preventDefault();

        $('#settingsForm .is-invalid').removeClass('is-invalid');
        $('#settingsForm .invalid-feedback').text('');

        $('#submit-btn').prop('disabled', true);
        $('#submit-spinner').removeClass('d-none');

        $.ajax({
            url: "{{ route('honoraires.settings.update') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function (response) {
                Swal.fire({
                    toast: true, position: 'top-end', icon: 'success', title: response.message,
                    showConfirmButton: false, timer: 3000, timerProgressBar: true
                });
            },
            error: function (xhr) {
                const response = xhr.responseJSON || {};

                if (xhr.status === 422 && response.errors) {
                    Object.keys(response.errors).forEach(function (field) {
                        $('[name="' + field + '"]').addClass('is-invalid');
                        $('#' + field + '-error').text(response.errors[field][0]);
                    });
                    return;
                }

                Swal.fire('Erreur', response.message || 'Une erreur est survenue.', 'error');
            },
            complete: function () {
                $('#submit-btn').prop('disabled', false);
                $('#submit-spinner').addClass('d-none');
            }
        });
    });
});
</script>
@endsection
