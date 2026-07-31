@extends('layouts.espace')

@php
    use App\Support\HonorariumFormat as F;
    $dayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    $total = collect($shifts)->sum(fn ($s) => $s['start']->diffInMinutes($s['end']));
@endphp

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" class="row align-items-end g-2">
            <div class="col-md-4">
                <label for="week" class="form-label">Semaine du</label>
                <input type="date" class="form-control" id="week" name="week" value="{{ $weekStart->format('Y-m-d') }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Afficher</button>
            </div>
            <div class="col-md-5 text-md-end">
                <span class="text-muted">
                    Du {{ $weekStart->format('d/m/Y') }} au {{ $weekEnd->format('d/m/Y') }}
                </span>
            </div>
        </form>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Jour</th>
                        <th>Date et heure de début</th>
                        <th>Date et heure de fin</th>
                        <th class="text-end">Durée</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $index => $shift)
                        <tr @if($shift['start']->isToday()) class="table-primary" @endif>
                            <td>{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $dayNames[$shift['start']->dayOfWeekIso - 1] }}</td>
                            <td>{{ F::moment($shift['start']) }}</td>
                            <td>{{ F::moment($shift['end']) }}</td>
                            <td class="text-end">{{ F::duration($shift['start']->diffInMinutes($shift['end'])) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Aucune vacation planifiée sur cette semaine.
                            </td>
                        </tr>
                    @endforelse

                    @if(count($shifts))
                        <tr class="table-light fw-bold">
                            <td colspan="4" class="text-end">TOTAL</td>
                            <td class="text-end">{{ F::duration($total) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
