@php
    $compact = $compact ?? false;
@endphp

<div class="nav-item dropdown {{ $compact ? 'me-1' : 'me-3' }} app-notifications-container position-relative">
    <a href="#"
       class="nav-link px-2 py-1 d-inline-flex align-items-center justify-content-center position-relative"
       data-bs-toggle="dropdown"
       tabindex="-1"
       aria-label="Mostrar notificaciones"
       style="min-width: 38px; min-height: 38px;">
        <i class="ti ti-bell fs-2"></i>
        <span class="badge bg-red badge-notification"></span>
    </a>
    <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-end dropdown-menu-card shadow-lg p-0 border app-notifications-dropdown">
        <div class="card border-0 mb-0 shadow-none">
            <div class="card-header py-2 px-3">
                <h3 class="card-title mb-0 fs-4">Notificaciones</h3>
            </div>
            <div class="list-group list-group-flush list-group-hoverable app-notifications-list">
                <div class="list-group-item">
                    <div class="text-secondary small">No hay notificaciones nuevas.</div>
                </div>
            </div>
        </div>
    </div>
</div>
