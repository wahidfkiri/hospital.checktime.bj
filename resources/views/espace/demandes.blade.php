@extends('layouts.espace')

@php
    $badge = [
        'pending' => ['En attente', 'bg-warning text-dark'],
        'approved' => ['Approuvée', 'bg-success'],
        'rejected' => ['Refusée', 'bg-danger'],
        'canceled' => ['Annulée', 'bg-secondary'],
    ];
@endphp

@section('content')
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Demander une permission</h5></div>
            <div class="card-body">
                <form id="permissionForm">
                    @csrf
                    <div class="mb-3">
                        <label for="p_date" class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="p_date" name="date" required>
                        <div class="invalid-feedback" id="date-error"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="p_start" class="form-label">De</label>
                            <input type="time" class="form-control" id="p_start" name="start_time">
                            <div class="invalid-feedback" id="start_time-error"></div>
                        </div>
                        <div class="col-6">
                            <label for="p_end" class="form-label">À</label>
                            <input type="time" class="form-control" id="p_end" name="end_time">
                            <div class="invalid-feedback" id="end_time-error"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="p_raison" class="form-label">Motif <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="p_raison" name="raison" rows="2" required maxlength="1000"></textarea>
                        <div class="invalid-feedback" id="raison-error"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer la demande</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Demander un congé</h5></div>
            <div class="card-body">
                <form id="leaveForm">
                    @csrf
                    <div class="mb-3">
                        <label for="l_type" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="l_type" name="type_id" required>
                            <option value="">Sélectionner</option>
                            @foreach($leaveTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" id="type_id-error"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="l_start" class="form-label">Du <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="l_start" name="start_date" required>
                            <div class="invalid-feedback" id="start_date-error"></div>
                        </div>
                        <div class="col-6">
                            <label for="l_end" class="form-label">Au <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="l_end" name="end_date" required>
                            <div class="invalid-feedback" id="end_date-error"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="l_reason" class="form-label">Motif</label>
                        <textarea class="form-control" id="l_reason" name="reason" rows="2" maxlength="1000"></textarea>
                        <div class="invalid-feedback" id="reason-error"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer la demande</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Mes permissions</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>Date</th><th>Horaire</th><th>Motif</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse($permissions as $item)
                        @php([$label, $class] = $badge[$item->status] ?? ['—', 'bg-secondary'])
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                            <td>{{ $item->start_time ? substr($item->start_time, 0, 5) . ' – ' . substr($item->end_time, 0, 5) : 'Journée' }}</td>
                            <td>{{ $item->raison }}</td>
                            <td><span class="badge {{ $class }}">{{ $label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Aucune demande.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Mes congés</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>Type</th><th>Du</th><th>Au</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse($leaves as $item)
                        @php([$label, $class] = $badge[$item->status] ?? ['—', 'bg-secondary'])
                        <tr>
                            <td>{{ $item->type?->name ?? '—' }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $class }}">{{ $label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Aucun congé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Mes missions</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>Référence</th><th>Titre</th><th>Destination</th><th>Période</th></tr></thead>
                <tbody>
                    @forelse($missions as $item)
                        <tr>
                            <td>{{ $item->reference }}</td>
                            <td>{{ $item->title }}</td>
                            <td>{{ $item->destination ?? '—' }}</td>
                            <td>
                                {{ \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') }}
                                — {{ \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Aucune mission.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function submitRequest(formId, url) {
        $(formId).on('submit', function (e) {
            e.preventDefault();

            $(formId).find('.is-invalid').removeClass('is-invalid');
            $(formId).find('.invalid-feedback').text('');

            $.post(url, $(this).serialize())
                .done(function (response) {
                    Swal.fire('Envoyée', response.message, 'success')
                        .then(() => window.location.reload());
                })
                .fail(function (xhr) {
                    const response = xhr.responseJSON || {};

                    if (xhr.status === 422 && response.errors) {
                        Object.keys(response.errors).forEach(function (field) {
                            $(formId).find('[name="' + field + '"]').addClass('is-invalid');
                            $('#' + field + '-error').text(response.errors[field][0]);
                        });
                        return;
                    }

                    Swal.fire('Erreur', response.message || 'Une erreur est survenue.', 'error');
                });
        });
    }

    submitRequest('#permissionForm', "{{ route('espace.demandes.permission') }}");
    submitRequest('#leaveForm', "{{ route('espace.demandes.leave') }}");
});
</script>
@endsection
