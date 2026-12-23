<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light" />
    <title>{{ $tituloCabecera ?? 'SIGC-MDSJ' }}</title>
    <style type="text/css">
        @media only screen and (max-width: 560px) {
            .email-container {
                width: 100% !important;
                border-radius: 12px !important;
            }
            .email-body-pad {
                padding: 20px 16px 18px 16px !important;
            }
            .email-header-pad {
                padding: 18px 16px !important;
            }
            .col-half {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box !important;
                border-right: none !important;
            }
            .invite-cell {
                display: block !important;
                width: 100% !important;
                padding-right: 0 !important;
                text-align: left !important;
            }
            .invite-actions {
                display: block !important;
                width: 100% !important;
                padding-top: 10px !important;
                text-align: left !important;
            }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#eef4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;-webkit-text-size-adjust:100%;">
    @php
        $rutaLogo = public_path('images/mdsj/escudo_sm.png');
        $appUrl = rtrim((string) config('app.url', ''), '/');
        $esUrlPublicaHttps = str_starts_with($appUrl, 'https://')
            && ! str_contains($appUrl, 'localhost')
            && ! str_contains($appUrl, '127.0.0.1');

        $logoSrc = null;
        if ($esUrlPublicaHttps && file_exists($rutaLogo)) {
            $logoSrc = $appUrl.'/images/mdsj/escudo_sm.png';
        } elseif (isset($message) && file_exists($rutaLogo)) {
            $cidLogo = 'escudo-mdsj@sigc-mdsj.pe';
            $symfonyEmail = $message->getSymfonyMessage();
            $yaAdjunto = false;
            foreach ($symfonyEmail->getAttachments() as $adjuntoExistente) {
                if ($adjuntoExistente->getContentId() === $cidLogo) {
                    $yaAdjunto = true;
                    break;
                }
            }
            if (! $yaAdjunto) {
                $parteLogo = \Symfony\Component\Mime\Part\DataPart::fromPath($rutaLogo, 'escudo_mdsj.png', 'image/png')->asInline();
                $parteLogo->setContentId($cidLogo);
                $parteLogo->getHeaders()->addTextHeader('X-Attachment-Id', $cidLogo);
                $symfonyEmail->addPart($parteLogo);
            }
            $logoSrc = 'cid:'.$cidLogo;
        }
    @endphp

    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#eef4f8;margin:0;padding:20px 10px;width:100%;">
        <tr>
            <td align="center">
                <table class="email-container" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:680px;width:100%;margin:0 auto;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #d5e6ef;box-shadow:0 8px 24px rgba(21,53,66,0.08);">
                    {{-- CABECERA INSTITUCIONAL MDSJ --}}
                    <tr>
                        <td class="email-header-pad" style="background-color:#1b4d63;background-image:linear-gradient(135deg,#153542 0%,#296d88 58%,#3484a5 100%);padding:18px 24px;border-bottom:4px solid #38bdf8;">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    @if ($logoSrc)
                                        <td width="58" style="vertical-align:middle;padding-right:12px;">
                                            <table cellpadding="0" cellspacing="0" role="presentation" style="width:50px;height:50px;border-radius:12px;background-color:#ffffff;">
                                                <tr>
                                                    <td align="center" valign="middle" style="width:50px;height:50px;padding:4px;">
                                                        <img src="{{ $logoSrc }}" alt="MDSJ" width="40" height="42" style="display:block;margin:0 auto;width:40px;height:auto;max-height:42px;border:0;outline:none;text-decoration:none;font-size:10px;font-weight:800;color:#153542;" />
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    @endif
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:19px;font-weight:900;letter-spacing:-0.01em;color:#ffffff;line-height:1.15;">
                                            SIGC-MDSJ
                                        </div>
                                        <div style="font-size:11.5px;font-weight:600;color:#bae6fd;margin-top:2px;line-height:1.25;">
                                            Municipalidad Distrital de San Jerónimo &middot; Cusco
                                        </div>
                                        <div style="font-size:9.5px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#e0f2fe;margin-top:2px;">
                                            Sistema Integral de Gestión de Capacitaciones
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- CUERPO PRINCIPAL --}}
                    <tr>
                        <td class="email-body-pad" style="padding:22px 24px 18px 24px;">
                            @if (! empty($etiquetaCategoria))
                                <div style="margin-bottom:10px;">
                                    <span style="display:inline-block;padding:4px 11px;border-radius:999px;background-color:{{ $colorBadgeBg ?? '#e0f2fe' }};border:1px solid {{ $colorBadgeBorde ?? '#bae6fd' }};color:{{ $colorBadgeTexto ?? '#0c4a6e' }};font-size:10.5px;font-weight:800;letter-spacing:0.04em;text-transform:uppercase;">
                                        {{ $etiquetaCategoria }}
                                    </span>
                                </div>
                            @endif

                            <h1 style="margin:0 0 6px 0;font-size:19px;font-weight:800;color:#0f172a;line-height:1.25;">
                                {{ $saludo }}
                            </h1>

                            @if (! empty($subtitulo))
                                <p style="margin:0 0 8px 0;font-size:13.5px;font-weight:700;color:#296d88;line-height:1.4;">
                                    {{ $subtitulo }}
                                </p>
                            @endif

                            @foreach ($lineas ?? [] as $linea)
                                <p style="margin:0 0 10px 0;font-size:13px;color:#334155;line-height:1.5;">
                                    {{ $linea }}
                                </p>
                            @endforeach

                            {{-- BLOQUE DE CÓDIGO DE VERIFICACIÓN (OTP 6 DÍGITOS) --}}
                            @if (! empty($codigoVerificacion))
                                <div style="margin:18px 0;padding:18px 14px;border-radius:12px;background-color:#f0f9ff;border:1.5px solid #bae6fd;text-align:center;">
                                    <p style="margin:0 0 6px 0;font-size:10.5px;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;color:#155e75;">
                                        Código de verificación
                                    </p>
                                    <p style="margin:0;font-size:34px;font-weight:900;letter-spacing:0.28em;color:#0f172a;font-family:'Courier New',Courier,monospace;line-height:1.2;">
                                        {{ $codigoVerificacion }}
                                    </p>
                                    @if (! empty($expiracionMinutos))
                                        <p style="margin:8px 0 0 0;font-size:11.5px;color:#475569;">
                                            Válido durante <strong>{{ $expiracionMinutos }} minutos</strong> &middot; No lo compartas con nadie
                                        </p>
                                    @endif
                                </div>
                            @endif

                            {{-- RESUMEN EN 2 COLUMNAS RESPONSIVE --}}
                            @if (! empty($detalles))
                                @php
                                    $paresDetalles = array_chunk($detalles, 2, true);
                                @endphp
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:14px 0;border:1px solid #bae6fd;border-radius:12px;overflow:hidden;border-collapse:separate;border-spacing:0;background-color:#f8fafc;">
                                    <tr>
                                        <td colspan="2" style="background-color:#e0f2fe;padding:8px 14px;border-bottom:1px solid #bae6fd;font-size:10.5px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#0c4a6e;">
                                            {{ $tituloDetalles ?? 'Resumen de tu inscripción' }}
                                        </td>
                                    </tr>
                                    @foreach ($paresDetalles as $fila)
                                        @php
                                            $itemsFila = [];
                                            foreach ($fila as $etiqueta => $valor) {
                                                $itemsFila[] = ['etiqueta' => (string) $etiqueta, 'valor' => (string) $valor];
                                            }
                                            $esUltimaFila = $loop->last;
                                            $bordeFila = $esUltimaFila ? '' : 'border-bottom:1px solid #e2e8f0;';
                                            $soloUno = count($itemsFila) === 1;
                                        @endphp
                                        <tr>
                                            @if ($soloUno)
                                                @php
                                                    $item = $itemsFila[0];
                                                    $esCodigo = str_contains(mb_strtolower($item['etiqueta']), 'credencial') || str_contains(mb_strtolower($item['etiqueta']), 'certificado');
                                                @endphp
                                                <td colspan="2" style="padding:9px 14px;{{ $bordeFila }}vertical-align:top;">
                                                    <div style="font-size:10px;font-weight:800;letter-spacing:0.04em;text-transform:uppercase;color:#64748b;margin-bottom:2px;">
                                                        {{ $item['etiqueta'] }}
                                                    </div>
                                                    @if ($esCodigo)
                                                        <span style="display:inline-block;padding:2px 8px;border-radius:6px;background-color:#e0f2fe;border:1px solid #7dd3fc;font-family:'Courier New',Courier,monospace;font-size:12.5px;font-weight:800;color:#0c4a6e;letter-spacing:0.04em;">
                                                            {{ $item['valor'] }}
                                                        </span>
                                                    @else
                                                        <div style="font-size:12.5px;font-weight:700;color:#0f172a;line-height:1.35;word-break:break-word;">
                                                            {{ $item['valor'] }}
                                                        </div>
                                                    @endif
                                                </td>
                                            @else
                                                @foreach ($itemsFila as $idx => $item)
                                                    @php
                                                        $esCodigo = str_contains(mb_strtolower($item['etiqueta']), 'credencial') || str_contains(mb_strtolower($item['etiqueta']), 'certificado');
                                                        $bordeDerecho = $idx === 0 ? 'border-right:1px solid #e2e8f0;' : '';
                                                    @endphp
                                                    <td class="col-half" width="50%" style="width:50%;padding:9px 14px;{{ $bordeFila }}{{ $bordeDerecho }}vertical-align:top;">
                                                        <div style="font-size:10px;font-weight:800;letter-spacing:0.04em;text-transform:uppercase;color:#64748b;margin-bottom:2px;">
                                                            {{ $item['etiqueta'] }}
                                                        </div>
                                                        @if ($esCodigo)
                                                            <span style="display:inline-block;padding:2px 8px;border-radius:6px;background-color:#e0f2fe;border:1px solid #7dd3fc;font-family:'Courier New',Courier,monospace;font-size:12.5px;font-weight:800;color:#0c4a6e;letter-spacing:0.04em;">
                                                                {{ $item['valor'] }}
                                                            </span>
                                                        @else
                                                            <div style="font-size:12.5px;font-weight:700;color:#0f172a;line-height:1.35;word-break:break-word;">
                                                                {{ $item['valor'] }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            @endif
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            {{-- BOTÓN PRINCIPAL --}}
                            @if (! empty($accionUrl) && ! empty($accionTexto))
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:18px 0 14px 0;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $accionUrl }}" target="_blank" rel="noopener" style="display:inline-block;padding:11px 24px;border-radius:10px;background-color:#296d88;color:#ffffff;font-size:13.5px;font-weight:800;text-decoration:none;letter-spacing:0.01em;">
                                                {{ $accionTexto }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- INVITACIÓN COMPACTA EN 2 COLUMNAS (SOLO NO LOGUEADOS) --}}
                            @if (! empty($invitacionAcceso))
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:14px 0 12px 0;border-radius:12px;background-color:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #0284c7;">
                                    <tr>
                                        <td style="padding:12px 14px;">
                                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                                <tr>
                                                    <td class="invite-cell" style="vertical-align:middle;padding-right:12px;">
                                                        <div style="font-size:11.5px;font-weight:800;color:#0c4a6e;margin-bottom:2px;">
                                                            &#128273; ¿Deseas acceder a tu panel SIGC-MDSJ?
                                                        </div>
                                                        <div style="font-size:11px;color:#334155;line-height:1.4;">
                                                            Define tu propia contraseña usando este mismo correo y DNI para vincular automáticamente tus cursos y certificados.
                                                        </div>
                                                    </td>
                                                    <td class="invite-actions" width="215" align="right" style="vertical-align:middle;white-space:nowrap;">
                                                        <a href="{{ $invitacionAcceso['registro_url'] }}" target="_blank" rel="noopener" style="display:inline-block;padding:7px 12px;border-radius:8px;background-color:#0284c7;color:#ffffff;font-size:11px;font-weight:800;text-decoration:none;margin-right:4px;margin-bottom:3px;">
                                                            Crear cuenta
                                                        </a>
                                                        <a href="{{ $invitacionAcceso['login_url'] }}" target="_blank" rel="noopener" style="display:inline-block;padding:7px 12px;border-radius:8px;background-color:#ffffff;border:1px solid #7dd3fc;color:#0369a1;font-size:11px;font-weight:800;text-decoration:none;margin-bottom:3px;">
                                                            Iniciar sesión
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- NOTA FINAL Y FIRMA --}}
                            @if (! empty($notaPie))
                                <p style="margin:10px 0 0 0;font-size:11.5px;color:#475569;line-height:1.45;">
                                    {{ $notaPie }}
                                </p>
                            @endif

                            <p style="margin:14px 0 0 0;font-size:12px;color:#334155;line-height:1.45;">
                                Atentamente, <strong style="color:#153542;">SIGC-MDSJ</strong> &middot; <span style="color:#64748b;">Municipalidad Distrital de San Jerónimo</span>
                            </p>

                            @if (! empty($accionUrl) && ! empty($accionTexto))
                                <div style="margin-top:14px;padding-top:10px;border-top:1px solid #e2e8f0;">
                                    <p style="margin:0;font-size:10.5px;color:#64748b;line-height:1.4;word-break:break-all;">
                                        Si el botón &laquo;{{ $accionTexto }}&raquo; no abre, usa este enlace:
                                        <a href="{{ $accionUrl }}" style="color:#296d88;text-decoration:underline;">{{ $accionUrl }}</a>
                                    </p>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>

                {{-- PIE EXTERNO --}}
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:680px;width:100%;margin:10px auto 0 auto;">
                    <tr>
                        <td align="center" style="padding:2px 12px;font-size:10.5px;color:#64748b;line-height:1.45;">
                            &copy; {{ date('Y') }} <strong>SIGC-MDSJ</strong> &middot; Municipalidad Distrital de San Jerónimo, Cusco, Perú.<br />
                            Correo automático del sistema; por favor no respondas a este mensaje.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
