{{--
    Gabarit commun aux courriels du module Honoraires.
    Sections attendues : @section('title'), @section('greeting'), @section('body')
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif; color:#2c3e50;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                       style="max-width:600px; background-color:#ffffff; border-radius:6px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#34495e; padding:18px 24px; color:#ffffff;">
                            <div style="font-size:13px; text-transform:uppercase; letter-spacing:1px; opacity:.85;">
                                {{ $clientName }}
                            </div>
                            <div style="font-size:19px; font-weight:bold; margin-top:4px;">@yield('title')</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; font-size:14px; line-height:1.6;">
                            <p style="margin:0 0 14px;">@yield('greeting')</p>

                            @yield('body')

                            <p style="margin:20px 0 0; color:#7f8c8d; font-size:13px;">
                                Ce message est envoyé automatiquement. Pour toute question, rapprochez-vous
                                du service des ressources humaines.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#ecf0f1; padding:14px 24px; font-size:11px; color:#7f8c8d;">
                            {{ $clientName }} — message généré le {{ now()->format('d/m/Y à H:i') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
