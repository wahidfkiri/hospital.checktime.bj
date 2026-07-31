{{--
    Squelette commun aux referentiels du module Honoraires.

    Variables attendues:
      $title        Titre de la page
      $breadcrumb   Libelle du fil d'Ariane
      $routeBase    Prefixe des routes, ex: 'honoraires.banks'
      $columns      [['data' => .., 'name' => .., 'title' => .., 'width' => .., 'orderable' => ..], ..]
      $createLabel  Libelle du bouton de creation
      $formView     Vue Blade des champs du formulaire (modale creation/edition)
      $filtersView  (optionnel) Vue Blade des filtres additionnels
      $modalSize    (optionnel) classe de taille de la modale, ex: 'modal-lg'

    Ce partiel rend le contenu de la page: il doit etre inclus depuis une vue
    qui ouvre elle-meme @extends('layouts.app') / @section('content').
--}}
<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>{{ $title }}</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Tableau de bord</a></li>
                                <li class="breadcrumb-item active">{{ $breadcrumb }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <section class="section">
                <div class="card">
                    <div class="card-header">
                        <div class="row align-items-end">
                            @includeWhen(!empty($filtersView), $filtersView ?? '')
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="filter_is_active">État</label>
                                    <select class="form-control" id="filter_is_active">
                                        <option value="">Tous</option>
                                        <option value="1">Actifs</option>
                                        <option value="0">Inactifs</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label d-block" style="margin-bottom:0px;">&nbsp;</label>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-primary" id="apply_filters">
                                            <i class="bi bi-filter me-1"></i> Filtrer
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="reset_filters">
                                            <i class="bi bi-x-circle me-1"></i> Réinitialiser
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @can('honoraire.referentiels.manage')
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-success" id="create-btn">
                                    <i class="bi bi-plus-circle me-1"></i> {{ $createLabel }}
                                </button>
                            </div>
                        </div>
                        @endcan
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="referential-table" class="table table-striped table-hover dt-responsive nowrap" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        @foreach($columns as $column)
                                            <th>{{ $column['title'] }}</th>
                                        @endforeach
                                        <th>État</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

{{-- Modale unique: sert a la creation et a la modification --}}
<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog {{ $modalSize ?? '' }}">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="formModalLabel">{{ $createLabel }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="referentialForm">
                @csrf
                <input type="hidden" id="row_id" name="id">
                <div class="modal-body">
                    @include($formView)

                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="form-check form-switch">
                                {{-- Le champ cache garantit l'envoi de 0 quand la case est decochee --}}
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                                <label class="form-check-label" for="is_active">Actif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <span id="submit-text">Enregistrer</span>
                        <span id="submit-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modale de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmer la suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer cet enregistrement ?</p>
                <p><strong><span id="delete-label"></span></strong></p>
                <p class="text-danger"><small>Cette action est irréversible.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirm-delete">
                    <span id="delete-text">Supprimer</span>
                    <span id="delete-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    const urls = {
        index:   "{{ route($routeBase . '.index') }}",
        store:   "{{ route($routeBase . '.store') }}",
        update:  "{{ route($routeBase . '.update', ['id' => '__ID__']) }}",
        destroy: "{{ route($routeBase . '.destroy', ['id' => '__ID__']) }}",
        toggle:  "{{ route($routeBase . '.toggle-status', ['id' => '__ID__']) }}"
    };

    const createLabel = @json($createLabel);
    const extraFilters = @json($extraFilterIds ?? []);
    let rowToDelete = null;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    function toast(icon, title) {
        Swal.fire({
            toast: true, position: 'top-end', icon: icon, title: title,
            showConfirmButton: false, timer: 3000, timerProgressBar: true
        });
    }

    function collectFilters(d) {
        d.is_active = $('#filter_is_active').val();
        extraFilters.forEach(function (id) {
            d[id] = $('#filter_' + id).val();
        });
    }

    const table = $('#referential-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: urls.index, data: collectFilters },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
            @foreach($columns as $column)
            {
                data: @json($column['data']),
                name: @json($column['name'] ?? $column['data']),
                orderable: {{ ($column['orderable'] ?? true) ? 'true' : 'false' }},
                @if(!empty($column['width'])) width: @json($column['width']), @endif
                searchable: {{ ($column['searchable'] ?? true) ? 'true' : 'false' }}
            },
            @endforeach
            { data: 'status', name: 'is_active', width: '8%' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, width: '12%' }
        ],
        language: { url: "//cdn.datatables.net/plug-ins/1.10.25/i18n/French.json" },
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Tous"]],
        order: [],
        responsive: true
    });

    $('#apply_filters').on('click', () => table.ajax.reload());

    $('#reset_filters').on('click', function () {
        $('#filter_is_active').val('');
        extraFilters.forEach(id => $('#filter_' + id).val(''));
        table.ajax.reload();
    });

    // ---- Formulaire -------------------------------------------------------

    function clearErrors() {
        $('#referentialForm .is-invalid').removeClass('is-invalid');
        $('#referentialForm .invalid-feedback').text('');
    }

    function resetForm() {
        $('#referentialForm')[0].reset();
        $('#row_id').val('');
        $('#is_active').prop('checked', true);
        clearErrors();
    }

    $('#create-btn').on('click', function () {
        resetForm();
        $('#formModalLabel').text(createLabel);
        $('#referentialForm').trigger('referential:reset');
        new bootstrap.Modal('#formModal').show();
    });

    $('#referential-table').on('click', '.edit-btn', function () {
        resetForm();
        $('#formModalLabel').text('Modifier');

        const data = $(this).data();
        $('#row_id').val(data.id);

        // Convention: chaque data-* du bouton porte le nom exact du champ.
        Object.keys(data).forEach(function (key) {
            if (key === 'id') return;
            const field = $('#referentialForm').find('[name="' + key + '"]').not('[type="hidden"]');
            if (!field.length) return;

            if (field.attr('type') === 'checkbox') {
                field.prop('checked', String(data[key]) === '1');
            } else {
                field.val(data[key] === null ? '' : data[key]);
            }
        });

        $('#referentialForm').trigger('referential:loaded');
        new bootstrap.Modal('#formModal').show();
    });

    $('#referentialForm').on('submit', function (e) {
        e.preventDefault();
        clearErrors();

        const id = $('#row_id').val();
        const isEdit = !!id;
        const payload = $(this).serializeArray();

        if (isEdit) {
            payload.push({ name: '_method', value: 'PUT' });
        }

        $('#submit-btn').prop('disabled', true);
        $('#submit-spinner').removeClass('d-none');

        $.ajax({
            url: isEdit ? urls.update.replace('__ID__', id) : urls.store,
            type: 'POST',
            data: $.param(payload),
            success: function (response) {
                bootstrap.Modal.getInstance(document.getElementById('formModal')).hide();
                table.ajax.reload(null, false);
                toast('success', response.message);
            },
            error: function (xhr) {
                const response = xhr.responseJSON || {};

                if (xhr.status === 422 && response.errors) {
                    Object.keys(response.errors).forEach(function (field) {
                        $('#referentialForm').find('[name="' + field + '"]').addClass('is-invalid');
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

    // ---- Changement d'etat ------------------------------------------------

    $('#referential-table').on('click', '.toggle-btn', function () {
        const id = $(this).data('id');

        $.post(urls.toggle.replace('__ID__', id))
            .done(function (response) {
                table.ajax.reload(null, false);
                toast('success', response.message);
            })
            .fail(function (xhr) {
                Swal.fire('Erreur', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'error');
            });
    });

    // ---- Suppression ------------------------------------------------------

    $('#referential-table').on('click', '.delete-btn', function () {
        rowToDelete = $(this).data('id');
        $('#delete-label').text($(this).data('label') || '');
        new bootstrap.Modal('#deleteModal').show();
    });

    $('#confirm-delete').on('click', function () {
        if (!rowToDelete) return;

        $('#confirm-delete').prop('disabled', true);
        $('#delete-spinner').removeClass('d-none');

        $.ajax({
            url: urls.destroy.replace('__ID__', rowToDelete),
            type: 'POST',
            data: { _method: 'DELETE' },
            success: function (response) {
                bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
                table.ajax.reload(null, false);
                toast('success', response.message);
            },
            error: function (xhr) {
                bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
                Swal.fire('Suppression impossible', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'warning');
            },
            complete: function () {
                $('#confirm-delete').prop('disabled', false);
                $('#delete-spinner').addClass('d-none');
                rowToDelete = null;
            }
        });
    });
});
</script>
