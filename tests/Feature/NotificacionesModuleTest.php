<?php

namespace Tests\Feature;

use App\Mail\AlertaEmailMailable;
use App\Models\AlertaConfiguracionGlobal;
use App\Models\AlertaGrupo;
use App\Models\AlertaHistorial;
use App\Models\User;
use App\Notifications\SistemaAlertaNotification;
use App\Services\AlertaNotificationService;
use Database\Seeders\AlertaSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificacionesModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AlertaSeeder::class);
    }

    public function test_centro_notificaciones_y_flujo_lectura_completo(): void
    {
        $admin = User::where('email', 'jose.perera74@gmail.com')->firstOrFail();

        // Enviar dos notificaciones de grupos distintos
        $admin->notify(new SistemaAlertaNotification(
            titulo: 'Aviso Operativo',
            mensaje: 'Actualización completada.',
            grupoClave: 'sistema',
            grupoNombre: 'Alertas del Sistema',
            icono: 'ti-bell-ringing',
            color: 'primary',
            url: '/dashboard',
            detalles: ['Modulo' => 'Dashboard', 'Prioridad' => 'Alta']
        ));

        $admin->notify(new SistemaAlertaNotification(
            titulo: 'Alerta de Seguridad',
            mensaje: 'Se cerró una sesión remota.',
            grupoClave: 'seguridad',
            grupoNombre: 'Seguridad y Conexiones',
            icono: 'ti-shield-lock',
            color: 'warning',
            url: '/configuracion/conexiones',
            detalles: ['IP' => '127.0.0.1']
        ));

        // 1. Vista principal del Centro de Notificaciones
        $this->actingAs($admin)
            ->get(route('notificaciones.index'))
            ->assertOk()
            ->assertSee('Centro de Notificaciones')
            ->assertSee('Aviso Operativo')
            ->assertSee('Alerta de Seguridad');

        // 2. Filtro por grupo
        $this->actingAs($admin)
            ->get(route('notificaciones.index', ['grupo' => 'seguridad']))
            ->assertOk()
            ->assertSee('Alerta de Seguridad')
            ->assertDontSee('Aviso Operativo');

        // 3. Endpoint de la campana (recent)
        $recentResp = $this->actingAs($admin)
            ->getJson(route('notificaciones.recent'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        $firstId = $recentResp->json('notifications.0.id');
        $this->assertNotEmpty($firstId);

        // 4. Ver detalle marca automáticamente como leída
        $this->actingAs($admin)
            ->getJson(route('notificaciones.detalle', $firstId))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 1);

        // 5. Marcar todas como leídas
        $this->actingAs($admin)
            ->postJson(route('notificaciones.mark-all-read'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());

        // 6. Eliminar notificación individual
        $this->actingAs($admin)
            ->deleteJson(route('notificaciones.destroy', $firstId))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_count', 1);

        // 7. Vaciar bandeja
        $this->actingAs($admin)
            ->postJson(route('notificaciones.clear-all'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_configuracion_alertas_crud_grupos_y_proteccion_sistema(): void
    {
        Mail::fake();
        $admin = User::where('email', 'jose.perera74@gmail.com')->firstOrFail();

        // 1. Acceso al panel de configuración
        $this->actingAs($admin)
            ->get(route('alertas.index'))
            ->assertOk()
            ->assertSee('Configuración de Alertas')
            ->assertSee('Alertas del Sistema')
            ->assertSee('Errores Críticos');

        // 2. Crear grupo personalizado
        $createResp = $this->actingAs($admin)
            ->postJson(route('alertas.store-grupo'), [
                'nombre' => 'Alertas de Aprobación',
                'descripcion' => 'Notifica aprobaciones pendientes',
                'activo' => 1,
                'canal_sistema' => 1,
                'canal_email' => 1,
                'canal_telegram' => 0,
                'roles_sistema' => ['Develop'],
                'correos_texto' => 'externo@ejemplo.com, invalido',
                'telegram_texto' => "123456789\n-100999999",
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $grupoId = $createResp->json('grupo.id');
        $grupo = AlertaGrupo::findOrFail($grupoId);
        $this->assertSame('alertas_de_aprobacion', $grupo->clave);
        $this->assertSame(['externo@ejemplo.com'], $grupo->correos_adicionales);
        // Debe excluir IDs negativos de grupos de Telegram
        $this->assertSame(['123456789'], $grupo->telegram_destinatarios);

        // 3. Emitir prueba de grupo -> crea notificación In-App, envía Email y guarda Historial
        $this->actingAs($admin)
            ->postJson(route('alertas.test-grupo', $grupo->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(1, $admin->fresh()->unreadNotifications()->count());
        $this->assertDatabaseHas('alerta_envios_historial', [
            'alerta_grupo_clave' => 'alertas_de_aprobacion',
        ]);
        Mail::assertSent(AlertaEmailMailable::class);

        // 4. Toggle rápido de estado
        $this->actingAs($admin)
            ->postJson(route('alertas.toggle-grupo', $grupo->id))
            ->assertOk()
            ->assertJsonPath('activo', false);

        // 5. Eliminar grupo personalizado
        $this->actingAs($admin)
            ->deleteJson(route('alertas.destroy-grupo', $grupo->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        // 6. Grupo base del sistema está protegido contra eliminación
        $grupoSistema = AlertaGrupo::where('clave', 'sistema')->firstOrFail();
        $this->actingAs($admin)
            ->deleteJson(route('alertas.destroy-grupo', $grupoSistema->id))
            ->assertStatus(403);
    }

    public function test_configuracion_global_secciones_independientes_y_permisos(): void
    {
        Mail::fake();
        $admin = User::where('email', 'jose.perera74@gmail.com')->firstOrFail();

        // Guardar Telegram sin afectar correo
        $this->actingAs($admin)
            ->put(route('alertas.update-global'), [
                'section' => 'telegram',
                'telegram_activo' => 1,
                'telegram_bot_token' => '123456:TEST_TOKEN',
                'user_telegram_ids' => [
                    $admin->id => '987654321',
                ],
            ])
            ->assertRedirect();

        $ajustes = AlertaConfiguracionGlobal::getAjustes()->fresh();
        $this->assertSame('123456:TEST_TOKEN', $ajustes->telegram_bot_token);
        $this->assertTrue($ajustes->telegram_activo);
        $this->assertSame('987654321', $admin->fresh()->telegram_chat_id);

        // Guardar Correo sin borrar el token de Telegram
        $this->actingAs($admin)
            ->put(route('alertas.update-global'), [
                'section' => 'email',
                'email_activo' => 1,
                'email_remitente' => 'alertas@sistemabase.test',
                'email_nombre' => 'Sistema Base Alertas',
            ])
            ->assertRedirect();

        $ajustes = AlertaConfiguracionGlobal::getAjustes()->fresh();
        $this->assertSame('123456:TEST_TOKEN', $ajustes->telegram_bot_token);
        $this->assertSame('alertas@sistemabase.test', $ajustes->email_remitente);

        // Probar envío de correo de prueba
        $this->actingAs($admin)
            ->postJson(route('alertas.test-email'), ['email' => 'prueba@sistemabase.test'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Mail::assertSent(AlertaEmailMailable::class);

        // Usuario estándar puede ver sus notificaciones pero NO configurar alertas
        $usuario = User::factory()->create([
            'first_name' => 'Maria',
            'last_name' => 'Gomez',
            'name' => 'Maria Gomez',
            'status' => 'Activo',
        ]);
        $usuario->assignRole('Usuario');

        $this->actingAs($usuario)
            ->get(route('notificaciones.index'))
            ->assertOk();

        $this->actingAs($usuario)
            ->get(route('alertas.index'))
            ->assertStatus(403);
    }
}
