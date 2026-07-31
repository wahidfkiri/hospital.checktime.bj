@extends('emails.honoraire.layout')

@section('title', 'Votre fiche de présence et ponctualité')

@section('greeting', 'Bonjour ' . $employeeName . ',')

@section('body')
    <p style="margin:0 0 14px;">
        Voici votre situation de présence et de ponctualité pour
        <strong>{{ $period }}</strong>, arrêtée au {{ $asOf }}.
    </p>

    <table role="presentation" width="100%" cellpadding="8" cellspacing="0"
           style="border-collapse:collapse; font-size:13px; margin:16px 0;">
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Taux de présence</td>
            <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $presenceRate }} %</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Taux de ponctualité</td>
            <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $punctualityRate }} %</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Cumul de retard et départ anticipé</td>
            <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $lateMinutes }} min</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Absences non justifiées</td>
            <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $absenceCount }}</td>
        </tr>
    </table>

    <p style="margin:0 0 14px;">Le détail vacation par vacation figure dans le PDF joint.</p>
@endsection
