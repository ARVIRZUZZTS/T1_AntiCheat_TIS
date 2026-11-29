<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código para recuperar tu contraseña</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                       style="max-width:560px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,0.1);">
                    <tr>
                        <td style="background-color:#1d4ed8; padding:24px 32px;">
                            <p style="margin:0; font-size:18px; font-weight:bold; color:#ffffff;">
                                Control de Ingreso — TechOne
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px; font-size:16px;">Hola {{ $nombreCompleto }},</p>
                            <p style="margin:0 0 24px; font-size:15px; line-height:1.6; color:#334155;">
                                Recibimos una solicitud para recuperar tu contraseña. Usa este código de 8 dígitos para continuar:
                            </p>
                            <p style="margin:0 0 24px; text-align:center; font-size:32px; font-weight:bold; letter-spacing:8px; color:#1d4ed8;">
                                {{ $codigo }}
                            </p>
                            <p style="margin:0 0 8px; font-size:13px; line-height:1.6; color:#64748b;">
                                El código vence en {{ $minutos }} minutos y sirve una sola vez.
                            </p>
                            <p style="margin:24px 0 0; font-size:13px; line-height:1.6; color:#64748b;">
                                Si no solicitaste este cambio, puedes ignorar este mensaje. Tu contraseña sigue siendo la misma.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc; padding:16px 32px; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:12px; color:#94a3b8;">
                                © {{ date('Y') }} Tech One SRL — Control de Ingreso a Exámenes
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
