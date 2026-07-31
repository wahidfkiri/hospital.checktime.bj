@extends('emails.honoraire.layout')

@section('title', 'Votre planning de la semaine')

@section('greeting', 'Bonjour ' . $employeeName . ',')

@section('body')
    <p style="margin:0 0 14px;">
        Voici votre planning pour la semaine du <strong>{{ $weekStart }}</strong>
        au <strong>{{ $weekEnd }}</strong>.
    </p>

    @if($shiftCount > 0)
        <table role="presentation" width="100%" cellpadding="8" cellspacing="0"
               style="border-collapse:collapse; font-size:13px; margin:16px 0;">
            <tr>
                <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Vacations planifiées</td>
                <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $shiftCount }}</td>
            </tr>
            <tr>
                <td style="border:1px solid #dfe4e8; background-color:#f8f9fa;">Durée totale</td>
                <td style="border:1px solid #dfe4e8; text-align:right; font-weight:bold;">{{ $totalDuration }}</td>
            </tr>
        </table>

        <p style="margin:0 0 14px;">Le détail complet figure dans le PDF joint.</p>
    @else
        <p style="margin:0 0 14px; padding:12px; background-color:#fdf6e3; border-left:3px solid #f0ad4e;">
            Aucune vacation ne vous est planifiée sur cette semaine.
        </p>
    @endif
@endsection
