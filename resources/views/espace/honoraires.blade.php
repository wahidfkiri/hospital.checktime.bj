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
            <div class="col-md-5 text-md-end">
                <a href="{{ route('espace.honoraires.pdf', ['year' => $year, 'month' => $month]) }}"
                   class="btn btn-outline-primary">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Télécharger ma fiche
                </a>
            </div>
        </form>
    </div>

    <div class="card-body">
        @if(!$sheet)
            <p class="text-muted mb-0">Aucune donnée pour {{ F::period($year, $month) }}.</p>
        @else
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
                            <th class="text-end">Taux horaire</th>
                            <th class="text-end">Montant</th>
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
                                <td class="text-end">{{ F::money($detail['hourly_rate']) }}</td>
                                <td class="text-end">{{ F::money($detail['amount']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Aucune vacation sur ce mois.
                                </td>
                            </tr>
                        @endforelse

                        <tr class="table-light fw-bold">
                            <td colspan="5" class="text-end">TOTAL</td>
                            <td class="text-end">{{ F::duration($sheet['validated_minutes']) }}</td>
                            <td></td>
                            <td class="text-end">{{ F::money($sheet['gross_amount']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="border rounded p-3 mt-3">
                <div class="d-flex justify-content-between">
                    <span>Montant total</span>
                    <strong>{{ F::money($sheet['gross_amount']) }} F CFA</strong>
                </div>
                <div class="d-flex justify-content-between text-danger">
                    <span>Pénalité de retard</span>
                    <strong>− {{ F::money($sheet['late_penalty_amount']) }} F CFA</strong>
                </div>
                <div class="d-flex justify-content-between text-danger">
                    <span>Pénalité d'absence</span>
                    <strong>− {{ F::money($sheet['absence_penalty_amount']) }} F CFA</strong>
                </div>
                @if($sheet['overtime_bonus_amount'] > 0)
                    <div class="d-flex justify-content-between text-success">
                        <span>Heures supplémentaires</span>
                        <strong>+ {{ F::money($sheet['overtime_bonus_amount']) }} F CFA</strong>
                    </div>
                @endif
                <hr>
                <div class="d-flex justify-content-between fs-5">
                    <strong>MONTANT TOTAL À PAYER</strong>
                    <strong class="text-primary">{{ F::money($sheet['net_amount']) }} F CFA</strong>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
