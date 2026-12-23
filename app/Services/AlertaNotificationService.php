<?php

namespace App\Services;

use App\Mail\AlertaEmailMailable;
use App\Models\AlertaConfiguracionGlobal;
use App\Models\AlertaGrupo;
use App\Models\AlertaHistorial;
use App\Models\LogError;
use App\Models\User;
use App\Notifications\SistemaAlertaNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

use function Illuminate\Support\defer;

class AlertaNotificationService
{
    /**
     * Despacha una notificación multicanal (Sistema In-App, Correo y Telegram) para un grupo de alertas.
     *
     * @param string $grupoClave Clave del grupo en alerta_grupos (ej: sistema, seguridad, usuarios, errores o personalizado)
     * @param string $titulo Título de la notificación
     * @param string $mensaje Mensaje descriptivo corto
     * @param array<string, mixed> $detalles Datos clave-valor para la ficha de detalle / email / Telegram
     * @param string|null $url URL relativa o absoluta para navegar al recurso
     * @param string $textoBoton Texto del botón CTA en correos
     * @param string|null $modeloTipo Clase del modelo asociado (trazabilidad)
     * @param int|null $modeloId ID del modelo asociado (trazabilidad)
     * @param array<int, User|int> $usuariosExtra Usuarios adicionales a incluir
     * @param string|null $subtitulo Subtítulo opcional para correos
     * @param bool $sincrono Ejecutar envíos externos síncronamente (útil para pruebas o consola)
     * @return array<string, mixed>
     */
    public static function notificar(
        string $grupoClave,
        string $titulo,
        string $mensaje,
        array $detalles = [],
        ?string $url = null,
        string $textoBoton = 'Ver Detalle en el Sistema',
        ?string $modeloTipo = null,
        ?int $modeloId = null,
        array $usuariosExtra = [],
        ?string $subtitulo = null,
        bool $sincrono = false
    ): array {
        try {
            if (!Schema::hasTable('alerta_grupos')) {
                return ['success' => false, 'message' => 'Tabla de alertas no migrada aún.'];
            }

            $grupo = AlertaGrupo::where('clave', $grupoClave)->first();
            if (!$grupo || !$grupo->activo) {
                return [
                    'success' => false,
                    'message' => $grupo ? "El grupo '{$grupo->nombre}' está desactivado." : "Grupo de alerta '{$grupoClave}' no encontrado.",
                ];
            }

            $estilo = $grupo->estilo_visual;
            $urlInApp = $url ?: route('notificaciones.index', [], false);
            $urlAbsoluta = str_starts_with($urlInApp, 'http') ? $urlInApp : url($urlInApp);
            $appName = function_exists('setting')
                ? setting('app_name', config('app.name', 'Sistema Base'))
                : config('app.name', 'Sistema Base');

            // 1. Canal Sistema (Notificación In-App inmediata)
            $usuariosSistema = $grupo->obtenerUsuariosDestinatarios($usuariosExtra);
            $enviadosSistema = 0;

            if ($grupo->canal_sistema && $usuariosSistema->isNotEmpty()) {
                Notification::send($usuariosSistema, new SistemaAlertaNotification(
                    titulo: $titulo,
                    mensaje: $mensaje,
                    grupoClave: $grupo->clave,
                    grupoNombre: $grupo->nombre,
                    icono: $estilo['icon'],
                    color: $estilo['color'],
                    url: $urlInApp,
                    detalles: $detalles
                ));
                $enviadosSistema = $usuariosSistema->count();
            }

            $correos = $grupo->canal_email ? $grupo->obtenerCorreosDestinatarios($usuariosExtra) : [];
            $telegramDestinatarios = $grupo->canal_telegram ? $grupo->obtenerTelegramDestinatarios($usuariosExtra) : [];

            $despacharExternos = function () use (
                $grupo,
                $estilo,
                $titulo,
                $subtitulo,
                $mensaje,
                $detalles,
                $urlAbsoluta,
                $textoBoton,
                $appName,
                $usuariosSistema,
                $enviadosSistema,
                $correos,
                $telegramDestinatarios,
                $modeloTipo,
                $modeloId
            ) {
                try {
                    $ajustes = AlertaConfiguracionGlobal::getAjustes();
                    $emailsEnviados = 0;
                    $telegramEnviados = 0;

                    // 2. Canal Correo Electrónico
                    if ($grupo->canal_email && $ajustes->email_activo && !empty($correos)) {
                        $detallesEmail = [];
                        foreach ($detalles as $k => $v) {
                            $label = ucfirst(str_replace('_', ' ', (string) $k));
                            $detallesEmail[$label] = is_scalar($v) ? e((string) $v) : e(json_encode($v, JSON_UNESCAPED_UNICODE));
                        }

                        $emailsEnviados = self::enviarEmail(
                            correos: $correos,
                            asunto: "[{$appName}] {$titulo}",
                            titulo: $titulo,
                            subtitulo: $subtitulo ?: $mensaje,
                            grupoNombre: $grupo->nombre,
                            grupoClave: $grupo->clave,
                            detalles: $detallesEmail,
                            urlAccion: $urlAbsoluta,
                            textoBoton: $textoBoton
                        );
                    }

                    // 3. Canal Telegram Personal
                    if ($grupo->canal_telegram && $ajustes->telegram_activo && !empty($telegramDestinatarios)) {
                        $lineasDetalle = '';
                        foreach ($detalles as $k => $v) {
                            if (is_scalar($v) && trim((string) $v) !== '') {
                                $label = ucfirst(str_replace('_', ' ', (string) $k));
                                $lineasDetalle .= "• <b>" . e($label) . ":</b> " . e((string) $v) . "\n";
                            }
                        }

                        $mensajeTelegram = "{$estilo['emoji']} <b>" . e(mb_strtoupper($grupo->nombre)) . "</b>\n"
                            . "━━━━━━━━━━━━━━━━━━━━\n"
                            . "📌 <b>" . e($titulo) . "</b>\n"
                            . e($mensaje) . "\n"
                            . ($lineasDetalle ? "━━━━━━━━━━━━━━━━━━━━\n{$lineasDetalle}" : '')
                            . "📅 <i>" . now()->format('d/m/Y h:i A') . "</i>\n"
                            . "━━━━━━━━━━━━━━━━━━━━\n"
                            . "🔗 <a href=\"{$urlAbsoluta}\">" . e($textoBoton) . "</a>";

                        $resTg = TelegramNotificationService::enviar($telegramDestinatarios, $mensajeTelegram);
                        $telegramEnviados = (int) ($resTg['enviados'] ?? 0);
                    }

                    // 4. Registrar en historial de envíos
                    self::registrarHistorial(
                        clave: $grupo->clave,
                        titulo: $titulo,
                        mensaje: $mensaje,
                        canales: [
                            'sistema' => $enviadosSistema,
                            'email' => $emailsEnviados,
                            'telegram' => $telegramEnviados,
                        ],
                        modeloTipo: $modeloTipo,
                        modeloId: $modeloId,
                        detalles: [
                            'destinatarios_sistema' => $enviadosSistema > 0 ? $usuariosSistema->pluck('name')->values()->toArray() : [],
                            'destinatarios_email' => $emailsEnviados > 0 ? array_values($correos) : [],
                            'destinatarios_telegram' => $telegramEnviados > 0 ? array_values($telegramDestinatarios) : [],
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::error("Error en AlertaNotificationService::notificar (externos): " . $e->getMessage());
                }
            };

            if ($sincrono || app()->runningInConsole()) {
                $despacharExternos();
            } else {
                defer($despacharExternos);
            }

            return [
                'success' => true,
                'message' => "Notificación despachada para el grupo '{$grupo->nombre}'.",
                'destinatarios_sistema' => $enviadosSistema,
                'destinatarios_email' => count($correos),
                'destinatarios_telegram' => count($telegramDestinatarios),
            ];
        } catch (\Throwable $e) {
            Log::error("Error en AlertaNotificationService::notificar: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al despachar la notificación: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Atajo para alertas críticas de Log de Errores.
     */
    public static function notificarErrorCritico(LogError $logError): void
    {
        self::notificar(
            grupoClave: 'errores',
            titulo: "Error {$logError->nivel}: " . class_basename($logError->clase_error),
            mensaje: mb_strimwidth($logError->mensaje, 0, 180, '...'),
            detalles: [
                'Nivel' => $logError->nivel,
                'Excepción' => $logError->clase_error,
                'Archivo' => $logError->archivo_corto . ':' . $logError->linea,
                'Usuario' => $logError->user_name ?: 'Invitado',
                'URL' => $logError->url ?: 'CLI',
                'IP' => $logError->ip_address ?: 'N/A',
            ],
            url: route('log-errores.index', [], false),
            textoBoton: 'Revisar Log de Errores',
            modeloTipo: LogError::class,
            modeloId: $logError->id
        );
    }

    /**
     * Envía una notificación de prueba real para validar un grupo de alertas y sus canales.
     */
    public static function enviarPruebaGrupo(AlertaGrupo $grupo, ?User $actor = null): array
    {
        $actorNombre = $actor?->name ?: 'Administrador del Sistema';
        $extras = $actor ? [$actor] : [];

        return self::notificar(
            grupoClave: $grupo->clave,
            titulo: "Prueba de Alerta: {$grupo->nombre}",
            mensaje: "Notificación de verificación emitida manualmente por {$actorNombre} para comprobar el grupo '{$grupo->nombre}'.",
            detalles: [
                'Grupo de Alerta' => $grupo->nombre,
                'Clave' => $grupo->clave,
                'Emitido por' => $actorNombre,
                'Canales Habilitados' => implode(', ', array_filter([
                    $grupo->canal_sistema ? 'Campana In-App' : null,
                    $grupo->canal_email ? 'Correo Electrónico' : null,
                    $grupo->canal_telegram ? 'Telegram' : null,
                ])) ?: 'Ninguno',
                'Fecha y Hora' => now()->format('d/m/Y h:i:s A'),
            ],
            url: route('alertas.index', [], false),
            textoBoton: 'Ir a Configuración de Alertas',
            usuariosExtra: $extras,
            subtitulo: "Esta es una alerta de prueba para confirmar que los canales del grupo '{$grupo->nombre}' operan correctamente.",
            sincrono: true
        );
    }

    /**
     * Helper para enviar correos de forma segura a una lista de destinatarios.
     */
    public static function enviarEmail(
        array $correos,
        string $asunto,
        string $titulo,
        string $subtitulo,
        string $grupoNombre,
        string $grupoClave,
        array $detalles,
        ?string $urlAccion,
        string $textoBoton
    ): int {
        $ajustes = AlertaConfiguracionGlobal::getAjustes();
        if (!$ajustes->email_activo) {
            return 0;
        }

        $enviados = 0;

        foreach ($correos as $email) {
            try {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    Mail::to($email)->send(new AlertaEmailMailable(
                        asunto: $asunto,
                        titulo: $titulo,
                        subtitulo: $subtitulo,
                        grupoNombre: $grupoNombre,
                        grupoClave: $grupoClave,
                        detalles: $detalles,
                        mensajeAdicional: null,
                        urlAccion: $urlAccion,
                        textoBoton: $textoBoton
                    ));
                    $enviados++;
                }
            } catch (\Throwable $e) {
                Log::warning("Error al enviar correo de alerta a {$email}: " . $e->getMessage());
            }
        }

        return $enviados;
    }

    /**
     * Registrar registro de trazabilidad en la tabla alerta_envios_historial.
     */
    public static function registrarHistorial(
        string $clave,
        string $titulo,
        string $mensaje,
        array $canales,
        ?string $modeloTipo = null,
        ?int $modeloId = null,
        array $detalles = []
    ): void {
        try {
            AlertaHistorial::create([
                'alerta_grupo_clave' => $clave,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'canales' => $canales,
                'estado' => 'exitoso',
                'detalles' => array_merge([
                    'fecha_hora' => now()->toIso8601String(),
                ], $detalles),
                'modelo_tipo' => $modeloTipo,
                'modelo_id' => $modeloId,
            ]);
        } catch (\Throwable $e) {
            Log::warning("No se pudo registrar historial de alerta: " . $e->getMessage());
        }
    }
}
