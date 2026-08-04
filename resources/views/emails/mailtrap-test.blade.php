<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test d'envoi</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#1B3A6B;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                       style="max-width:600px;background:#ffffff;border-radius:6px;overflow:hidden;">
                    <tr>
                        <td style="background:#1B3A6B;padding:20px 24px;color:#ffffff;">
                            <div style="font-size:13px;text-transform:uppercase;letter-spacing:1px;opacity:.85;">
                                {{ $clientName }}
                            </div>
                            <div style="font-size:19px;font-weight:bold;margin-top:4px;">
                                Test de configuration Mailtrap
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:14px;line-height:1.6;">
                            <p style="margin:0 0 16px;">
                                Si vous lisez ce message, l'envoi de courriels par l'API Mailtrap
                                fonctionne&nbsp;: le jeton est valide et le message a bien été transmis.
                            </p>

                            <table role="presentation" width="100%" cellpadding="8" cellspacing="0"
                                   style="border-collapse:collapse;font-size:13px;margin:0 0 16px;">
                                <tr>
                                    <td style="border:1px solid #dfe4e8;background:#f8f9fa;width:45%;">Mode d'envoi</td>
                                    <td style="border:1px solid #dfe4e8;">
                                        <strong>{{ $transport }}</strong>
                                        @if($transport === 'sandbox')
                                            <br><span style="color:#8794a3;font-size:12px;">
                                                message capturé dans la boîte de test, non délivré
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border:1px solid #dfe4e8;background:#f8f9fa;">Émis le</td>
                                    <td style="border:1px solid #dfe4e8;">{{ $sentAt->format('d/m/Y à H:i:s') }}</td>
                                </tr>
                            </table>

                            <p style="margin:0;padding:12px;background:#eef6f0;border-left:3px solid #00A651;
                                      font-size:13px;line-height:1.6;">
                                Si une pièce jointe accompagne ce message, le transport des documents
                                (fiches d'honoraires, plannings, états de virement) est lui aussi opérationnel.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ecf0f1;padding:14px 24px;font-size:11px;color:#7f8c8d;">
                            {{ $clientName }} — message de test, aucune action requise.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
