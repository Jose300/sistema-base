<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class AlertaGrupo extends Model
{
    use HasFactory, Auditable;

    protected $table = 'alerta_grupos';

    protected $fillable = [
        'clave',
        'nombre',
        'descripcion',
        'icono',
        'color',
        'activo',
        'canal_sistema',
        'canal_email',
        'canal_telegram',
        'roles_sistema',
        'usuarios_sistema_ids',
        'correos_adicionales',
        'telegram_destinatarios',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'canal_sistema' => 'boolean',
        'canal_email' => 'boolean',
        'canal_telegram' => 'boolean',
        'roles_sistema' => 'array',
        'usuarios_sistema_ids' => 'array',
        'correos_adicionales' => 'array',
        'telegram_destinatarios' => 'array',
    ];

    /**
     * Claves de grupos base del sistema protegidos contra eliminación y cambio de nombre/clave.
     */
    public const CLAVES_SISTEMA = [
        'sistema',
        'seguridad',
        'usuarios',
        'errores',
    ];

    /**
     * Determina si este grupo es uno de los grupos base del sistema.
     */
    public function esSistema(): bool
    {
        return in_array($this->clave, self::CLAVES_SISTEMA, true);
    }

    /**
     * Devuelve la configuración visual (icono, colores y clases badge) para el grupo.
     */
    public function getEstiloVisualAttribute(): array
    {
        return self::estiloParaClave($this->clave, $this->icono, $this->color);
    }

    /**
     * Mapa de estilos consistentes por clave de grupo.
     */
    public static function estiloParaClave(string $clave, ?string $icono = null, ?string $color = null): array
    {
        $defaults = match ($clave) {
            'sistema' => [
                'icon' => 'ti-bell-ringing',
                'hex' => '#206bc4',
                'soft_bg' => '#dbeafe',
                'bg_lt' => 'primary-lt',
                'color' => 'primary',
                'badge_solid' => 'bg-primary text-white',
                'badge_lt' => 'bg-primary-lt text-primary border border-primary-subtle',
                'emoji' => '🔔',
            ],
            'seguridad' => [
                'icon' => 'ti-shield-lock',
                'hex' => '#d97706',
                'soft_bg' => '#fef3c7',
                'bg_lt' => 'warning-lt',
                'color' => 'warning',
                'badge_solid' => 'bg-warning text-dark',
                'badge_lt' => 'bg-warning-lt text-warning border border-warning-subtle',
                'emoji' => '🛡️',
            ],
            'usuarios' => [
                'icon' => 'ti-users',
                'hex' => '#0ca678',
                'soft_bg' => '#d1fae5',
                'bg_lt' => 'teal-lt',
                'color' => 'teal',
                'badge_solid' => 'bg-teal text-white',
                'badge_lt' => 'bg-teal-lt text-teal border border-teal-subtle',
                'emoji' => '👥',
            ],
            'errores' => [
                'icon' => 'ti-bug',
                'hex' => '#d63939',
                'soft_bg' => '#fee2e2',
                'bg_lt' => 'danger-lt',
                'color' => 'danger',
                'badge_solid' => 'bg-danger text-white',
                'badge_lt' => 'bg-danger-lt text-danger border border-danger-subtle',
                'emoji' => '🚨',
            ],
            default => [
                'icon' => $icono ?: 'ti-bell-ringing',
                'hex' => '#6366f1',
                'soft_bg' => '#ede9fe',
                'bg_lt' => 'purple-lt',
                'color' => $color ?: 'purple',
                'badge_solid' => 'bg-purple text-white',
                'badge_lt' => 'bg-purple-lt text-purple border border-purple-subtle',
                'emoji' => '📌',
            ],
        };

        if (!empty($icono)) {
            $defaults['icon'] = $icono;
        }

        return $defaults;
    }

    /**
     * Obtiene la lista unificada de modelos User destinatarios del sistema.
     * Combina usuarios que tienen los roles seleccionados + usuarios seleccionados individualmente + usuarios extra.
     */
    public function obtenerUsuariosDestinatarios(array $usuariosExtra = []): Collection
    {
        $userIds = collect($this->usuarios_sistema_ids ?? []);

        if (!empty($this->roles_sistema)) {
            $roles = (array) $this->roles_sistema;
            $usersWithRoles = User::where('status', 'Activo')
                ->whereHas('roles', function ($rq) use ($roles) {
                    $rq->whereIn('name', $roles);
                })
                ->pluck('id');
            $userIds = $userIds->merge($usersWithRoles);
        }

        foreach ($usuariosExtra as $extra) {
            if ($extra instanceof User && $extra->status === 'Activo') {
                $userIds->push($extra->id);
            } elseif (is_numeric($extra)) {
                $userIds->push((int) $extra);
            }
        }

        $userIds = $userIds->filter()->unique();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::whereIn('id', $userIds)
            ->where('status', 'Activo')
            ->get();
    }

    /**
     * Obtiene todos los correos electrónicos destino para este grupo.
     */
    public function obtenerCorreosDestinatarios(array $usuariosExtra = []): array
    {
        $usuarios = $this->obtenerUsuariosDestinatarios($usuariosExtra);
        $emails = $usuarios->pluck('email')->filter()->values()->all();

        if (!empty($this->correos_adicionales)) {
            $adicionales = array_map('trim', (array) $this->correos_adicionales);
            $emails = array_merge($emails, $adicionales);
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($e) => strtolower(trim((string) $e)), $emails),
            fn ($e) => !empty($e) && filter_var($e, FILTER_VALIDATE_EMAIL)
        )));
    }

    /**
     * Obtiene las cuentas personales de Telegram (Chat IDs individuales) de cada usuario involucrado.
     * Excluye IDs negativos de grupos (-100...).
     */
    public function obtenerTelegramDestinatarios(array $usuariosExtra = []): array
    {
        $usuarios = $this->obtenerUsuariosDestinatarios($usuariosExtra);
        $destinatarios = $usuarios->pluck('telegram_chat_id')
            ->filter(fn ($id) => !empty(trim((string) $id)))
            ->map(fn ($id) => trim((string) $id));

        if (!empty($this->telegram_destinatarios)) {
            foreach ((array) $this->telegram_destinatarios as $tg) {
                $tg = trim((string) $tg);
                if (!empty($tg) && !str_starts_with($tg, '-')) {
                    $destinatarios->push($tg);
                }
            }
        }

        return $destinatarios
            ->filter(fn ($id) => !empty($id) && !str_starts_with($id, '-'))
            ->unique()
            ->values()
            ->all();
    }
}
