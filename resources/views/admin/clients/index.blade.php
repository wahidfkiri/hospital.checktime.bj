@extends('layouts.app')

@section('content')
<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>Administration générale</h3>
                        <p class="text-subtitle text-muted">Sélectionnez un client pour travailler dans son contexte.</p>
                    </div>
                </div>
            </div>

            <section class="section">
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted mb-1">Clients</h6>
                                <h3 class="mb-0">{{ $stats['clients'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted mb-1">Clients actifs</h6>
                                <h3 class="mb-0 text-success">{{ $stats['active'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="text-muted mb-1">Personnel, tous clients</h6>
                                <h3 class="mb-0">{{ $stats['employees'] }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Clients</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Compte</th>
                                        <th class="text-end">Personnel</th>
                                        <th class="text-end">Pointages</th>
                                        <th>Dernière clôture</th>
                                        <th>État</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($clients as $row)
                                        @php($client = $row['model'])
                                        <tr @if($selectedId == $client->id) class="table-primary" @endif>
                                            <td>
                                                <strong>{{ $client->raison_sociale }}</strong>
                                                @if($client->sigle)
                                                    <span class="text-muted">({{ $client->sigle }})</span>
                                                @endif
                                                @if($selectedId == $client->id)
                                                    <span class="badge bg-primary ms-1">contexte actuel</span>
                                                @endif
                                            </td>
                                            <td>{{ $client->user?->email ?? '—' }}</td>
                                            <td class="text-end">{{ $row['employees'] }}</td>
                                            <td class="text-end">{{ $row['attendances'] }}</td>
                                            <td>
                                                @if($row['last_run'])
                                                    {{ $row['last_run']->period_label }}
                                                    <span class="text-muted">({{ $row['last_run']->status }})</span>
                                                @else
                                                    <span class="text-muted">aucune</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $client->is_active ? 'bg-success' : 'bg-danger' }}">
                                                    {{ $client->is_active ? 'Actif' : 'Inactif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    @if($client->is_active)
                                                        <a href="{{ route('admin.clients.select', $client->id) }}"
                                                           class="btn btn-sm btn-primary">
                                                            <i class="bi bi-box-arrow-in-right me-1"></i> Entrer
                                                        </a>
                                                    @endif
                                                    @if($client->user)
                                                        <button type="button" class="btn btn-sm btn-warning password-client"
                                                                data-id="{{ $client->id }}"
                                                                data-name="{{ $client->raison_sociale }}"
                                                                data-email="{{ $client->user->email }}"
                                                                title="Modifier le mot de passe">
                                                            <i class="bi bi-key"></i>
                                                        </button>
                                                    @endif
                                                    <button type="button"
                                                            class="btn btn-sm {{ $client->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} toggle-client"
                                                            data-id="{{ $client->id }}">
                                                        {{ $client->is_active ? 'Désactiver' : 'Activer' }}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                Aucun client enregistré.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($selectedId)
                            <a href="{{ route('admin.clients.release') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-box-arrow-left me-1"></i> Quitter le contexte client
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modification du mot de passe d'un client -->
<div class="modal fade" id="passwordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mot de passe du client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="passwordForm">
                @csrf
                <input type="hidden" id="password_client_id">
                <div class="modal-body">
                    <p class="mb-3">
                        Compte : <strong id="password_client_name"></strong><br>
                        <span class="text-muted" id="password_client_email"></span>
                    </p>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">Nouveau mot de passe</label>
                        <input type="text" class="form-control" id="new_password" name="password"
                               minlength="8" maxlength="64" autocomplete="off"
                               placeholder="Laisser vide pour en générer un">
                        <div class="form-text">8 caractères minimum. Vide : un mot de passe sûr est généré.</div>
                        <div class="invalid-feedback" id="password-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password_confirmation" class="form-label">Confirmation</label>
                        <input type="text" class="form-control" id="new_password_confirmation"
                               name="password_confirmation" maxlength="64" autocomplete="off">
                        <div class="invalid-feedback" id="password_confirmation-error"></div>
                    </div>

                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Le mot de passe ne s'affichera qu'une seule fois : notez-le avant de fermer.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning" id="password-submit">
                        <span id="password-text">Modifier</span>
                        <span id="password-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Restitution du mot de passe, une seule fois -->
<div class="modal fade" id="passwordResultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Mot de passe modifié</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Communiquez ces identifiants au client. Ils ne seront plus affichés.</p>
                <table class="table table-bordered mb-0">
                    <tr>
                        <th style="width: 40%;">Identifiant</th>
                        <td><code id="result_email"></code></td>
                    </tr>
                    <tr>
                        <th>Mot de passe</th>
                        <td>
                            <code id="result_password" style="font-size: 1.1rem;"></code>
                            <button type="button" class="btn btn-sm btn-outline-secondary ms-2" id="copy-password">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">J'ai noté</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    $('.toggle-client').on('click', function () {
        const id = $(this).data('id');

        $.post("{{ route('admin.clients.toggle', ['id' => '__ID__']) }}".replace('__ID__', id))
            .done(function (response) {
                Swal.fire({
                    toast: true, position: 'top-end', icon: 'success', title: response.message,
                    showConfirmButton: false, timer: 2000
                });
                setTimeout(() => window.location.reload(), 900);
            })
            .fail(function (xhr) {
                Swal.fire('Erreur', (xhr.responseJSON || {}).message || 'Une erreur est survenue.', 'error');
            });
    });

    // ---- Modification du mot de passe d'un client -------------------------

    const passwordUrl = "{{ route('admin.clients.password', ['id' => '__ID__']) }}";

    function clearPasswordErrors() {
        $('#passwordForm .is-invalid').removeClass('is-invalid');
        $('#passwordForm .invalid-feedback').text('');
    }

    $('.password-client').on('click', function () {
        clearPasswordErrors();
        $('#passwordForm')[0].reset();

        $('#password_client_id').val($(this).data('id'));
        $('#password_client_name').text($(this).data('name'));
        $('#password_client_email').text($(this).data('email'));

        new bootstrap.Modal('#passwordModal').show();
    });

    $('#passwordForm').on('submit', function (e) {
        e.preventDefault();
        clearPasswordErrors();

        const id = $('#password_client_id').val();

        $('#password-submit').prop('disabled', true);
        $('#password-spinner').removeClass('d-none');

        $.ajax({
            url: passwordUrl.replace('__ID__', id),
            type: 'POST',
            data: {
                password: $('#new_password').val(),
                password_confirmation: $('#new_password_confirmation').val()
            },
            success: function (response) {
                bootstrap.Modal.getInstance(document.getElementById('passwordModal')).hide();

                $('#result_email').text(response.data.email);
                $('#result_password').text(response.data.password);
                new bootstrap.Modal('#passwordResultModal').show();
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
                $('#password-submit').prop('disabled', false);
                $('#password-spinner').addClass('d-none');
            }
        });
    });

    $('#copy-password').on('click', function () {
        const value = $('#result_password').text();
        const done = () => Swal.fire({
            toast: true, position: 'top-end', icon: 'success', title: 'Mot de passe copié',
            showConfirmButton: false, timer: 1500
        });

        if (navigator.clipboard) {
            navigator.clipboard.writeText(value).then(done);
        } else {
            // Repli pour les navigateurs sans API presse-papiers (ou hors HTTPS).
            const tmp = $('<textarea>').val(value).appendTo('body').select();
            document.execCommand('copy');
            tmp.remove();
            done();
        }
    });
});
</script>
@endsection
