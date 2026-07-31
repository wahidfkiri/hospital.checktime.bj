@extends('emails.honoraire.layout')

@section('title', 'Point d\'assiduité et honoraires du mois')

@section('greeting', 'Bonjour' . ($directorName ? ' ' . $directorName : '') . ',')

@section('body')
    <p style="margin:0 0 14px;">
        Voici le point d'assiduité et le montant total des honoraires pour
        <strong>{{ $period }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="8" cellspacing="0"
           style="border-collapse:collapse; font-size:13px; margin:16px 0;">
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Personnel concerné</td>
            <td style="border:1px solid #dfe4e8; text-align:right;">{{ $employeeCount }}</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Absences non justifiées</td>
            <td style="border:1px solid #dfe4e8; text-align:right;">{{ $absenceCount }}</td>
        </tr>
        <tr>
            <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Montant brut</td>
            <td style="border:1px solid #dfe4e8; text-align:right;">{{ $gross }} F CFA</td>
        </tr>
        <tr>
            <td style="border:1px solid #34495e; background-color:#ecf0f1; font-weight:bold;">
                MONTANT TOTAL À PAYER
            </td>
            <td style="border:1px solid #34495e; background-color:#ecf0f1; text-align:right; font-weight:bold; font-size:15px;">
                {{ $net }} F CFA
            </td>
        </tr>
    </table>

    @if($runStatus === 'none')
        <p style="margin:0 0 14px; padding:12px; background-color:#fdf6e3; border-left:3px solid #f0ad4e;">
            Ces montants sont <strong>provisoires</strong> : la clôture du mois n'a pas encore été générée.
            Rendez-vous dans « Gestion des honoraires → Calcul du mois » pour la figer.
        </p>
    @elseif($runStatus === 'draft')
        <p style="margin:0 0 14px; padding:12px; background-color:#fdf6e3; border-left:3px solid #f0ad4e;">
            La clôture du mois est encore en <strong>brouillon</strong>. Validez-la avant mise en paiement.
        </p>
    @endif

    <p style="margin:0 0 14px;">Le détail par personnel figure dans le PDF joint.</p>
@endsection
