<?php

namespace App\Http\Controllers;

use App\Models\AlertaGrupo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificacionController extends Controller
{
    /**
     * Centro general de notificaciones del usuario autenticado.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $unreadCount = $user->unreadNotifications()->count();
        $totalCount = $user->notifications()->count();
        $readCount = max(0, $totalCount - $unreadCount);

        $grupos = AlertaGrupo::orderBy('id')->get();
        $grupoCounts = $this->obtenerConteosPorGrupo($user, $grupos);

        $query = $user->notifications();

        $grupo = $request->get('grupo');
        $filtro = $request->get('filtro');

        if (!empty($grupo)) {
            $query->where('data->grupo_clave', $grupo);
            if ($filtro === 'no_leidas') {
                $query->whereNull('read_at');
            } elseif ($filtro === 'leidas') {
                $query->whereNotNull('read_at');
            }
        } else {
            if (empty($filtro)) {
                $filtro = $unreadCount > 0 ? 'no_leidas' : 'todas';
            }

            if ($filtro === 'no_leidas') {
                $query->whereNull('read_at');
            } elseif ($filtro === 'leidas') {
                $query->whereNotNull('read_at');
            }
        }

        // Priorizar siempre las no leídas y luego por fecha descendente
        $query->orderByRaw('read_at IS NULL DESC')->orderBy('created_at', 'desc');

        $notificaciones = $query->paginate(10)->withQueryString();

        $gruposEstilos = [];
        foreach ($grupos as $g) {
            $gruposEstilos[$g->clave] = array_merge($g->estilo_visual, [
                'nombre' => $g->nombre,
            ]);
        }

        return view('notificaciones.index', compact(
            'notificaciones',
            'unreadCount',
            'totalCount',
            'readCount',
            'grupos',
            'grupoCounts',
            'gruposEstilos',
            'filtro',
            'grupo'
        ));
    }

    /**
     * Endpoint API para la campana de notificaciones (Header).
     * Devuelve el conteo de no leídas y las notificaciones recientes no leídas con su tipo de alerta.
     */
    public function recent(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'notifications' => []]);
        }

        $unreadCount = $user->unreadNotifications()->count();
        $gruposMap = AlertaGrupo::all()->keyBy('clave');

        // Mostrar exclusivamente las notificaciones no leídas
        $notifications = $user->unreadNotifications()
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($n) use ($gruposMap) {
                $data = $n->data;
                $diff = Carbon::parse($n->created_at)->locale('es')->diffForHumans();

                $grupoClave = $data['grupo_clave'] ?? 'sistema';
                $grupoModel = $gruposMap->get($grupoClave);
                $estilo = $grupoModel
                    ? $grupoModel->estilo_visual
                    : AlertaGrupo::estiloParaClave($grupoClave, $data['icono'] ?? null, $data['color'] ?? null);

                $tipoAlerta = $grupoModel?->nombre ?? ($data['grupo_nombre'] ?? 'Notificación');

                return [
                    'id' => $n->id,
                    'read' => !is_null($n->read_at),
                    'tipo_alerta' => $tipoAlerta,
                    'titulo' => $data['titulo'] ?? 'Nueva Notificación',
                    'mensaje' => $data['mensaje'] ?? '',
                    'grupo_clave' => $grupoClave,
                    'grupo_nombre' => $data['grupo_nombre'] ?? $tipoAlerta,
                    'icono' => $data['icono'] ?? $estilo['icon'],
                    'color' => $data['color'] ?? $estilo['color'],
                    'hex' => $estilo['hex'],
                    'soft_bg' => $estilo['soft_bg'],
                    'badge_class' => $estilo['badge_lt'],
                    'url' => self::normalizarUrl($data['url'] ?? null),
                    'fecha_relativa' => $diff,
                    'created_at' => $n->created_at->format('d/m/Y H:i'),
                ];
            });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Normalizar cualquier URL para que sea siempre relativa en el sistema in-app
     * evitando desajustes si el sistema corre bajo localhost, IP o virtual host.
     */
    public static function normalizarUrl(?string $url): string
    {
        if (empty($url)) {
            return route('notificaciones.index', [], false);
        }

        if (preg_match('#^https?://#i', $url)) {
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            $query = parse_url($url, PHP_URL_QUERY);
            return $path . ($query ? '?' . $query : '');
        }

        return $url;
    }

    /**
     * Marcar una notificación individual como leída.
     */
    public function markAsRead(Request $request, string $id)
    {
        $user = Auth::user();
        if ($user) {
            $user->notifications()->where('id', $id)->update(['read_at' => now()]);
        }

        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('success', 'Notificación marcada como leída.');
    }

    /**
     * Marcar todas las notificaciones del usuario como leídas.
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => 'Todas las notificaciones han sido marcadas como leídas.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Todas las notificaciones han sido marcadas como leídas.');
    }

    /**
     * Eliminar una notificación.
     */
    public function destroy(Request $request, string $id)
    {
        $user = Auth::user();
        $notif = $user->notifications()->where('id', $id)->first();

        if ($notif) {
            $notif->delete();
        }

        if ($request->ajax() || $request->wantsJson()) {
            $unreadCount = $user->unreadNotifications()->count();
            $totalCount = $user->notifications()->count();
            $readCount = max(0, $totalCount - $unreadCount);
            $grupos = AlertaGrupo::orderBy('id')->get();
            $grupoCounts = $this->obtenerConteosPorGrupo($user, $grupos);

            return response()->json([
                'success' => true,
                'message' => 'Notificación eliminada.',
                'unread_count' => $unreadCount,
                'total_count' => $totalCount,
                'read_count' => $readCount,
                'grupo_counts' => $grupoCounts,
            ]);
        }

        return back()->with('success', 'Notificación eliminada correctamente.');
    }

    /**
     * Obtener el detalle completo de una notificación.
     * Marca automáticamente la notificación como leída.
     */
    public function showDetalle(Request $request, string $id)
    {
        $user = Auth::user();
        $notif = $user->notifications()->where('id', $id)->first();

        if (!$notif) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada.',
            ], 404);
        }

        // Marcar como leída automáticamente al abrir el detalle si aún no lo está
        if (is_null($notif->read_at)) {
            $notif->markAsRead();
        }

        $data = $notif->data;
        $detalles = $data['detalles'] ?? [];
        $grupoClave = $data['grupo_clave'] ?? 'sistema';
        $grupoModel = AlertaGrupo::where('clave', $grupoClave)->first();
        $estilo = $grupoModel
            ? $grupoModel->estilo_visual
            : AlertaGrupo::estiloParaClave($grupoClave, $data['icono'] ?? null, $data['color'] ?? null);

        $urlNormalizada = self::normalizarUrl($data['url'] ?? null);
        $rutaNotif = route('notificaciones.index', [], false);

        return response()->json([
            'success' => true,
            'notificacion' => [
                'id' => $notif->id,
                'titulo' => $data['titulo'] ?? 'Notificación del Sistema',
                'mensaje' => $data['mensaje'] ?? '',
                'grupo_clave' => $grupoClave,
                'grupo_nombre' => $data['grupo_nombre'] ?? ($grupoModel?->nombre ?? 'Notificación'),
                'icono' => $data['icono'] ?? $estilo['icon'],
                'color' => $data['color'] ?? $estilo['color'],
                'hex' => $estilo['hex'],
                'badge_class' => $estilo['badge_lt'],
                'url' => $urlNormalizada,
                'mostrar_boton_url' => !empty($data['url']) && $urlNormalizada !== $rutaNotif,
                'created_at' => $notif->created_at->format('d/m/Y h:i A'),
                'created_diff' => $notif->created_at->locale('es')->diffForHumans(),
                'detalles' => is_array($detalles) ? $detalles : [],
            ],
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Limpiar / Eliminar todas las notificaciones de la bandeja.
     */
    public function clearAll(Request $request)
    {
        $user = Auth::user();
        $user->notifications()->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Todas las notificaciones han sido eliminadas.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Bandeja de notificaciones vaciada correctamente.');
    }

    /**
     * Contar notificaciones agrupadas por clave de forma agnóstica del motor de BD (MySQL, MariaDB, SQLite).
     */
    protected function obtenerConteosPorGrupo($user, $grupos): array
    {
        $counts = [];
        foreach ($grupos as $g) {
            $counts[$g->clave] = 0;
        }

        $user->notifications()
            ->reorder()
            ->select('id', 'data')
            ->cursor()
            ->each(function ($notif) use (&$counts) {
                $clave = $notif->data['grupo_clave'] ?? 'sistema';
                $counts[$clave] = ($counts[$clave] ?? 0) + 1;
            });

        return $counts;
    }
}
