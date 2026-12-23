<?php

namespace App\Services;

use App\Models\AlertaConfiguracionGlobal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    /**
     * Enviar mensaje formateado a uno o más destinatarios personales de Telegram.
     *
     * @param string|array $destinatarios Chat IDs personales (excluye IDs negativos de grupos)
     * @param string $mensajeHtml Mensaje formateado en HTML compatible con Telegram
     * @return array{total: int, enviados: int, fallidos: int, errores: array<int, string>}
     */
    public static function enviar($destinatarios, string $mensajeHtml): array
    {
        $ajustes = AlertaConfiguracionGlobal::getAjustes();
        $token = trim($ajustes->telegram_bot_token ?: (env('TELEGRAM_BOT_TOKEN') ?: ''));

        if (!$ajustes->telegram_activo || empty($token)) {
            return [
                'total' => 0,
                'enviados' => 0,
                'fallidos' => 0,
                'errores' => ['Telegram no está activo o no tiene bot token configurado.'],
            ];
        }

        $lista = is_array($destinatarios) ? $destinatarios : [$destinatarios];
        $lista = array_values(array_unique(array_filter(
            array_map('trim', $lista),
            fn ($chatId) => !empty($chatId) && !str_starts_with((string) $chatId, '-')
        )));

        if (empty($lista)) {
            return [
                'total' => 0,
                'enviados' => 0,
                'fallidos' => 0,
                'errores' => [],
            ];
        }

        $enviados = 0;
        $fallidos = 0;
        $errores = [];

        foreach ($lista as $chatId) {
            try {
                $response = Http::timeout(8)
                    ->asJson()
                    ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => $mensajeHtml,
                        'parse_mode' => 'HTML',
                        'disable_web_page_preview' => false,
                    ]);

                if ($response->successful() && ($response->json('ok') === true)) {
                    $enviados++;
                } else {
                    $fallidos++;
                    $desc = $response->json('description') ?? $response->body();
                    $errores[] = "Chat {$chatId}: {$desc}";
                    Log::warning("Telegram error al enviar a {$chatId}: {$desc}");
                }
            } catch (\Throwable $e) {
                $fallidos++;
                $errores[] = "Chat {$chatId}: {$e->getMessage()}";
                Log::error("Excepción en TelegramNotificationService enviando a {$chatId}: {$e->getMessage()}");
            }
        }

        return [
            'total' => count($lista),
            'enviados' => $enviados,
            'fallidos' => $fallidos,
            'errores' => $errores,
        ];
    }

    /**
     * Enviar mensaje de prueba a un Chat ID específico.
     */
    public static function probarConexion(?string $token, string $chatId): array
    {
        $token = trim($token ?: '');
        if (empty($token)) {
            $ajustes = AlertaConfiguracionGlobal::getAjustes();
            $token = trim($ajustes->telegram_bot_token ?: (env('TELEGRAM_BOT_TOKEN') ?: ''));
        }

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'El Token del Bot de Telegram está vacío.',
            ];
        }

        $chatId = trim($chatId);
        if (empty($chatId)) {
            return [
                'success' => false,
                'message' => 'Debe indicar un Chat ID personal de Telegram para la prueba.',
            ];
        }

        $appName = function_exists('setting')
            ? setting('app_name', config('app.name', 'Sistema Base'))
            : config('app.name', 'Sistema Base');

        try {
            $mensaje = "🤖 <b>¡Conexión Exitosa con {$appName}!</b>\n\n"
                . "✅ El módulo de notificaciones de Telegram está correctamente configurado y vinculado.\n"
                . "📅 <i>Fecha: " . date('d/m/Y H:i:s') . "</i>\n"
                . "🏢 <b>{$appName}</b>";

            $response = Http::timeout(10)
                ->asJson()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $mensaje,
                    'parse_mode' => 'HTML',
                ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return [
                    'success' => true,
                    'message' => 'Mensaje de prueba enviado exitosamente a Telegram.',
                ];
            }

            $desc = $response->json('description') ?? $response->body();
            return [
                'success' => false,
                'message' => 'Telegram rechazó el envío: ' . $desc,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error de conexión con la API de Telegram: ' . $e->getMessage(),
            ];
        }
    }
}
