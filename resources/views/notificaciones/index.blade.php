@extends('layouts.app')

@section('title', 'Centro de Notificaciones')

@section('content')
<!-- CONTENEDOR PRINCIPAL: FONDO BLANCO QUE ABARCA TODA LA PÁGINA -->
<div class="ios-notif-stage">

    <!-- Encabezado Unificado: Centro de Notificaciones -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="page-title d-flex align-items-center gap-2 m-0 fs-1 text-dark fw-bold">
                <i class="ti ti-bell-ringing text-warning fs-1"></i>
                Centro de Notificaciones
                <span id="header-unread-badge" class="badge bg-danger rounded-pill ms-1 text-white {{ $unreadCount > 0 ? '' : 'd-none' }}" style="font-size: 0.72rem; padding: 2px 8px;">
                    {{ $unreadCount }} no leídas
                </span>
            </h2>
            <div class="text-secondary small mt-1">
                Bandeja de alertas del sistema recibidas para tu perfil de usuario.
            </div>
        </div>

        <!-- Acciones en la Cabecera -->
        <div class="d-flex align-items-center gap-2">
            @if($unreadCount > 0)
            <button type="button" class="btn btn-sm btn-success fw-bold shadow-xs d-flex align-items-center gap-1" id="btn-marcar-todas-leidas">
                <i class="ti ti-checks fs-3"></i> Marcar Todas como Leídas
            </button>
            @endif

            @if($totalCount > 0)
            <button type="button" class="btn btn-sm btn-danger fw-bold shadow-xs d-flex align-items-center gap-1" id="btn-ios-clear-all" title="Limpiar todas las notificaciones">
                <i class="ti ti-trash fs-3"></i> Limpiar Todo
            </button>
            <form id="form-ios-clear-all" action="{{ route('notificaciones.clear-all') }}" method="POST" class="d-none">
                @csrf
            </form>
            @endif
        </div>
    </div>

    <!-- FRANJA DE TIPOS DE NOTIFICACIONES Y FILTROS (#E8F2FC) -->
    <div class="ios-notif-filter-strip">
        <a href="{{ route('notificaciones.index', ['filtro' => 'no_leidas']) }}"
           class="ios-filter-pill {{ empty($grupo) && $filtro === 'no_leidas' ? 'active' : '' }}" id="filter-pill-no-leidas">
            No Leídas ({{ $unreadCount }})
        </a>
        <a href="{{ route('notificaciones.index', ['filtro' => 'leidas']) }}"
           class="ios-filter-pill {{ empty($grupo) && $filtro === 'leidas' ? 'active' : '' }}" id="filter-pill-leidas">
            Leídas ({{ $readCount }})
        </a>

        @if($grupos->isNotEmpty())
        <span class="d-none d-sm-inline align-self-center px-1" style="color: #b8cde6;">|</span>

        @foreach($grupos as $g)
        @php
            $estiloG = $g->estilo_visual;
            $gCount = $grupoCounts[$g->clave] ?? 0;
        @endphp
        <a href="{{ route('notificaciones.index', ['grupo' => $g->clave]) }}"
           class="ios-filter-pill {{ $grupo === $g->clave ? 'active' : '' }} filter-pill-grupo"
           data-grupo-clave="{{ $g->clave }}"
           data-grupo-emoji="{{ $estiloG['emoji'] }}"
           data-grupo-nombre="{{ $g->nombre }}">
            {{ $estiloG['emoji'] }} {{ $g->nombre }} ({{ $gCount }})
        </a>
        @endforeach
        @endif

        <span class="d-none d-sm-inline align-self-center px-1" style="color: #b8cde6;">|</span>

        <a href="{{ route('notificaciones.index', ['filtro' => 'todas']) }}"
           class="ios-filter-pill {{ empty($grupo) && $filtro === 'todas' ? 'active' : '' }}" id="filter-pill-todas">
            Todas las Alertas ({{ $totalCount }})
        </a>

        @if(!empty($grupo) || request()->filled('filtro'))
        <a href="{{ route('notificaciones.index') }}" class="ios-filter-pill is-reset ms-auto fw-bold" title="Restablecer Filtros">
            <i class="ti ti-x me-1"></i> Restablecer
        </a>
        @endif
    </div>

    <!-- LISTADO COMPACTO DE NOTIFICACIONES -->
    <div class="notif-compact-list" id="notif-list-container">
        @forelse($notificaciones as $n)
        @php
            $data = $n->data;
            $isUnread = is_null($n->read_at);
            $grupoClave = $data['grupo_clave'] ?? 'sistema';
            $estilo = $gruposEstilos[$grupoClave] ?? \App\Models\AlertaGrupo::estiloParaClave($grupoClave, $data['icono'] ?? null, $data['color'] ?? null);
            $iconClass = $data['icono'] ?? $estilo['icon'];
        @endphp

        <div class="notif-compact-item {{ $isUnread ? 'is-unread' : 'is-read' }}" id="notif-row-{{ $n->id }}" data-id="{{ $n->id }}">
            <!-- Ícono Squircle Compacto -->
            <div class="notif-compact-icon" style="background-color: {{ $estilo['hex'] }};">
                <i class="ti {{ $iconClass }}"></i>
            </div>

            <!-- Información Central Compacta -->
            <div class="notif-compact-info">
                <div class="notif-compact-meta">
                    <span class="badge {{ $estilo['badge_lt'] }} py-0.5 px-1.5 fw-bold" style="font-size: 0.72rem;">
                        {{ $data['grupo_nombre'] ?? ($estilo['nombre'] ?? 'Notificación') }}
                    </span>
                    <span class="text-muted" style="font-size: 0.75rem;">•</span>
                    <span class="text-muted font-monospace" style="font-size: 0.76rem;" title="{{ $n->created_at->format('d/m/Y H:i') }}">
                        {{ $n->created_at->locale('es')->diffForHumans() }}
                    </span>
                    @if($isUnread)
                    <span class="badge bg-danger-lt text-danger fw-bold ms-1 badge-notif-nueva" style="font-size: 0.68rem; padding: 1px 6px;">
                        Nueva
                    </span>
                    @endif
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <span class="notif-compact-title">{{ $data['titulo'] ?? 'Alerta del Sistema' }}:</span>
                    <span class="notif-compact-msg text-secondary">{{ $data['mensaje'] ?? '' }}</span>
                </div>
            </div>

            <!-- Botones de Acción -->
            <div class="notif-compact-actions">
                <!-- Botón LEER Notificación (Abre Ventana Emergente con el Detalle) -->
                <button type="button" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 btn-leer-notif shadow-xs px-2.5 py-1 fw-semibold"
                        data-id="{{ $n->id }}"
                        title="Leer notificación y ver detalle">
                    <i class="ti ti-eye fs-3"></i>
                    <span class="d-none d-sm-inline">Leer</span>
                </button>

                @if($isUnread)
                <!-- Botón Marcar como Leída Rápido -->
                <button type="button" class="btn btn-sm btn-icon btn-outline-success btn-marcar-leida shadow-xs btn-check-{{ $n->id }}"
                        data-id="{{ $n->id }}"
                        title="Marcar como leída">
                    <i class="ti ti-check fs-3"></i>
                </button>
                @endif

                <!-- Botón Eliminar Notificación -->
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger btn-eliminar-notif shadow-xs"
                        data-id="{{ $n->id }}"
                        title="Eliminar alerta de la bandeja">
                    <i class="ti ti-trash fs-3"></i>
                </button>
            </div>
        </div>

        @empty
        <div class="ios-notif-empty py-5 text-center">
            <i class="ti ti-bell-off fs-1 d-block mb-2 opacity-40 text-secondary" style="font-size: 2.8rem !important;"></i>
            <h4 class="fw-bold text-dark mb-1 fs-3">Sin Notificaciones</h4>
            <p class="small text-secondary mb-0">No hay alertas en esta bandeja actualmente.</p>
        </div>
        @endforelse
    </div>

    <!-- Paginación -->
    @if($notificaciones->hasPages())
    <div class="pt-3 border-top mt-3 d-flex justify-content-center">
        {{ $notificaciones->links() }}
    </div>
    @endif

</div>

<!-- MODAL PARA LEER NOTIFICACIÓN Y VER DETALLE -->
<div class="modal modal-blur fade" id="modal-detalle-notificacion" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-light py-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div id="modal-notif-icon-wrap" class="notif-compact-icon" style="background-color: #206bc4; width: 38px; height: 38px;">
                        <i id="modal-notif-icon" class="ti ti-bell fs-2"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span id="modal-notif-grupo" class="badge bg-primary-lt fw-bold"></span>
                            <span id="modal-notif-fecha" class="text-muted small font-monospace"></span>
                        </div>
                        <h4 class="modal-title fw-bold text-dark mb-0" id="modal-notif-titulo">Detalle de la Notificación</h4>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4" id="modal-notif-body">
                <div class="text-center py-5" id="modal-notif-loader">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="text-muted small">Cargando detalle de la notificación...</div>
                </div>
                <div id="modal-notif-content" style="display: none;">
                    <!-- Renderizado dinámico vía JavaScript -->
                </div>
            </div>

            <div class="modal-footer bg-light py-2 border-top d-flex justify-content-between align-items-center">
                <div id="modal-notif-footer-info" class="text-muted small">
                    <i class="ti ti-check text-success me-1"></i> Notificación marcada como <b>Leída</b>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="modal-notif-action-link" class="btn btn-success fw-bold px-3 shadow-xs d-none">
                        <i class="ti ti-external-link me-1"></i> Ir al Módulo
                    </a>
                    <button type="button" class="btn btn-danger fw-bold px-3 shadow-xs" data-bs-dismiss="modal">
                        <i class="ti ti-x me-1"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let currentTotalCount = {{ (int) $totalCount }};

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    function actualizarContadores(unread) {
        const unreadInt = parseInt(unread, 10) || 0;
        const headerBadge = document.getElementById('header-unread-badge');
        if (headerBadge) {
            if (unreadInt > 0) {
                headerBadge.textContent = unreadInt + ' no leídas';
                headerBadge.classList.remove('d-none');
            } else {
                headerBadge.classList.add('d-none');
            }
        }

        const pillNoLeidas = document.getElementById('filter-pill-no-leidas');
        if (pillNoLeidas) {
            pillNoLeidas.textContent = 'No Leídas (' + unreadInt + ')';
        }

        const pillLeidas = document.getElementById('filter-pill-leidas');
        if (pillLeidas) {
            const calcRead = Math.max(0, currentTotalCount - unreadInt);
            pillLeidas.textContent = 'Leídas (' + calcRead + ')';
        }

        if (typeof window.updateGlobalNotificationBadges === 'function') {
            window.updateGlobalNotificationBadges(unreadInt);
        }
    }
    window.actualizarContadores = actualizarContadores;

    // FUNCIÓN GLOBAL PARA ABRIR VENTANA EMERGENTE Y CARGAR DETALLE DE NOTIFICACIÓN
    window.cargarDetalleNotificacion = function (id) {
        const modalEl = document.getElementById('modal-detalle-notificacion');
        const loader = document.getElementById('modal-notif-loader');
        const content = document.getElementById('modal-notif-content');
        const actionLink = document.getElementById('modal-notif-action-link');

        if (!modalEl) return;

        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        loader.style.display = 'block';
        content.style.display = 'none';
        content.innerHTML = '';
        if (actionLink) {
            actionLink.classList.add('d-none');
            actionLink.setAttribute('href', '#');
        }

        fetch("{{ url('notificaciones') }}/" + encodeURIComponent(id) + '/detalle', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(res => {
            loader.style.display = 'none';
            content.style.display = 'block';

            if (!res.success || !res.notificacion) {
                content.innerHTML = '<div class="alert alert-danger">No se pudieron cargar los datos de la notificación.</div>';
                return;
            }

            const n = res.notificacion;

            document.getElementById('modal-notif-titulo').textContent = n.titulo;
            const grupoBadge = document.getElementById('modal-notif-grupo');
            grupoBadge.className = 'badge fw-bold ' + (n.badge_class || 'bg-primary-lt text-primary');
            grupoBadge.textContent = n.grupo_nombre;
            document.getElementById('modal-notif-fecha').textContent = n.created_at + ' (' + n.created_diff + ')';

            const iconWrap = document.getElementById('modal-notif-icon-wrap');
            if (iconWrap) iconWrap.style.backgroundColor = n.hex || '#206bc4';
            const iconEl = document.getElementById('modal-notif-icon');
            if (iconEl) iconEl.className = 'ti ' + (n.icono || 'ti-bell') + ' fs-2';

            if (actionLink && n.mostrar_boton_url && n.url) {
                actionLink.setAttribute('href', n.url);
                actionLink.classList.remove('d-none');
            }

            // Actualizar estado de la fila a LEÍDA
            const row = document.getElementById('notif-row-' + id);
            if (row) {
                row.classList.remove('is-unread');
                row.classList.add('is-read');
                row.querySelector('.badge-notif-nueva')?.remove();
                row.querySelector('.btn-marcar-leida')?.remove();
            }

            if (typeof res.unread_count !== 'undefined') {
                actualizarContadores(res.unread_count);
            }

            let html = '';

            if (n.mensaje) {
                html += `
                    <div class="card border mb-3 shadow-none bg-light-subtle">
                        <div class="card-body p-3">
                            <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">Mensaje de la Alerta</div>
                            <div class="text-dark fs-4" style="line-height: 1.5;">${escapeHtml(n.mensaje)}</div>
                        </div>
                    </div>
                `;
            }

            if (n.detalles && typeof n.detalles === 'object' && Object.keys(n.detalles).length > 0) {
                html += `
                    <div class="card border mb-0 shadow-none">
                        <div class="card-header bg-light py-2 px-3 fw-bold text-dark d-flex align-items-center gap-1">
                            <i class="ti ti-list-details text-primary fs-3"></i> Detalles de la Operación
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0 align-middle">
                                <tbody>
                `;
                for (const [key, val] of Object.entries(n.detalles)) {
                    const label = key.replace(/_/g, ' ');
                    const displayVal = typeof val === 'object' && val !== null
                        ? JSON.stringify(val)
                        : val;
                    html += `
                        <tr>
                            <th class="text-muted text-capitalize py-2 px-3" style="width: 32%;">${escapeHtml(label)}</th>
                            <td class="fw-semibold text-dark py-2 px-3">${escapeHtml(displayVal)}</td>
                        </tr>
                    `;
                }
                html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
            }

            content.innerHTML = html || '<div class="text-muted small">Sin información adicional registrada.</div>';
        })
        .catch(() => {
            loader.style.display = 'none';
            content.style.display = 'block';
            content.innerHTML = '<div class="alert alert-danger">Error al conectar con el servidor para obtener los datos.</div>';
        });
    };

    // Clic en botón Leer Notificación
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-leer-notif');
        if (!btn) return;
        e.preventDefault();
        const id = btn.getAttribute('data-id');
        if (id) window.cargarDetalleNotificacion(id);
    });

    // Auto-apertura si viene ?ver=<id> en la URL
    (function () {
        const urlParams = new URLSearchParams(window.location.search);
        const verNotifId = urlParams.get('ver') || urlParams.get('notificacion_id') || urlParams.get('id');
        if (verNotifId) {
            window.cargarDetalleNotificacion(verNotifId);
            const cleanParams = new URLSearchParams();
            if (urlParams.get('filtro')) cleanParams.set('filtro', urlParams.get('filtro'));
            if (urlParams.get('grupo')) cleanParams.set('grupo', urlParams.get('grupo'));
            const queryStr = cleanParams.toString();
            const cleanUrl = window.location.pathname + (queryStr ? '?' + queryStr : '');
            window.history.replaceState({}, document.title, cleanUrl);
        }
    })();

    // Marcar individualmente como leída
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-marcar-leida');
        if (!btn) return;
        e.preventDefault();

        const id = btn.getAttribute('data-id');
        btn.disabled = true;

        fetch("{{ url('notificaciones') }}/" + encodeURIComponent(id) + '/read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ _token: csrfToken })
        })
        .then(res => res.json())
        .then(res => {
            const row = document.getElementById('notif-row-' + id);
            if (row) {
                row.classList.remove('is-unread');
                row.classList.add('is-read');
                row.querySelector('.badge-notif-nueva')?.remove();
            }
            btn.remove();
            if (typeof res.unread_count !== 'undefined') {
                actualizarContadores(res.unread_count);
            }
        })
        .catch(() => {
            btn.disabled = false;
        });
    });

    // Marcar todas como leídas
    const btnMarcarTodas = document.getElementById('btn-marcar-todas-leidas');
    if (btnMarcarTodas) {
        btnMarcarTodas.addEventListener('click', function (e) {
            e.preventDefault();
            btnMarcarTodas.disabled = true;
            btnMarcarTodas.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';

            fetch("{{ route('notificaciones.mark-all-read') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: csrfToken })
            })
            .then(res => res.json())
            .then(() => {
                document.querySelectorAll('.notif-compact-item').forEach(el => {
                    el.classList.remove('is-unread');
                    el.classList.add('is-read');
                });
                document.querySelectorAll('.badge-notif-nueva, .btn-marcar-leida').forEach(el => el.remove());
                btnMarcarTodas.remove();
                actualizarContadores(0);
                Swal.fire({
                    icon: 'success',
                    title: '¡Listo!',
                    text: 'Todas las notificaciones han sido marcadas como leídas.',
                    timer: 2000,
                    showConfirmButton: false
                });
            })
            .catch(() => {
                btnMarcarTodas.disabled = false;
                btnMarcarTodas.innerHTML = '<i class="ti ti-checks fs-3"></i> Marcar Todas como Leídas';
            });
        });
    }

    // Eliminar notificación individual con SweetAlert2
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-eliminar-notif');
        if (!btn) return;
        const id = btn.getAttribute('data-id');
        const row = document.getElementById('notif-row-' + id);

        Swal.fire({
            title: '¿Eliminar notificación?',
            text: 'Esta alerta será eliminada de tu bandeja.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '<i class="ti ti-trash me-1"></i> Sí, eliminar',
            cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
            confirmButtonColor: '#2fb344',
            cancelButtonColor: '#d63939',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch("{{ url('notificaciones') }}/" + encodeURIComponent(id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(res => {
                    if (row) {
                        row.style.transition = 'opacity 0.25s ease';
                        row.style.opacity = '0';
                        setTimeout(() => {
                            row.remove();
                            if (document.querySelectorAll('.notif-compact-item').length === 0) {
                                window.location.reload();
                            }
                        }, 250);
                    }
                    if (typeof res.total_count !== 'undefined') {
                        currentTotalCount = res.total_count;
                        const pillTodas = document.getElementById('filter-pill-todas');
                        if (pillTodas) pillTodas.textContent = 'Todas las Alertas (' + res.total_count + ')';
                    }
                    if (typeof res.unread_count !== 'undefined') {
                        actualizarContadores(res.unread_count);
                    }
                    if (res.grupo_counts) {
                        document.querySelectorAll('.filter-pill-grupo').forEach(pill => {
                            const clave = pill.getAttribute('data-grupo-clave');
                            const emoji = pill.getAttribute('data-grupo-emoji') || '🔔';
                            const nombre = pill.getAttribute('data-grupo-nombre') || clave;
                            const count = res.grupo_counts[clave] ?? 0;
                            pill.textContent = `${emoji} ${nombre} (${count})`;
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo eliminar la notificación.',
                        confirmButtonColor: '#2fb344'
                    });
                });
            }
        });
    });

    // Limpiar todas las alertas
    const btnClearAll = document.getElementById('btn-ios-clear-all');
    if (btnClearAll) {
        btnClearAll.addEventListener('click', function () {
            Swal.fire({
                title: '¿Limpiar todas las alertas?',
                text: 'Se eliminarán todas las notificaciones recibidas en tu bandeja.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<i class="ti ti-trash me-1"></i> Sí, limpiar todo',
                cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
                confirmButtonColor: '#2fb344',
                cancelButtonColor: '#d63939',
                reverseButtons: true,
                focusCancel: true
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('form-ios-clear-all')?.submit();
                }
            });
        });
    }
});
</script>
@endpush
