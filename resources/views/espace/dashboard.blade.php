@extends('layouts.espace')

@php
    use App\Support\HonorariumFormat as F;
@endphp

@section('content')
<div class="row stat-grid">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Taux de présence</h6>
                <h3 class="mb-0 text-success">{{ $sheet['presence_rate'] }} %</h3>
                <small class="text-muted">{{ F::period($year, $month) }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Ponctualité</h6>
                <h3 class="mb-0">{{ $sheet['punctuality_rate'] }} %</h3>
                <small class="text-muted">{{ $sheet['late_minutes'] }} min de retard cumulé</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Heures validées</h6>
                <h3 class="mb-0">{{ F::duration($sheet['validated_minutes']) }}</h3>
                <small class="text-muted">{{ $sheet['attended_shifts'] }} / {{ $sheet['planned_shifts'] }} vacations</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Net à payer</h6>
                <h3 class="mb-0 text-primary">{{ F::money($sheet['net_amount']) }}</h3>
                <small class="text-muted">F CFA</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Ma semaine</h5>
                <a href="{{ route('espace.planning') }}" class="btn btn-sm btn-outline-primary">Voir le planning</a>
            </div>
            <div class="card-body">
                @if($nextShift)
                    <div class="alert alert-info">
                        <i class="bi bi-alarm me-1"></i>
                        Prochaine vacation : <strong>{{ F::moment($nextShift['start']) }}</strong>
                        → {{ F::moment($nextShift['end']) }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Début</th><th>Fin</th><th class="text-end">Durée</th></tr>
                        </thead>
                        <tbody>
                            @forelse($weekShifts as $shift)
                                <tr>
                                    <td>{{ F::moment($shift['start']) }}</td>
                                    <td>{{ F::moment($shift['end']) }}</td>
                                    <td class="text-end">{{ F::duration($shift['start']->diffInMinutes($shift['end'])) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">
                                        Aucune vacation planifiée cette semaine.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Derniers pointages</h5>
                <a href="{{ route('espace.presence') }}" class="btn btn-sm btn-outline-primary">Tout voir</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Date</th><th>Entrée</th><th>Sortie</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentAttendances as $attendance)
                                <tr>
                                    <td>{{ $attendance->attendance_date?->format('d/m/Y') }}</td>
                                    <td>{{ $attendance->check_in?->format('H:i') ?? '—' }}</td>
                                    <td>{{ $attendance->check_out?->format('H:i') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">Aucun pointage enregistré.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($pendingRequests['permissions'] + $pendingRequests['leaves'] > 0)
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-hourglass-split me-1"></i>
                        {{ $pendingRequests['permissions'] }} permission(s) et
                        {{ $pendingRequests['leaves'] }} congé(s) en attente de réponse.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
