@extends('layouts.espace')

@php
    use App\Support\HonorariumFormat as F;
    $monthNames = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
                   'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
@endphp

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" class="row align-items-end g-2">
            <div class="col-md-3">
                <label for="month" class="form-label">Mois</label>
                <select class="form-select" id="month" name="month">
                    @foreach($monthNames as $value => $label)
                        <option value="{{ $value }}" @selected($value === $month)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="year" class="form-label">Année</label>
                <input type="number" class="form-control" id="year" name="year" value="{{ $year }}" min="2020" max="2100">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">Afficher</button>
            </div>
        </form>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="border rounded p-3">
                    <div class="text-muted small">Taux de présence</div>
                    <div class="fs-4 fw-bold text-success">{{ $sheet['presence_rate'] }} %</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p-3">
                    <div class="text-muted small">Taux de ponctualité</div>
                    <div class="fs-4 fw-bold">{{ $sheet['punctuality_rate'] }} %</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p-3">
                    <div class="text-muted small">Retard et départ anticipé</div>
                    <div class="fs-4 fw-bold text-warning">{{ $sheet['late_minutes'] + $sheet['early_leave_minutes'] }} min</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p-3">
                    <div class="text-muted small">Absences non justifiées</div>
                    <div class="fs-4 fw-bold text-danger">{{ $sheet['absence_count'] }}</div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Prévu — début</th>
                        <th>Prévu — fin</th>
                        <th>Effectué — début</th>
                        <th>Effectué — fin</th>
                        <th class="text-end">Heure validée</th>
                        <th class="text-end">Retard + anticipé</th>
                        <th>Observation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sheet['details'] as $detail)
                        <tr @if($detail['is_absence']) class="table-danger" @endif>
                            <td>{{ str_pad($detail['sequence'], 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ F::moment($detail['planned_start']) }}</td>
                            <td>{{ F::moment($detail['planned_end']) }}</td>
                            <td>{{ F::moment($detail['actual_start']) }}</td>
                            <td>{{ F::moment($detail['actual_end']) }}</td>
                            <td class="text-end">{{ F::duration($detail['validated_minutes']) }}</td>
                            <td class="text-end">{{ $detail['late_minutes'] + $detail['early_leave_minutes'] }}</td>
                            <td>{{ $detail['observation'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Aucune vacation planifiée sur ce mois.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
