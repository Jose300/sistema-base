@php
    $compact = $compact ?? false;
    $unreadAlertsCount = $unreadAlertsCount ?? (auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('notifications')
        ? auth()->user()->unreadNotifications()->count()
        : 0);
@endphp

<!-- Componente de Campana de Notificaciones (Header In-App) -->
<div class="nav-item dropdown {{ $compact ? 'me-1' : 'me-2' }} app-notifications-container position-relative">
    <a href="javascript:void(0)"
       class="nav-link px-2 py-1 text-secondary cursor-pointer app-bell-btn position-relative d-inline-flex align-items-center justify-content-center rounded-2"
       aria-expanded="false"
       aria-label="Mostrar notificaciones"
       style="min-width: 38px; min-height: 38px; text-decoration: none;">
        <i class="ti ti-bell fs-2 app-bell-icon {{ $unreadAlertsCount > 0 ? 'bell-titilar-rojo text-danger' : 'text-dark' }}"></i>
        <span class="badge bg-danger text-white rounded-pill position-absolute app-bell-badge {{ $unreadAlertsCount > 0 ? '' : 'd-none' }}"
              style="top: 2px; right: 2px; font-size: 0.62rem; padding: 2px 5px; min-width: 16px; line-height: 1; font-weight: 700; box-shadow: 0 0 0 2px #fff;">
            {{ $unreadAlertsCount > 99 ? '99+' : $unreadAlertsCount }}
        </span>
    </a>

    <!-- Dropdown Compacto de Alertas No Leídas -->
    <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-end shadow-lg p-0 border app-notifications-dropdown"
         style="width: 340px; max-width: 92vw; z-index: 1055; border-radius: 10px; overflow: hidden; border-color: rgba(0,0,0,0.08) !important;">
        <div class="card border-0 mb-0 shadow-none">
            <!-- Cabecera del Dropdown -->
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3 bg-light border-bottom">
                <div class="d-flex align-items-center">
                    <i class="ti ti-bell-ringing text-primary me-2" style="font-size: 16px;"></i>
                    <span class="fw-bold text-dark m-0" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">No Leídas</span>
                    <span class="badge bg-danger text-white fw-bold app-dropdown-unread-count ms-2 {{ $unreadAlertsCount > 0 ? '' : 'd-none' }}" style="font-size: 0.62rem; padding: 2px 6px; border-radius: 12px;">
                        {{ $unreadAlertsCount > 99 ? '99+' : $unreadAlertsCount }}
                    </span>
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-success px-2 py-0.5 fw-semibold app-mark-all-read-btn {{ $unreadAlertsCount > 0 ? '' : 'd-none' }}" title="Marcar todas como leídas" style="font-size: 0.68rem;">
                        <i class="ti ti-checks me-1"></i> Marcar todas
                    </button>
                </div>
            </div>

            <!-- Listado de Notificaciones No Leídas -->
            <div class="list-group list-group-flush overflow-auto app-notifications-list" style="max-height: 360px;">
                <div class="p-3 text-center text-secondary small app-notifications-loading" style="font-size: 0.72rem;">
                    <div class="spinner-border spinner-border-sm text-primary mb-1" role="status" style="width: 14px; height: 14px;"></div>
                    <div>Cargando notificaciones...</div>
                </div>
            </div>

            <!-- Pie del Dropdown -->
            <div class="card-footer py-2 px-3 bg-light text-center border-top">
                <a href="{{ route('notificaciones.index') }}" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0 w-100 d-flex align-items-center justify-content-center gap-1" style="font-size: 0.74rem;">
                    <span>Ir al Centro de Notificaciones</span> <i class="ti ti-arrow-right" style="font-size: 12px;"></i>
                </a>
            </div>
        </div>
    </div>
</div>

@once
<style>
    .app-notifications-container .app-notifications-dropdown {
        top: 100% !important;
        bottom: auto !important;
        right: 0 !important;
        left: auto !important;
        margin-top: 8px !important;
        transform: none !important;
    }
    .notif-dropdown-card {
        cursor: pointer;
        padding: 8px 11px;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .notif-dropdown-card:hover {
        background-color: #f1f5f9 !important;
    }
    .notif-dropdown-card.is-unread-item {
        background-color: #f8fbff !important;
    }
    .notif-dropdown-card.is-unread-item:hover {
        background-color: #eaf3fe !important;
    }
    .mark-single-read-btn {
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .mark-single-read-btn:hover {
        transform: scale(1.15);
        background-color: #dcfce7 !important;
        color: #16a34a !important;
    }
    .app-notifications-list::-webkit-scrollbar {
        width: 4px;
    }
    .app-notifications-list::-webkit-scrollbar-thumb {
        background-color: rgba(0, 0, 0, 0.15);
        border-radius: 4px;
    }
</style>

<script>
    (function () {
        let lastUnreadCount = {{ (int) $unreadAlertsCount }};
        let audioCtx = null;

        const defaultVisualMap = {
            'sistema': {
                label: 'Alertas del Sistema',
                icon: 'ti-bell-ringing',
                color: '#206bc4',
                bg: '#dbeafe',
                badgeClass: 'bg-primary-lt text-primary border border-primary-subtle'
            },
            'seguridad': {
                label: 'Seguridad y Conexiones',
                icon: 'ti-shield-lock',
                color: '#d97706',
                bg: '#fef3c7',
                badgeClass: 'bg-warning-lt text-warning border border-warning-subtle'
            },
            'usuarios': {
                label: 'Usuarios y Roles',
                icon: 'ti-users',
                color: '#0ca678',
                bg: '#d1fae5',
                badgeClass: 'bg-teal-lt text-teal border border-teal-subtle'
            },
            'errores': {
                label: 'Errores Críticos',
                icon: 'ti-bug',
                color: '#d63939',
                bg: '#fee2e2',
                badgeClass: 'bg-danger-lt text-danger border border-danger-subtle'
            },
            'default': {
                label: 'Notificación',
                icon: 'ti-bell',
                color: '#6366f1',
                bg: '#ede9fe',
                badgeClass: 'bg-purple-lt text-purple border border-purple-subtle'
            }
        };

        // Sonido de alerta Web Audio API (dos tonos suaves)
        function getAudioContext() {
            if (!audioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) {
                    audioCtx = new AudioContextClass();
                }
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
            return audioCtx;
        }

        ['click', 'touchstart', 'keydown'].forEach(evt => {
            document.addEventListener(evt, () => {
                getAudioContext();
            }, { once: true, passive: true });
        });

        function playAppNotificationSound() {
            try {
                const ctx = getAudioContext();
                if (!ctx) return;
                const now = ctx.currentTime;

                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(659.25, now);
                gain1.gain.setValueAtTime(0.20, now);
                gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.22);
                osc1.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(now);
                osc1.stop(now + 0.22);

                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(880.00, now + 0.10);
                gain2.gain.setValueAtTime(0.25, now + 0.10);
                gain2.gain.exponentialRampToValueAtTime(0.0001, now + 0.65);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start(now + 0.10);
                osc2.stop(now + 0.65);
            } catch (err) {
                console.warn('Audio de alerta:', err);
            }
        }

        window.playAppNotificationSound = playAppNotificationSound;

        // Actualizador sincronizado de badges globales (Sidebar, Campanita y Dropdown)
        window.updateGlobalNotificationBadges = function (count) {
            const unread = parseInt(count, 10) || 0;
            lastUnreadCount = unread;
            const textBadge = unread > 99 ? '99+' : unread;

            // 1. Badge en el Menú Lateral (Sidebar)
            document.querySelectorAll('.app-sidebar-unread-badge').forEach(badge => {
                badge.textContent = textBadge;
                badge.classList.toggle('d-none', unread <= 0);
            });

            // 2. Badge en la Campanita (Header móvil y escritorio)
            document.querySelectorAll('.app-bell-badge').forEach(badge => {
                badge.textContent = textBadge;
                badge.classList.toggle('d-none', unread <= 0);
            });

            // 3. Icono de Campanita (animación titilar rojo)
            document.querySelectorAll('.app-bell-icon').forEach(icon => {
                if (unread > 0) {
                    icon.classList.add('bell-titilar-rojo', 'text-danger');
                    icon.classList.remove('text-dark');
                } else {
                    icon.classList.remove('bell-titilar-rojo', 'text-danger');
                    icon.classList.add('text-dark');
                }
            });

            // 4. Contador y botón "Marcar todas" en Header del Dropdown
            document.querySelectorAll('.app-dropdown-unread-count').forEach(el => {
                el.textContent = textBadge;
                el.classList.toggle('d-none', unread <= 0);
            });

            document.querySelectorAll('.app-mark-all-read-btn').forEach(btn => {
                btn.classList.toggle('d-none', unread <= 0);
            });
        };

        function getEmptyStateHtml() {
            return `
                <div class="p-3 text-center text-muted" style="font-size: 0.74rem;">
                    <i class="ti ti-bell-check text-success fs-1 d-block mb-1 opacity-75"></i>
                    <div class="fw-bold text-dark mb-1" style="font-size: 0.78rem;">¡Estás al día!</div>
                    <span class="text-secondary" style="font-size: 0.68rem;">No tienes notificaciones sin leer</span>
                </div>
            `;
        }

        function escapeHtml(text) {
            if (!text) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }

        // Petición al endpoint de notificaciones recientes (solo no leídas)
        function fetchNotifications() {
            fetch("{{ route('notificaciones.recent') }}", {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                const currentUnread = parseInt(data.unread_count, 10) || 0;

                if (lastUnreadCount !== null && currentUnread > lastUnreadCount) {
                    playAppNotificationSound();
                }

                window.updateGlobalNotificationBadges(currentUnread);
                renderNotifications(data);
            })
            .catch(err => {
                console.error('Error al cargar notificaciones:', err);
            });
        }

        window.refreshAppNotifications = fetchNotifications;

        function renderNotifications(data) {
            const items = data.notifications || [];
            const notifLists = document.querySelectorAll('.app-notifications-list');
            if (!notifLists.length) return;

            let html = '';
            if (items.length === 0) {
                html = getEmptyStateHtml();
            } else {
                items.forEach(n => {
                    const fallback = defaultVisualMap[n.grupo_clave] || defaultVisualMap.default;
                    const icon = n.icono || fallback.icon;
                    const color = n.hex || fallback.color;
                    const bg = n.soft_bg || fallback.bg;
                    const badgeClass = n.badge_class || fallback.badgeClass;
                    const tipoAlertaTitulo = escapeHtml(n.tipo_alerta || fallback.label);

                    html += `
                        <div class="border-bottom notif-dropdown-card position-relative is-unread-item d-flex align-items-center justify-content-between"
                             data-id="${escapeHtml(n.id)}"
                             role="button"
                             tabindex="0"
                             title="Ver detalle de esta alerta">
                            <div class="d-flex align-items-start gap-2 flex-grow-1 min-w-0 pe-2">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                     style="width: 28px; height: 28px; background-color: ${bg}; color: ${color}; font-size: 14px;">
                                    <i class="ti ${escapeHtml(icon)}"></i>
                                </div>

                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                        <span class="badge ${badgeClass} fw-bold text-uppercase px-1.5 py-0.5 text-truncate" style="font-size: 0.60rem; letter-spacing: 0.3px; line-height: 1.1; max-width: 155px;">
                                            ${tipoAlertaTitulo}
                                        </span>
                                        <span class="text-muted flex-shrink-0" style="font-size: 0.66rem;">${escapeHtml(n.fecha_relativa)}</span>
                                    </div>

                                    <div class="fw-semibold text-dark text-truncate mb-0.5" style="font-size: 0.75rem; line-height: 1.25;" title="${escapeHtml(n.titulo)}">
                                        ${escapeHtml(n.titulo)}
                                    </div>

                                    <div class="text-secondary text-truncate" style="font-size: 0.69rem; line-height: 1.2;" title="${escapeHtml(n.mensaje)}">
                                        ${escapeHtml(n.mensaje)}
                                    </div>
                                </div>
                            </div>

                            <button type="button"
                                    class="btn btn-sm btn-icon btn-ghost-success mark-single-read-btn flex-shrink-0 rounded-circle"
                                    data-id="${escapeHtml(n.id)}"
                                    title="Marcar como leída"
                                    style="width: 24px; height: 24px; min-width: 24px; padding: 0;">
                                <i class="ti ti-check" style="font-size: 14px;"></i>
                            </button>
                        </div>
                    `;
                });
            }

            notifLists.forEach(list => {
                list.innerHTML = html;
            });
        }

        function markAsReadSilently(id) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            fetch("{{ url('notificaciones') }}/" + encodeURIComponent(id) + '/read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: token })
            })
            .then(res => res.json())
            .then(data => {
                if (data && typeof data.unread_count !== 'undefined') {
                    window.updateGlobalNotificationBadges(data.unread_count);
                    if (typeof window.actualizarContadores === 'function') {
                        window.actualizarContadores(data.unread_count);
                    }
                }
            })
            .catch(e => console.error(e));
        }

        // 1. Marcar todas las notificaciones como leídas
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.app-mark-all-read-btn');
            if (!btn) return;

            e.preventDefault();
            e.stopPropagation();
            if (btn.disabled) return;

            const allBtns = document.querySelectorAll('.app-mark-all-read-btn');
            allBtns.forEach(b => {
                b.disabled = true;
                b.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width: 10px; height: 10px;"></span> Marcando...';
            });

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            fetch("{{ route('notificaciones.mark-all-read') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: token })
            })
            .then(res => {
                if (!res.ok) throw new Error('Error en respuesta del servidor');
                return res.json();
            })
            .then(() => {
                window.updateGlobalNotificationBadges(0);

                document.querySelectorAll('.app-notifications-list').forEach(list => {
                    list.innerHTML = getEmptyStateHtml();
                });

                allBtns.forEach(b => {
                    b.classList.add('d-none');
                    b.disabled = false;
                    b.innerHTML = '<i class="ti ti-checks me-1"></i> Marcar todas';
                });

                if (window.location.pathname.includes('/notificaciones')) {
                    document.querySelectorAll('.notif-compact-item').forEach(el => {
                        el.classList.remove('is-unread');
                        el.classList.add('is-read');
                    });
                    document.querySelectorAll('.badge-notif-nueva, .btn-marcar-leida, #btn-marcar-todas-leidas').forEach(el => el.remove());
                    if (typeof window.actualizarContadores === 'function') {
                        window.actualizarContadores(0);
                    }
                }
            })
            .catch(err => {
                console.error('Error al marcar todas como leídas:', err);
                allBtns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = '<i class="ti ti-checks me-1"></i> Marcar todas';
                });
            });
        });

        // 2. Marcar una sola notificación como leída
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.mark-single-read-btn');
            if (!btn) return;

            e.preventDefault();
            e.stopPropagation();

            const notifId = btn.getAttribute('data-id');
            if (!notifId) return;

            document.querySelectorAll(`.notif-dropdown-card[data-id="${CSS.escape(notifId)}"]`).forEach(card => {
                card.style.transition = 'all 0.2s ease';
                card.style.opacity = '0';
                card.style.transform = 'translateX(20px)';
                setTimeout(() => {
                    const list = card.closest('.app-notifications-list');
                    card.remove();
                    if (list && list.querySelectorAll('.notif-dropdown-card').length === 0) {
                        list.innerHTML = getEmptyStateHtml();
                        document.querySelectorAll('.app-mark-all-read-btn').forEach(b => b.classList.add('d-none'));
                    }
                }, 200);
            });

            markAsReadSilently(notifId);
        });

        // 3. Clic en tarjeta de notificación para ver detalle
        document.addEventListener('click', function (e) {
            const card = e.target.closest('.notif-dropdown-card');
            if (!card || e.target.closest('.mark-single-read-btn')) return;

            const notifId = card.getAttribute('data-id');
            if (!notifId) return;

            markAsReadSilently(notifId);

            const notifUrl = "{{ route('notificaciones.index') }}?ver=" + encodeURIComponent(notifId);

            document.querySelectorAll('.app-notifications-container .dropdown-menu.show').forEach(m => {
                m.classList.remove('show');
                m.closest('.app-notifications-container')?.classList.remove('show');
            });

            if (window.location.pathname.endsWith('/notificaciones') && typeof window.cargarDetalleNotificacion === 'function') {
                window.cargarDetalleNotificacion(notifId);
            } else {
                window.location.href = notifUrl;
            }
        });

        // 4. Toggle del dropdown de la campana
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.app-bell-btn');
            if (!btn) return;

            e.preventDefault();
            e.stopPropagation();

            const container = btn.closest('.app-notifications-container');
            const menu = container ? container.querySelector('.app-notifications-dropdown') : null;
            if (!menu) return;

            const isShown = menu.classList.contains('show');

            document.querySelectorAll('.app-notifications-container .dropdown-menu.show').forEach(m => {
                if (m !== menu) {
                    m.classList.remove('show');
                    m.closest('.app-notifications-container')?.classList.remove('show');
                }
            });

            if (!isShown) {
                menu.classList.add('show');
                container.classList.add('show');
                btn.setAttribute('aria-expanded', 'true');
                fetchNotifications();
            } else {
                menu.classList.remove('show');
                container.classList.remove('show');
                btn.setAttribute('aria-expanded', 'false');
            }
        });

        // 5. Cerrar dropdown al hacer clic fuera
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.app-notifications-container')) {
                document.querySelectorAll('.app-notifications-container .dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                    menu.closest('.app-notifications-container')?.classList.remove('show');
                    const btn = menu.closest('.app-notifications-container')?.querySelector('.app-bell-btn');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });
            }
        });

        // 6. Cerrar al pulsar Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.app-notifications-container .dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                    menu.closest('.app-notifications-container')?.classList.remove('show');
                    const btn = menu.closest('.app-notifications-container')?.querySelector('.app-bell-btn');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });
            }
        });

        function initAppNotifications() {
            window.updateGlobalNotificationBadges({{ (int) $unreadAlertsCount }});
            fetchNotifications();
            setInterval(fetchNotifications, 20000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAppNotifications);
        } else {
            initAppNotifications();
        }
    })();
</script>
@endonce
