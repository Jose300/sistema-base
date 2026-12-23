<?php

namespace App\Http\Controllers\Config;

use App\Http\Controllers\Controller;
use App\Mail\AlertaEmailMailable;
use App\Models\AlertaConfiguracionGlobal;
use App\Models\AlertaGrupo;
use App\Models\AlertaHistorial;
use App\Models\User;
use App\Services\AlertaNotificationService;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AlertaConfigController extends Controller
{
    /**
     * Panel principal de configuración de alertas por grupos y canales.
     */
    public function index()
    {
        $grupos = AlertaGrupo::orderBy('id')->get();
        $roles = Role::orderBy('name')->get();
        $usuarios = User::where('status', 'Activo')->orderBy('name')->get();
        $ajustesGlobales = AlertaConfiguracionGlobal::getAjustes();
        $historial = AlertaHistorial::with('grupo')->latest()->take(150)->get();

        return view('config.alertas.index', compact(
            'grupos',
            'roles',
            'usuarios',
            'ajustesGlobales',
            'historial'
        ));
    }

    /**
     * Registrar un nuevo grupo de alertas personalizado.
     */
    public function storeGrupo(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100',
            'clave' => 'nullable|string|max:50|unique:alerta_grupos,clave',
            'descripcion' => 'nullable|string|max:500',
            'roles_sistema' => 'nullable|array',
            'usuarios_sistema_ids' => 'nullable|array',
            'correos_texto' => 'nullable|string',
            'telegram_texto' => 'nullable|string',
        ], [
            'nombre.required' => 'El nombre del grupo de alerta es obligatorio.',
            'clave.unique' => 'La clave especificada ya se encuentra registrada.',
        ]);

        // Generar clave slug si no fue provista
        $clave = $request->filled('clave')
            ? Str::slug($request->clave, '_')
            : Str::slug($request->nombre, '_');

        if (empty($clave)) {
            $clave = 'alerta_' . time();
        }

        // Si ya existe la clave generada, asegurar que sea única
        $originalClave = $clave;
        $counter = 1;
        while (AlertaGrupo::where('clave', $clave)->exists()) {
            $clave = $originalClave . '_' . $counter++;
        }

        $correos = $this->parsearCorreos($request->input('correos_texto'));
        $telegrams = $this->parsearTelegrams($request->input('telegram_texto'));
        $usuariosIds = array_values(array_filter(array_map('intval', (array) ($request->usuarios_sistema_ids ?? []))));

        $grupo = AlertaGrupo::create([
            'clave' => $clave,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'icono' => 'ti-bell-ringing',
            'color' => 'purple',
            'activo' => $request->boolean('activo', true),
            'canal_sistema' => $request->boolean('canal_sistema', true),
            'canal_email' => $request->boolean('canal_email', false),
            'canal_telegram' => $request->boolean('canal_telegram', false),
            'roles_sistema' => $request->roles_sistema ?? [],
            'usuarios_sistema_ids' => $usuariosIds,
            'correos_adicionales' => $correos,
            'telegram_destinatarios' => $telegrams,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Grupo de alerta '{$grupo->nombre}' creado exitosamente.",
                'grupo' => $grupo,
            ]);
        }

        return redirect()->route('alertas.index')
            ->with('success', "Grupo de alerta '{$grupo->nombre}' creado con éxito.");
    }

    /**
     * Actualizar la configuración personalizada de un grupo de alertas.
     */
    public function updateGrupo(Request $request, AlertaGrupo $grupo)
    {
        $esSistema = $grupo->esSistema();
        if (!$esSistema) {
            $request->validate([
                'nombre' => 'required|string|max:100',
            ], [
                'nombre.required' => 'El nombre del grupo de alerta es obligatorio.',
            ]);
        }

        $request->validate([
            'descripcion' => 'nullable|string|max:500',
            'roles_sistema' => 'nullable|array',
            'usuarios_sistema_ids' => 'nullable|array',
            'correos_texto' => 'nullable|string',
            'telegram_texto' => 'nullable|string',
        ]);

        $nombre = $esSistema ? $grupo->nombre : $request->nombre;
        $correos = $this->parsearCorreos($request->input('correos_texto'));
        $telegrams = $this->parsearTelegrams($request->input('telegram_texto'));
        $usuariosIds = array_values(array_filter(array_map('intval', (array) ($request->usuarios_sistema_ids ?? []))));

        $grupo->update([
            'nombre' => $nombre,
            'descripcion' => $request->descripcion,
            'activo' => $request->boolean('activo'),
            'canal_sistema' => $request->boolean('canal_sistema'),
            'canal_email' => $request->boolean('canal_email'),
            'canal_telegram' => $request->boolean('canal_telegram'),
            'roles_sistema' => $request->roles_sistema ?? [],
            'usuarios_sistema_ids' => $usuariosIds,
            'correos_adicionales' => $correos,
            'telegram_destinatarios' => $telegrams,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Configuración de la alerta '{$grupo->nombre}' actualizada correctamente.",
            ]);
        }

        return redirect()->route('alertas.index')
            ->with('success', "Configuración de la alerta '{$grupo->nombre}' guardada con éxito.");
    }

    /**
     * Eliminar un grupo de alertas personalizado (los grupos base del sistema están protegidos).
     */
    public function destroyGrupo(AlertaGrupo $grupo)
    {
        if ($grupo->esSistema()) {
            return response()->json([
                'success' => false,
                'message' => 'Los grupos de alertas base del sistema están protegidos y no pueden ser eliminados.',
            ], 403);
        }

        $nombre = $grupo->nombre;
        $grupo->delete();

        return response()->json([
            'success' => true,
            'message' => "El grupo de alertas '{$nombre}' fue eliminado exitosamente.",
        ]);
    }

    /**
     * Alternar estado activo/inactivo rápido de un grupo.
     */
    public function toggleGrupo(Request $request, AlertaGrupo $grupo)
    {
        $grupo->activo = !$grupo->activo;
        $grupo->save();

        return response()->json([
            'success' => true,
            'activo' => $grupo->activo,
            'message' => "Alerta '{$grupo->nombre}' " . ($grupo->activo ? 'ACTIVADA' : 'DESACTIVADA') . ' exitosamente.',
        ]);
    }

    /**
     * Emitir una alerta de prueba real para un grupo específico (Campana In-App, Correo y Telegram según configuración).
     */
    public function testGrupo(Request $request, AlertaGrupo $grupo)
    {
        if (!$grupo->activo) {
            return response()->json([
                'success' => false,
                'message' => "El grupo '{$grupo->nombre}' está desactivado. Actívalo antes de enviar una prueba.",
            ], 422);
        }

        $resultado = AlertaNotificationService::enviarPruebaGrupo($grupo, auth()->user());

        return response()->json($resultado, $resultado['success'] ? 200 : 500);
    }

    /**
     * Actualizar configuración global de canales (Telegram Bot Token, Remitente de Correo, Chat IDs personales).
     */
    public function updateGlobal(Request $request)
    {
        $section = $request->input('section');

        $request->validate([
            'telegram_bot_token' => 'nullable|string|max:500',
            'telegram_chat_id_default' => 'nullable|string|max:100',
            'email_remitente' => 'nullable|email|max:255',
            'email_nombre' => 'nullable|string|max:100',
        ]);

        $ajustes = AlertaConfiguracionGlobal::getAjustes();
        $payload = [];

        if (!$section || $section === 'telegram') {
            $payload['telegram_bot_token'] = $request->telegram_bot_token;
            $payload['telegram_chat_id_default'] = null;
            $payload['telegram_activo'] = $request->boolean('telegram_activo');
        }

        if (!$section || $section === 'email') {
            $payload['email_activo'] = $request->boolean('email_activo');
            $payload['email_remitente'] = $request->email_remitente;
            $payload['email_nombre'] = $request->email_nombre;
        }

        if (!empty($payload)) {
            $ajustes->update($payload);
        }

        // Actualizar Chat IDs personales por usuario si se enviaron en el formulario
        if ($request->has('user_telegram_ids') && is_array($request->user_telegram_ids)) {
            foreach ($request->user_telegram_ids as $userId => $chatId) {
                $cleanId = !empty($chatId) ? trim((string) $chatId) : null;
                if ($cleanId && str_starts_with($cleanId, '-')) {
                    continue; // No permitir IDs de grupos negativos
                }
                User::where('id', (int) $userId)->update(['telegram_chat_id' => $cleanId]);
            }
        }

        $msg = match ($section) {
            'telegram' => 'Configuración de Telegram y cuentas personales actualizada exitosamente.',
            'email' => 'Configuración global de correo electrónico actualizada exitosamente.',
            default => 'Configuración de canales globales y cuentas personales de Telegram actualizada exitosamente.',
        };

        return redirect()->route('alertas.index', ['tab' => 'canales'])->with('success', $msg);
    }

    /**
     * Enviar mensaje de prueba a Telegram.
     */
    public function testTelegram(Request $request)
    {
        $request->validate([
            'chat_id' => 'required|string',
            'token' => 'nullable|string',
        ]);

        $resultado = TelegramNotificationService::probarConexion($request->token, $request->chat_id);
        return response()->json($resultado);
    }

    /**
     * Enviar correo de prueba.
     */
    public function testEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $appName = function_exists('setting')
            ? setting('app_name', config('app.name', 'Sistema Base'))
            : config('app.name', 'Sistema Base');

        try {
            Mail::to($request->email)->send(new AlertaEmailMailable(
                asunto: "[{$appName} Prueba] Verificación del Sistema de Notificaciones",
                titulo: '¡Prueba de Notificación Exitosa!',
                subtitulo: 'Este es un mensaje de prueba para certificar que el canal de correo funciona correctamente.',
                grupoNombre: 'Prueba de Sistema',
                grupoClave: 'sistema',
                detalles: [
                    'Destinatario' => e($request->email),
                    'Estado del Canal' => '<span style="color: #2fb344; font-weight: bold;">Activo & Operativo</span>',
                    'Fecha de Envío' => date('d/m/Y H:i:s'),
                ],
                mensajeAdicional: "Tu configuración de correo electrónico en {$appName} está lista para emitir alertas.",
                urlAccion: route('alertas.index'),
                textoBoton: 'Ir al Panel de Alertas'
            ));

            return response()->json([
                'success' => true,
                'message' => "Correo de prueba enviado correctamente a {$request->email}.",
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en testEmail: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar el correo de prueba: ' . $e->getMessage(),
            ], 500);
        }
    }

    protected function parsearCorreos(?string $texto): array
    {
        if (empty($texto)) {
            return [];
        }

        $correos = [];
        $rawEmails = preg_split('/[\r\n,; ]+/', $texto, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($rawEmails as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $correos[] = strtolower($email);
            }
        }

        return array_values(array_unique($correos));
    }

    protected function parsearTelegrams(?string $texto): array
    {
        if (empty($texto)) {
            return [];
        }

        $telegrams = [];
        $rawTelegrams = preg_split('/[\r\n,; ]+/', $texto, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($rawTelegrams as $tg) {
            $tg = trim($tg);
            if (!empty($tg) && !str_starts_with($tg, '-')) {
                $telegrams[] = $tg;
            }
        }

        return array_values(array_unique($telegrams));
    }
}
