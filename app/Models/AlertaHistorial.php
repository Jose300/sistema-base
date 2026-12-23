<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertaHistorial extends Model
{
    use HasFactory;

    protected $table = 'alerta_envios_historial';

    protected $fillable = [
        'alerta_grupo_clave',
        'titulo',
        'mensaje',
        'canales',
        'estado',
        'detalles',
        'modelo_tipo',
        'modelo_id',
    ];

    protected $casts = [
        'canales' => 'array',
        'detalles' => 'array',
    ];

    public function grupo()
    {
        return $this->belongsTo(AlertaGrupo::class, 'alerta_grupo_clave', 'clave');
    }

    /**
     * Obtener el desglose de destinatarios por canal (con fallback dinámico si no fue guardado explícitamente).
     */
    public function getDetalleDestinatariosAttribute(): array
    {
        $detalles = $this->detalles ?? [];

        if (
            !empty($detalles['destinatarios_sistema'])
            || !empty($detalles['destinatarios_email'])
            || !empty($detalles['destinatarios_telegram'])
        ) {
            return [
                'sistema' => $detalles['destinatarios_sistema'] ?? [],
                'email' => $detalles['destinatarios_email'] ?? [],
                'telegram' => $detalles['destinatarios_telegram'] ?? [],
            ];
        }

        $grupo = $this->grupo ?? AlertaGrupo::where('clave', $this->alerta_grupo_clave)->first();
        if (!$grupo) {
            return [
                'sistema' => [],
                'email' => [],
                'telegram' => [],
            ];
        }

        $sistemaUsers = $grupo->canal_sistema
            ? $grupo->obtenerUsuariosDestinatarios()->pluck('name')->values()->toArray()
            : [];
        $emailList = $grupo->canal_email
            ? array_values($grupo->obtenerCorreosDestinatarios())
            : [];
        $telegramList = $grupo->canal_telegram
            ? array_values($grupo->obtenerTelegramDestinatarios())
            : [];

        return [
            'sistema' => $sistemaUsers,
            'email' => $emailList,
            'telegram' => $telegramList,
        ];
    }
}
