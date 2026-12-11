<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Votre code de vérification Réparali</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFFFF;color:#141414;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
    <div style="display:none;font-size:1px;line-height:1px;color:#141414;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
        Votre code Réparali pour valider votre e-mail. Il expire dans 10 minutes.
    </div>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;border-collapse:collapse;background-color:#FFFFFF;">
        <tr>
            <td align="center" style="padding:38px 16px 28px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="560" style="width:100%;max-width:560px;border-collapse:separate;border-spacing:0;">
                    <tr>
                        <td style="padding:0 3px 20px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" valign="middle" width="39" height="39" style="width:39px;height:39px;background-color:#FFF1D8;border-radius:11px;font-weight:900;font-size:24px;line-height:39px;color:#9E4100;">R</td>
                                    <td style="padding-left:11px;color:#141414;font-size:23px;line-height:30px;font-weight:800;letter-spacing:-.8px;">Réparali<span style="color:#9E4100;">.</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#FFFFFF;border:1px solid #D8B58D;border-radius:20px;overflow:hidden;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="height:7px;background-color:#FF761E;font-size:0;line-height:0;">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="padding:38px 35px 12px;">
                                        <span style="display:inline-block;background-color:#FFFFFF;border:1px solid #D8B58D;color:#4A423A;font-size:11px;font-weight:800;letter-spacing:1px;line-height:16px;padding:8px 11px;border-radius:50px;text-transform:uppercase;">Code de connexion</span>
                                        <h1 style="font-size:30px;line-height:37px;letter-spacing:-1px;color:#141414;margin:20px 0 13px;font-weight:800;">Encore une étape et c'est parti !</h1>
                                        <p style="font-size:15px;line-height:25px;color:#4A423A;margin:0;">Bienvenue chez <strong style="color:#141414;">Réparali</strong> 👋<br>Pour protéger votre compte et confirmer votre connexion, saisissez le code suivant sur la page de vérification.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:20px 35px 22px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#FFFFFF;border:1px solid #D8B58D;border-radius:16px;">
                                            <tr>
                                                <td align="center" style="padding:21px 8px 8px;color:#4A423A;font-size:11px;font-weight:800;letter-spacing:1.3px;">VOTRE CODE DE VÉRIFICATION</td>
                                            </tr>
                                            <tr>
                                                <td align="center" style="padding:4px 8px 14px;">
                                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto;">
                                                        <tr>
                                                            @foreach($digits as $digit)
                                                            <td align="center" valign="middle" width="52" height="64" style="width:52px;height:64px;background-color:#FFFFFF;border:1px solid #D8B58D;border-radius:10px;font-family:Arial,Helvetica,sans-serif;font-size:34px;font-weight:800;line-height:64px;color:#141414;">{{ $digit }}</td>
                                                            @if(!$loop->last)
                                                            <td width="9" style="width:9px;">&nbsp;</td>
                                                            @endif
                                                            @endforeach
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td align="center" style="padding:0 10px 21px;color:#4A423A;font-size:13px;line-height:20px;">Valable <strong style="color:#4A423A;">10 minutes</strong> · Utilisable une seule fois</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 35px 20px;">
                                        <p style="font-size:14px;line-height:23px;margin:0;color:#4A423A;">Retournez sur Réparali et renseignez les quatre chiffres pour confirmer votre connexion.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 35px 35px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#FFFFFF;border:1px solid #D8B58D;border-radius:11px;">
                                            <tr>
                                                <td style="padding:17px 18px;font-size:13px;line-height:21px;color:#4A423A;">
                                                    <strong style="color:#141414;">🔒 Votre sécurité compte.</strong><br>
                                                    Ne communiquez jamais ce code, même à une personne prétendant représenter Réparali. Si vous n'avez pas demandé cette connexion, ignorez cet e-mail.
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:25px 15px 6px;font-size:12px;line-height:20px;color:#4A423A;">
                            <strong style="color:#4A423A;">Réparali</strong> · Votre carnet auto, simplifié.<br>
                            E-mail automatique de sécurité — merci de ne pas y répondre.<br>
                            &copy; {{ $year }} Réparali
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
