<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light" />
    <title>{{ $tituloCabecera ?? 'SIGC-MDSJ' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#eef4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;-webkit-text-size-adjust:100%;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#eef4f8;margin:0;padding:24px 12px;width:100%;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px;width:100%;margin:0 auto;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #d5e6ef;box-shadow:0 8px 24px rgba(21,53,66,0.08);">
                    {{-- CABECERA INSTITUCIONAL MDSJ --}}
                    <tr>
                        <td style="background-color:#1b4d63;background-image:linear-gradient(135deg,#153542 0%,#296d88 58%,#3484a5 100%);padding:24px 28px;border-bottom:4px solid #38bdf8;">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    @php
                                        $rutaLogo = public_path('images/mdsj/escudo_sm.png');
                                        $logoCid = (isset($message) && file_exists($rutaLogo))
                                            ? $message->embed($rutaLogo)
                                            : null;
                                    @endphp
                                    @if ($logoCid)
                                        <td width="64" style="vertical-align:middle;padding-right:14px;">
                                            <div style="width:56px;height:56px;border-radius:14px;background-color:#ffffff;padding:5px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.18);">
                                                <img src="{{ $logoCid }}" alt="Escudo MDSJ" width="46" height="46" style="display:block;margin:0 auto;width:46px;height:auto;max-height:46px;border:0;" />
                                            </div>
                                        </td>
                                    @endif
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:20px;font-weight:900;letter-spacing:-0.01em;color:#ffffff;line-height:1.15;">
                                            SIGC-MDSJ
                                        </div>
                                        <div style="font-size:12px;font-weight:600;color:#bae6fd;margin-top:3px;line-height:1.3;">
                                            Municipalidad Distrital de San Jerónimo &middot; Cusco
                                        </div>
                                        <div style="font-size:10px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#e0f2fe;opacity:0.9;margin-top:4px;">
                                            Sistema Integral de Gestión de Capacitaciones
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- CUERPO PRINCIPAL --}}
                    <tr>
                        <td style="padding:28px 28px 22px 28px;">
                            @if (! empty($etiquetaCategoria))
                                <div style="margin-bottom:14px;">
                                    <span style="display:inline-block;padding:5px 12px;border-radius:999px;background-color:{{ $colorBadgeBg ?? '#e0f2fe' }};border:1px solid {{ $colorBadgeBorde ?? '#bae6fd' }};color:{{ $colorBadgeTexto ?? '#0c4a6e' }};font-size:11px;font-weight:800;letter-spacing:0.04em;text-transform:uppercase;">
                                        {{ $etiquetaCategoria }}
                                    </span>
                                </div>
                            @endif

                            <h1 style="margin:0 0 12px 0;font-size:20px;font-weight:800;color:#0f172a;line-height:1.3;">
                                {{ $saludo }}
                            </h1>

                            @if (! empty($subtitulo))
                                <p style="margin:0 0 12px 0;font-size:14px;font-weight:700;color:#296d88;line-height:1.45;">
                                    {{ $subtitulo }}
                                </p>
                            @endif

                            @foreach ($lineas ?? [] as $linea)
                                <p style="margin:0 0 14px 0;font-size:14px;color:#334155;line-height:1.6;">
                                    {{ $linea }}
                                </p>
                            @endforeach

                            {{-- BLOQUE DE CÓDIGO DE VERIFICACIÓN (OTP 6 DÍGITOS) --}}
                            @if (! empty($codigoVerificacion))
                                <div style="margin:22px 0;padding:22px 16px;border-radius:14px;background-color:#f0f9ff;border:1.5px solid #bae6fd;text-align:center;">
                                    <p style="margin:0 0 8px 0;font-size:11px;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;color:#155e75;">
                                        Código de verificación
                                    </p>
                                    <p style="margin:0;font-size:36px;font-weight:900;letter-spacing:0.28em;color:#0f172a;font-family:'Courier New',Courier,monospace;line-height:1.2;">
                                        {{ $codigoVerificacion }}
                                    </p>
                                    @if (! empty($expiracionMinutos))
                                        <p style="margin:10px 0 0 0;font-size:12px;color:#475569;">
                                            Válido durante <strong>{{ $expiracionMinutos }} minutos</strong> &middot; No lo compartas con nadie
                                        </p>
                                    @endif
                                </div>
                            @endif

                            {{-- RESUMEN DE INSCRIPCIÓN / DETALLES --}}
                            @if (! empty($detalles))
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:20px 0;border:1px solid #bae6fd;border-radius:12px;overflow:hidden;border-collapse:separate;border-spacing:0;background-color:#f8fafc;">
                                    <tr>
                                        <td colspan="2" style="background-color:#e0f2fe;padding:10px 14px;border-bottom:1px solid #bae6fd;font-size:11px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#0c4a6e;">
                                            {{ $tituloDetalles ?? 'Resumen de tu inscripción' }}
                                        </td>
                                    </tr>
                                    @foreach ($detalles as $etiqueta => $valor)
                                        @php
                                            $esCodigo = str_contains(mb_strtolower((string) $etiqueta), 'credencial') || str_contains(mb_strtolower((string) $etiqueta), 'certificado');
                                            $esUltima = $loop->last;
                                            $borde = $esUltima ? '' : 'border-bottom:1px solid #e2e8f0;';
                                        @endphp
                                        <tr>
                                            <td style="padding:9px 14px;{{ $borde }}font-size:13px;color:#475569;width:36%;vertical-align:top;">
                                                {{ $etiqueta }}
                                            </td>
                                            <td style="padding:9px 14px;{{ $borde }}font-size:13px;vertical-align:top;">
                                                @if ($esCodigo)
                                                    <span style="display:inline-block;padding:2px 8px;border-radius:6px;background-color:#e0f2fe;border:1px solid #7dd3fc;font-family:'Courier New',Courier,monospace;font-weight:800;color:#0c4a6e;letter-spacing:0.04em;">
                                                        {{ $valor }}
                                                    </span>
                                                @else
                                                    <span style="font-weight:700;color:#0f172a;word-break:break-word;">{{ $valor }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            {{-- BOTÓN PRINCIPAL --}}
                            @if (! empty($accionUrl) && ! empty($accionTexto))
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:24px 0 18px 0;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $accionUrl }}" target="_blank" rel="noopener" style="display:inline-block;padding:12px 26px;border-radius:10px;background-color:#296d88;color:#ffffff;font-size:14px;font-weight:800;text-decoration:none;letter-spacing:0.01em;box-shadow:0 3px 10px rgba(41,109,136,0.28);">
                                                {{ $accionTexto }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- INVITACIÓN COMPACTA A CREAR CUENTA / INICIAR SESIÓN (SOLO NO LOGUEADOS) --}}
                            @if (! empty($invitacionAcceso))
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:18px 0 14px 0;border-radius:12px;background-color:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #0284c7;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            <p style="margin:0 0 4px 0;font-size:12px;font-weight:800;color:#0c4a6e;">
                                                &#128273; ¿Deseas acceder a tu panel personal SIGC-MDSJ?
                                            </p>
                                            <p style="margin:0 0 10px 0;font-size:11.5px;color:#334155;line-height:1.45;">
                                                Como te inscribiste sin iniciar sesión, puedes crear tu cuenta definiendo tu propia contraseña (por seguridad no enviamos contraseñas por correo). Usa el mismo correo y DNI para vincular automáticamente esta capacitación y tus futuros certificados.
                                            </p>
                                            <table cellpadding="0" cellspacing="0" role="presentation">
                                                <tr>
                                                    <td style="padding-right:8px;padding-bottom:4px;">
                                                        <a href="{{ $invitacionAcceso['registro_url'] }}" target="_blank" rel="noopener" style="display:inline-block;padding:7px 14px;border-radius:8px;background-color:#0284c7;color:#ffffff;font-size:11.5px;font-weight:800;text-decoration:none;">
                                                            Crear cuenta / Activar acceso
                                                        </a>
                                                    </td>
                                                    <td style="padding-bottom:4px;">
                                                        <a href="{{ $invitacionAcceso['login_url'] }}" target="_blank" rel="noopener" style="display:inline-block;padding:7px 14px;border-radius:8px;background-color:#ffffff;border:1px solid #7dd3fc;color:#0369a1;font-size:11.5px;font-weight:800;text-decoration:none;">
                                                            Iniciar sesión
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- NOTA FINAL --}}
                            @if (! empty($notaPie))
                                <p style="margin:14px 0 0 0;font-size:12.5px;color:#475569;line-height:1.55;">
                                    {{ $notaPie }}
                                </p>
                            @endif

                            <p style="margin:18px 0 0 0;font-size:13px;color:#334155;line-height:1.5;">
                                Atentamente,<br />
                                <strong style="color:#153542;">Sistema Integral de Gestión de Capacitaciones &mdash; SIGC-MDSJ</strong><br />
                                <span style="font-size:11.5px;color:#64748b;">Municipalidad Distrital de San Jerónimo</span>
                            </p>

                            @if (! empty($accionUrl) && ! empty($accionTexto))
                                <div style="margin-top:20px;padding-top:14px;border-top:1px solid #e2e8f0;">
                                    <p style="margin:0;font-size:11px;color:#64748b;line-height:1.5;word-break:break-all;">
                                        Si tienes problemas con el botón &laquo;{{ $accionTexto }}&raquo;, copia y pega este enlace en tu navegador:
                                        <a href="{{ $accionUrl }}" style="color:#296d88;text-decoration:underline;">{{ $accionUrl }}</a>
                                    </p>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>

                {{-- PIE EXTERNO --}}
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px;width:100%;margin:14px auto 0 auto;">
                    <tr>
                        <td align="center" style="padding:4px 12px;font-size:11px;color:#64748b;line-height:1.5;">
                            &copy; {{ date('Y') }} <strong>SIGC-MDSJ</strong> &middot; Municipalidad Distrital de San Jerónimo, Cusco, Perú.<br />
                            Este es un correo automático generado por la plataforma; por favor no respondas a este mensaje.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
