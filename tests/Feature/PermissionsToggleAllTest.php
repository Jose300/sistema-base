<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionsToggleAllTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_toggle_all_marca_y_desmarca_todos_los_permisos_de_un_rol(): void
    {
        $admin = User::where('email', 'jose.perera74@gmail.com')->firstOrFail();
        $usuarioRole = Role::where('name', 'Usuario')->firstOrFail();
        $developRole = Role::where('name', 'Develop')->firstOrFail();
        $totalPermissions = Permission::count();

        // Vista carga correctamente con el checkbox TODOS en el encabezado
        $this->actingAs($admin)
            ->get(route('permisos.index'))
            ->assertOk()
            ->assertSee('role-toggle-all')
            ->assertSee('TODOS');

        // Marcar TODOS los permisos para el rol Usuario
        $this->actingAs($admin)
            ->postJson(route('permisos.toggle-all'), [
                'role_id' => $usuarioRole->id,
                'state' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'assigned_all')
            ->assertJsonPath('all_assigned', true);

        $this->assertSame($totalPermissions, $usuarioRole->fresh()->permissions()->count());

        // Desmarcar TODOS los permisos para el rol Usuario
        $this->actingAs($admin)
            ->postJson(route('permisos.toggle-all'), [
                'role_id' => $usuarioRole->id,
                'state' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'revoked_all')
            ->assertJsonPath('all_assigned', false);

        $this->assertSame(0, $usuarioRole->fresh()->permissions()->count());

        // Develop permanece bloqueado
        $this->actingAs($admin)
            ->postJson(route('permisos.toggle-all'), [
                'role_id' => $developRole->id,
                'state' => false,
            ])
            ->assertStatus(403);
    }
}
