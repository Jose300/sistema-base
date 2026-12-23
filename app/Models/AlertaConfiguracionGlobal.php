<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertaConfiguracionGlobal extends Model
{
    use HasFactory;

    protected $table = 'alerta_configuracion_global';

    protected $fillable = [
        'telegram_bot_token',
        'telegram_chat_id_default',
        'telegram_activo',
        'email_activo',
        'email_remitente',
        'email_nombre',
    ];

    protected $casts = [
        'telegram_activo' => 'boolean',
        'email_activo' => 'boolean',
    ];

    /**
     * Instancia singleton de ajustes globales de canales de notificación.
     */
    public static function getAjustes(): self
    {
        $appName = function_exists('setting')
            ? setting('app_name', config('app.name', 'Sistema Base'))
            : config('app.name', 'Sistema Base');

        return self::firstOrCreate(
            ['id' => 1],
            [
                'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
                'telegram_chat_id_default' => env('TELEGRAM_CHAT_ID', ''),
                'telegram_activo' => true,
                'email_activo' => true,
                'email_remitente' => config('mail.from.address', 'notificaciones@sistemabase.local'),
                'email_nombre' => config('mail.from.name', $appName),
            ]
        );
    }
}
