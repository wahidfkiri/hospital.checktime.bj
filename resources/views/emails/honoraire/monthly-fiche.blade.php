@extends('emails.honoraire.layout')

@section('title', 'Votre fiche de pointage des honoraires')

@section('greeting', 'Bonjour ' . $employeeName . ',')

@section('body')
    <p style="margin:0 0 14px;">
        Voici votre fiche de pointage des honoraires pour <strong>{{ $period }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="8" cellspacing="0"
           style="border-collapse:collapse; font-size:13px; margin:16px 0;">
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Heures validées</td>
            <td style="border:1px solid #dfe4e8; text-align:right;">{{ $validatedDuration }}</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Montant total</td>
            <td style="border:1px solid #dfe4e8; text-align:right;">{{ $gross }} F CFA</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Pénalité de retard</td>
            <td style="border:1px solid #dfe4e8; text-align:right; color:#c0392b;">− {{ $latePenalty }} F CFA</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Pénalité d'absence</td>
            <td style="border:1px solid #dfe4e8; text-align:right; color:#c0392b;">− {{ $absencePenalty }} F CFA</td>
        </tr>
        @if($overtimeBonus !== '0')
            <tr>
                <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Heures supplémentaires</td>
                <td style="border:1px solid #dfe4e8; text-align:right; color:#27ae60;">+ {{ $overtimeBonus }} F CFA</td>
            </tr>
        @endif
        <tr>
            <td style="border:1px solid #34495e; background-color:#ecf0f1; font-weight:bold;">
                MONTANT TOTAL À PAYER
            </td>
            <td style="border:1px solid #34495e; background-color:#ecf0f1; text-align:right; font-weight:bold; font-size:15px;">
                {{ $net }} F CFA
            </td>
        </tr>
    </table>

    <p style="margin:0 0 14px;">Le détail vacation par vacation figure dans le PDF joint.</p>
@endsection
