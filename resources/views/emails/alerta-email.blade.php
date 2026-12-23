<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $asunto }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 0;
            color: #1e293b;
            line-height: 1.5;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #206bc4 100%);
            padding: 26px 32px 24px 32px;
            text-align: center;
            color: #ffffff;
        }
        .header-logo-container {
            text-align: center;
            margin-bottom: 12px;
        }
        .header-logo {
            width: 76px;
            max-width: 76px;
            height: auto;
            max-height: 76px;
            display: inline-block;
            border: 0;
            outline: none;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.35));
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.025em;
        }
        .header p {
            margin: 6px 0 0 0;
            font-size: 13px;
            color: #bfdbfe;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }
        .body {
            padding: 32px;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 9999px;
            margin-bottom: 16px;
            background-color: #dbeafe;
            color: #1d4ed8;
        }
        .badge-seguridad {
            background-color: #fef3c7;
            color: #b45309;
        }
        .badge-usuarios {
            background-color: #d1fae5;
            color: #0f766e;
        }
        .badge-errores {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .title {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8px 0;
        }
        .subtitle {
            font-size: 14px;
            color: #64748b;
            margin: 0 0 24px 0;
        }
        .card-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        .card-table td {
            padding: 12px 16px;
            font-size: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .card-table tr:last-child td {
            border-bottom: none;
        }
        .card-table .label {
            font-weight: 600;
            color: #64748b;
            width: 38%;
            background-color: #f8fafc;
        }
        .card-table .value {
            font-weight: 600;
            color: #0f172a;
        }
        .extra-message {
            background-color: #f8fafc;
            border-left: 4px solid #206bc4;
            padding: 12px 16px;
            font-size: 13px;
            color: #334155;
            border-radius: 0 6px 6px 0;
            margin-bottom: 24px;
        }
        .cta-container {
            text-align: center;
            margin: 28px 0 12px 0;
        }
        .btn-action {
            display: inline-block;
            background: #2fb344;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 28px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(47, 179, 68, 0.25);
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px 32px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
        .footer p {
            margin: 4px 0;
        }
    </style>
</head>
<body>
    @php
        $appName = function_exists('setting')
            ? setting('app_name', config('app.name', 'Sistema Base'))
            : config('app.name', 'Sistema Base');

        $logoSetting = function_exists('setting')
            ? (setting('logo_login') ?: setting('logo_navbar'))
            : null;
        $logoFile = $logoSetting ? storage_path('app/public/' . $logoSetting) : null;
        $logoSrc = null;

        if ($logoFile && file_exists($logoFile)) {
            if (isset($message) && method_exists($message, 'embed')) {
                $logoSrc = $message->embed($logoFile);
            } else {
                $mime = @mime_content_type($logoFile) ?: 'image/png';
                $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoFile));
            }
        }
    @endphp

    <div class="container">
        <div class="header">
            @if(!empty($logoSrc))
            <div class="header-logo-container">
                <img src="{{ $logoSrc }}" alt="{{ $appName }}" width="76" height="76" class="header-logo" style="width: 76px; max-width: 76px; height: auto; max-height: 76px; display: inline-block; border: 0; outline: none; text-decoration: none; vertical-align: middle;">
            </div>
            @endif
            <h1>{{ $appName }}</h1>
            <p>Centro de Alertas &amp; Notificaciones</p>
        </div>

        <div class="body">
            <span class="badge badge-{{ $grupoClave }}">
                🔔 {{ $grupoNombre }}
            </span>

            <h2 class="title">{{ $titulo }}</h2>
            <p class="subtitle">{{ $subtitulo }}</p>

            @if(!empty($detalles))
            <table class="card-table">
                <tbody>
                    @foreach($detalles as $label => $valor)
                    <tr>
                        <td class="label">{{ $label }}</td>
                        <td class="value">{!! $valor !!}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

            @if(!empty($mensajeAdicional))
            <div class="extra-message">
                {!! nl2br(e($mensajeAdicional)) !!}
            </div>
            @endif

            @if(!empty($urlAccion))
            <div class="cta-container">
                <a href="{{ $urlAccion }}" class="btn-action" target="_blank">
                    {{ $textoBoton }} &rarr;
                </a>
            </div>
            @endif
        </div>

        <div class="footer">
            <p>Este correo ha sido generado automáticamente por el sistema de notificaciones de <b>{{ $appName }}</b>.</p>
            <p>Por favor no responda directamente a este remitente automatizado.</p>
        </div>
    </div>
</body>
</html>
