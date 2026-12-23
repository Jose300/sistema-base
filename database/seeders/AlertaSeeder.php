<?php

namespace Database\Seeders;

use App\Models\AlertaConfiguracionGlobal;
use App\Models\AlertaGrupo;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AlertaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Asegurar permisos del módulo de notificaciones
        $permisos = [
            [
                'name' => 'ver-notificaciones',
                'module' => 'Notificaciones',
                'description' => 'Acceder al centro de notificaciones personal y consultar alertas recibidas',
            ],
            [
                'name' => 'configurar-alertas',
                'module' => 'Notificaciones',
                'description' => 'Administrar grupos de alertas, canales globales (Correo y Telegram) e historial de envíos',
            ],
        ];

        foreach ($permisos as $perm) {
            Permission::updateOrCreate(
                ['name' => $perm['name'], 'guard_name' => 'web'],
                ['module' => $perm['module'], 'description' => $perm['description']]
            );
        }

        // Asignar ambos permisos a Develop y Admin
        foreach (['Develop', 'Admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo(['ver-notificaciones', 'configurar-alertas']);
            }
        }

        // Todos los roles autenticados pueden ver sus propias notificaciones
        foreach (Role::all() as $role) {
            $role->givePermissionTo('ver-notificaciones');
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Crear grupos base de alertas del sistema
        $grupos = [
            [
                'clave' => 'sistema',
                'nombre' => 'Alertas del Sistema',
                'descripcion' => 'Notificaciones generales, avisos operativos y comunicados internos del sistema.',
                'icono' => 'ti-bell-ringing',
                'color' => 'primary',
                'activo' => true,
                'canal_sistema' => true,
                'canal_email' => true,
                'canal_telegram' => true,
                'roles_sistema' => ['Develop', 'Admin'],
                'usuarios_sistema_ids' => [],
                'correos_adicionales' => [],
                'telegram_destinatarios' => [],
            ],
            [
                'clave' => 'seguridad',
                'nombre' => 'Seguridad y Conexiones',
                'descripcion' => 'Alertas relacionadas con inicios de sesión, cierre remoto de sesiones y eventos de seguridad.',
                'icono' => 'ti-shield-lock',
                'color' => 'warning',
                'activo' => true,
                'canal_sistema' => true,
                'canal_email' => true,
                'canal_telegram' => true,
                'roles_sistema' => ['Develop', 'Admin'],
                'usuarios_sistema_ids' => [],
                'correos_adicionales' => [],
                'telegram_destinatarios' => [],
            ],
            [
                'clave' => 'usuarios',
                'nombre' => 'Usuarios y Roles',
                'descripcion' => 'Notificaciones por creación, modificación o cambios de permisos en cuentas de usuario.',
                'icono' => 'ti-users',
                'color' => 'teal',
                'activo' => true,
                'canal_sistema' => true,
                'canal_email' => true,
                'canal_telegram' => false,
                'roles_sistema' => ['Develop', 'Admin'],
                'usuarios_sistema_ids' => [],
                'correos_adicionales' => [],
                'telegram_destinatarios' => [],
            ],
            [
                'clave' => 'errores',
                'nombre' => 'Errores Críticos',
                'descripcion' => 'Alertas automáticas cuando el monitor registra excepciones críticas o emergencias en el sistema.',
                'icono' => 'ti-bug',
                'color' => 'danger',
                'activo' => true,
                'canal_sistema' => true,
                'canal_email' => true,
                'canal_telegram' => true,
                'roles_sistema' => ['Develop', 'Admin'],
                'usuarios_sistema_ids' => [],
                'correos_adicionales' => [],
                'telegram_destinatarios' => [],
            ],
        ];

        foreach ($grupos as $g) {
            AlertaGrupo::updateOrCreate(
                ['clave' => $g['clave']],
                $g
            );
        }

        // 3. Crear configuración global de canales (singleton)
        AlertaConfiguracionGlobal::getAjustes();
    }
}
