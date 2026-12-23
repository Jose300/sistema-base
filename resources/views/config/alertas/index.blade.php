@extends('layouts.app')

@section('title', 'Configuración de Alertas & Notificaciones')

@section('content')
@php
    $activeTab = request()->get('tab', 'grupos');
@endphp

<div class="page-header d-print-none mb-3">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md">
                <h2 class="page-title d-flex align-items-center gap-2">
                    <i class="ti ti-bell-ringing text-primary fs-1"></i>
                    Configuración de Alertas &amp; Notificaciones
                </h2>
                <div class="text-secondary mt-1">
                    Administra los grupos de alerta del sistema, sus canales de salida (Campana In-App, Correo y Telegram) y destinatarios autorizados.
                </div>
            </div>
            <div class="col-12 col-md-auto ms-auto d-flex flex-wrap gap-2">
                <a href="{{ route('notificaciones.index') }}" class="btn btn-outline-primary d-flex align-items-center gap-1 shadow-xs fw-bold">
                    <i class="ti ti-bell fs-3"></i>
                    Ir al Centro de Notificaciones
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl">

        <!-- Tabs de Navegación -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom p-0">
                <ul class="nav nav-tabs card-header-tabs m-0 px-3" data-bs-toggle="tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a href="#tab-grupos" class="nav-link {{ $activeTab === 'grupos' ? 'active' : '' }} fw-bold py-3" data-bs-toggle="tab" aria-selected="{{ $activeTab === 'grupos' ? 'true' : 'false' }}" role="tab">
                            <i class="ti ti-bell-cog me-1.5 text-primary fs-3"></i> Grupos de Alertas (<span id="tab-count-grupos">{{ $grupos->count() }}</span>)
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="#tab-canales" class="nav-link {{ $activeTab === 'canales' ? 'active' : '' }} fw-bold py-3" data-bs-toggle="tab" aria-selected="{{ $activeTab === 'canales' ? 'true' : 'false' }}" role="tab">
                            <i class="ti ti-send me-1.5 text-azure fs-3"></i> Canales Globales (Telegram &amp; Correo)
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="#tab-historial" class="nav-link {{ $activeTab === 'historial' ? 'active' : '' }} fw-bold py-3" data-bs-toggle="tab" aria-selected="{{ $activeTab === 'historial' ? 'true' : 'false' }}" role="tab">
                            <i class="ti ti-history me-1.5 text-secondary fs-3"></i> Historial de Envíos
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-3 p-md-4">
                <div class="tab-content">

                    <!-- ======================================================== -->
                    <!-- TAB 1: LISTADO DE GRUPOS DE ALERTAS -->
                    <!-- ======================================================== -->
                    <div class="tab-pane {{ $activeTab === 'grupos' ? 'active show' : '' }}" id="tab-grupos" role="tabpanel">

                        <!-- Barra Superior con Botón de Creación -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 p-3 bg-light rounded-3 border">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-md rounded-3 bg-primary-lt text-primary fw-bold shadow-xs">
                                    <i class="ti ti-list-details fs-2"></i>
                                </span>
                                <div>
                                    <h3 class="fw-bold m-0 text-dark fs-3">Listado de Grupos de Alertas</h3>
                                    <div class="text-secondary small">
                                        Personaliza los canales de salida (Campana In-App, Correo y Telegram) y los destinatarios de cada alerta.
                                    </div>
                                </div>
                            </div>
                            <div>
                                <button type="button" class="btn btn-success fw-bold d-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modal-nuevo-grupo">
                                    <i class="ti ti-plus fs-2"></i> Nuevo Grupo de Alerta
                                </button>
                            </div>
                        </div>

                        <!-- Tabla / Listado de Grupos de Alertas -->
                        <div class="card border shadow-xs mb-4">
                            <div class="table-responsive">
                                <table class="table table-vcenter card-table table-hover align-middle">
                                    <thead>
                                        <tr class="text-uppercase text-secondary bg-light" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                            <th style="min-width: 220px;">Grupo / Evento</th>
                                            <th style="min-width: 200px;">Descripción Operativa</th>
                                            <th style="min-width: 210px;">Canales Activos</th>
                                            <th style="min-width: 190px;">Destinatarios</th>
                                            <th class="text-center" style="width: 100px;">Estado</th>
                                            <th class="text-end" style="width: 195px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-grupos-body">
                                        @forelse($grupos as $grupo)
                                        @php
                                            $isSistema = $grupo->esSistema();
                                            $estilo = $grupo->estilo_visual;
                                        @endphp
                                        <tr id="fila-grupo-{{ $grupo->id }}">
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="avatar avatar-sm rounded-circle bg-{{ $estilo['bg_lt'] }} text-{{ $estilo['color'] }} fw-bold flex-shrink-0">
                                                        <i class="ti {{ $estilo['icon'] }} fs-3"></i>
                                                    </span>
                                                    <div>
                                                        <div class="fw-bold text-dark fs-4 d-flex align-items-center flex-wrap gap-1">
                                                            {{ $grupo->nombre }}
                                                            @if($isSistema)
                                                                <span class="badge bg-blue-lt text-blue" title="Grupo base del sistema protegido">
                                                                    <i class="ti ti-lock" style="font-size: 0.7rem;"></i> Sistema
                                                                </span>
                                                            @else
                                                                <span class="badge bg-purple-lt text-purple" title="Grupo creado por el usuario">
                                                                    <i class="ti ti-sparkles" style="font-size: 0.7rem;"></i> Personalizado
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <span class="badge {{ $estilo['badge_solid'] }} font-monospace text-uppercase fw-bold" style="font-size: 0.65rem;">
                                                            {{ $grupo->clave }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-secondary small d-block" style="max-width: 280px; line-height: 1.3;">
                                                    {{ $grupo->descripcion ?: 'Alerta automática emitida por eventos del sistema.' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <span class="badge {{ $grupo->canal_sistema ? 'bg-primary-lt text-primary fw-bold' : 'bg-secondary-lt opacity-40' }}" title="Notificaciones en barra superior">
                                                        <i class="ti ti-device-desktop me-1"></i> Sistema {{ $grupo->canal_sistema ? '✓' : '✗' }}
                                                    </span>
                                                    <span class="badge {{ $grupo->canal_email ? 'bg-indigo-lt text-indigo fw-bold' : 'bg-secondary-lt opacity-40' }}" title="Correo electrónico HTML">
                                                        <i class="ti ti-mail me-1"></i> Correo {{ $grupo->canal_email ? '✓' : '✗' }}
                                                    </span>
                                                    <span class="badge {{ $grupo->canal_telegram ? 'bg-azure-lt text-azure fw-bold' : 'bg-secondary-lt opacity-40' }}" title="Bot de Telegram">
                                                        <i class="ti ti-brand-telegram me-1"></i> Telegram {{ $grupo->canal_telegram ? '✓' : '✗' }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small">
                                                    @if(!empty($grupo->roles_sistema))
                                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                                            @foreach($grupo->roles_sistema as $rol)
                                                                <span class="badge bg-light text-dark border">{{ $rol }}</span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted fst-italic d-block mb-1">Sin roles asignados</span>
                                                    @endif

                                                    @if(!empty($grupo->usuarios_sistema_ids))
                                                        <span class="badge bg-green-lt text-green fw-semibold" style="font-size: 0.68rem;">
                                                            <i class="ti ti-user-check me-1"></i> +{{ count($grupo->usuarios_sistema_ids) }} usuario(s) específico(s)
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="form-check form-switch d-inline-block m-0" title="Activar/Desactivar Alerta">
                                                    <input class="form-check-input switch-toggle-grupo cursor-pointer" type="checkbox" role="switch"
                                                           data-url="{{ route('alertas.toggle-grupo', $grupo->id) }}"
                                                           {{ $grupo->activo ? 'checked' : '' }} style="transform: scale(1.15);">
                                                </div>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button" class="btn btn-outline-success btn-sm btn-icon shadow-xs btn-test-grupo"
                                                            data-name="{{ $grupo->nombre }}"
                                                            data-url="{{ route('alertas.test-grupo', $grupo->id) }}"
                                                            title="Emitir alerta de prueba para este grupo">
                                                        <i class="ti ti-send"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary btn-sm fw-bold shadow-xs d-flex align-items-center gap-1"
                                                            data-bs-toggle="modal" data-bs-target="#modal-grupo-{{ $grupo->id }}" title="Configurar Canales y Destinatarios">
                                                        <i class="ti ti-settings fs-3"></i> Configurar
                                                    </button>
                                                    @if(!$isSistema)
                                                    <button type="button" class="btn btn-outline-danger btn-sm btn-icon shadow-xs btn-delete-grupo"
                                                            data-id="{{ $grupo->id }}" data-name="{{ $grupo->nombre }}" data-url="{{ route('alertas.destroy-grupo', $grupo->id) }}" title="Eliminar Alerta">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                <i class="ti ti-bell-off fs-1 d-block mb-2 opacity-40"></i>
                                                No hay grupos de alertas registrados en el sistema.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ======================================================== -->
                        <!-- MODALES DE CONFIGURACIÓN POR CADA GRUPO -->
                        <!-- ======================================================== -->
                        @foreach($grupos as $grupo)
                        @php
                            $isSistema = $grupo->esSistema();
                            $estilo = $grupo->estilo_visual;
                        @endphp
                        <div class="modal modal-blur fade" id="modal-grupo-{{ $grupo->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                                <div class="modal-content shadow-lg border-0 rounded-3">
                                    <form action="{{ route('alertas.update-grupo', $grupo->id) }}" method="POST" class="form-update-grupo">
                                        @csrf
                                        @method('PUT')

                                        <!-- Encabezado del Modal -->
                                        <div class="modal-header bg-light py-3 px-3 border-bottom">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar avatar-md rounded-circle bg-{{ $estilo['bg_lt'] }} text-{{ $estilo['color'] }} fw-bold shadow-xs">
                                                    <i class="ti {{ $estilo['icon'] }} fs-2"></i>
                                                </span>
                                                <div>
                                                    <h3 class="modal-title fw-bold m-0 fs-2 text-dark">Configurar Alerta: {{ $grupo->nombre }}</h3>
                                                    <span class="text-secondary small">Personaliza canales activos de emisión y perfiles destinatarios</span>
                                                </div>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>

                                        <div class="modal-body p-3 p-md-4">

                                            <!-- Tarjeta de Estado Activo/Inactivo -->
                                            <div class="card p-3 mb-3 border rounded-3 bg-light">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="avatar avatar-sm rounded-circle {{ $grupo->activo ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                                                            <i class="ti {{ $grupo->activo ? 'ti-check' : 'ti-power' }} fs-3"></i>
                                                        </span>
                                                        <div>
                                                            <span class="fw-bold small d-block text-dark fs-4">Estado del Grupo de Alertas</span>
                                                            <span class="text-secondary" style="font-size: 0.75rem;">
                                                                {{ $grupo->activo ? 'Alerta HABILITADA: Se emitirá automáticamente a través de los canales activos.' : 'Alerta DESHABILITADA: No se enviará ninguna notificación ante este evento.' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input cursor-pointer" type="checkbox" name="activo" value="1" id="activo-{{ $grupo->id }}" {{ $grupo->activo ? 'checked' : '' }} style="transform: scale(1.2);">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Datos Básicos -->
                                            <div class="row g-2 mb-3">
                                                <div class="col-12 col-md-7">
                                                    <label class="form-label small fw-bold d-flex align-items-center justify-content-between mb-1">
                                                        <span>Nombre del Grupo de Alerta</span>
                                                        @if($isSistema)
                                                            <span class="badge bg-blue-lt text-blue py-0.5 px-1.5" style="font-size: 0.65rem;">
                                                                <i class="ti ti-lock me-1"></i> Protegido
                                                            </span>
                                                        @endif
                                                    </label>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-light text-muted border-end-0">
                                                            <i class="ti {{ $isSistema ? 'ti-lock' : 'ti-bell' }}"></i>
                                                        </span>
                                                        @if($isSistema)
                                                            <input type="text" class="form-control form-control-sm bg-light border-start-0 text-dark fw-bold"
                                                                   value="{{ $grupo->nombre }}" readonly title="El nombre de este grupo base está protegido">
                                                        @else
                                                            <input type="text" name="nombre" class="form-control form-control-sm border-start-0 fw-bold"
                                                                   value="{{ $grupo->nombre }}" required placeholder="Ej: Notificación de Operaciones">
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-5">
                                                    <label class="form-label small fw-bold mb-1">Identificador de Clave</label>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-light font-monospace text-muted">#</span>
                                                        <input type="text" class="form-control form-control-sm bg-light font-monospace text-muted" value="{{ $grupo->clave }}" readonly>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label small fw-bold mb-1">Descripción Operativa</label>
                                                    <input type="text" name="descripcion" class="form-control form-control-sm" value="{{ $grupo->descripcion }}" placeholder="Describe qué evento dispara esta notificación">
                                                </div>
                                            </div>

                                            <!-- Canales de Notificación -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-dark small mb-2 d-flex align-items-center gap-1">
                                                    <i class="ti ti-broadcast text-primary fs-3"></i> Canales de Salida Habilitados para esta Alerta:
                                                </label>
                                                <div class="row g-2">
                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card {{ $grupo->canal_sistema ? 'is-selected' : '' }} p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-primary-lt text-primary">
                                                                        <i class="ti ti-device-desktop"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Campana In-App</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_sistema" value="1" id="cs-{{ $grupo->id }}" {{ $grupo->canal_sistema ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Notificación en tiempo real en la barra superior del sistema.
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card {{ $grupo->canal_email ? 'is-selected' : '' }} p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-indigo-lt text-indigo">
                                                                        <i class="ti ti-mail"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Correo Electrónico</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_email" value="1" id="ce-{{ $grupo->id }}" {{ $grupo->canal_email ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Envío de reporte formateado en HTML a los correos registrados.
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card {{ $grupo->canal_telegram ? 'is-selected' : '' }} p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-azure-lt text-azure">
                                                                        <i class="ti ti-brand-telegram"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Bot de Telegram</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_telegram" value="1" id="ct-{{ $grupo->id }}" {{ $grupo->canal_telegram ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Envío directo a las cuentas personales de Telegram de cada involucrado.
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Perfiles / Roles Destinatarios -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small text-dark mb-1 d-flex align-items-center gap-1">
                                                    <i class="ti ti-shield-check text-blue fs-3"></i> Perfiles / Roles Destinatarios
                                                </label>
                                                <p class="text-secondary small mb-2" style="font-size: 0.75rem;">
                                                    Todos los usuarios activos pertenecientes a estos roles recibirán la alerta en el sistema y a su correo:
                                                </p>
                                                <div class="row g-2">
                                                    @foreach($roles as $role)
                                                    @php
                                                        $roleChecked = in_array($role->name, $grupo->roles_sistema ?? []);
                                                    @endphp
                                                    <div class="col-6 col-md-4">
                                                        <label class="role-selector-card p-2 rounded-2 border d-flex align-items-center justify-content-between cursor-pointer {{ $roleChecked ? 'is-selected border-primary bg-primary-lt' : 'bg-white' }}" for="role-{{ $grupo->id }}-{{ $role->id }}">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="ti ti-user-shield text-blue fs-3"></i>
                                                                <span class="fw-semibold small text-dark">{{ $role->name }}</span>
                                                            </div>
                                                            <input type="checkbox" name="roles_sistema[]" value="{{ $role->name }}" id="role-{{ $grupo->id }}-{{ $role->id }}" class="form-check-input role-checkbox m-0" {{ $roleChecked ? 'checked' : '' }}>
                                                        </label>
                                                    </div>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Usuarios Específicos del Sistema (Buscable) -->
                                            <div class="mb-3 user-checklist-wrapper">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="form-label fw-bold small text-dark m-0">
                                                        <i class="ti ti-users text-primary me-1"></i> Usuarios Específicos Adicionales
                                                    </label>
                                                    <input type="text" class="form-control form-control-sm user-checklist-search" placeholder="Filtrar usuarios..." style="max-width: 210px;">
                                                </div>
                                                <div class="border rounded-2 bg-light p-2" style="max-height: 155px; overflow-y: auto;">
                                                    @foreach($usuarios as $usr)
                                                    @php $usrChecked = in_array($usr->id, $grupo->usuarios_sistema_ids ?? []); @endphp
                                                    <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-2 rounded user-checklist-item cursor-pointer {{ $usrChecked ? 'bg-white border' : '' }}">
                                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                                            <input type="checkbox" name="usuarios_sistema_ids[]" value="{{ $usr->id }}" class="form-check-input m-0" {{ $usrChecked ? 'checked' : '' }}>
                                                            <span class="small fw-semibold text-dark text-truncate">{{ $usr->name }}</span>
                                                            <span class="text-muted small text-truncate d-none d-sm-inline">({{ $usr->email }})</span>
                                                        </div>
                                                        <span class="badge bg-blue-lt flex-shrink-0" style="font-size: 0.65rem;">{{ $usr->getRoleNames()->first() ?? 'Sin Rol' }}</span>
                                                    </label>
                                                    @endforeach
                                                </div>
                                                <span class="form-hint small">Si requieres notificar a un usuario en particular sin asignar todo su rol.</span>
                                            </div>

                                            <!-- Destinatarios Externos -->
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label fw-bold small text-dark mb-1">
                                                        <i class="ti ti-mail-forward text-indigo me-1"></i> Correos Externos Adicionales
                                                    </label>
                                                    <textarea name="correos_texto" rows="2" class="form-control form-control-sm" placeholder="ejemplo@empresa.com, gerencia@empresa.com">{{ implode("\n", $grupo->correos_adicionales ?? []) }}</textarea>
                                                    <span class="form-hint small">Correos fuera del sistema (separados por coma o salto de línea).</span>
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label fw-bold small text-dark mb-1">
                                                        <i class="ti ti-brand-telegram text-azure me-1"></i> Cuentas Personales de Telegram Adicionales
                                                    </label>
                                                    <textarea name="telegram_texto" rows="2" class="form-control form-control-sm font-monospace" placeholder="Ej: 123456789, 987654321">{{ implode("\n", $grupo->telegram_destinatarios ?? []) }}</textarea>
                                                    <span class="form-hint small">Chat IDs personales adicionales (no IDs negativos de grupos).</span>
                                                </div>
                                            </div>

                                        </div>

                                        <!-- Botones del Modal: CANCELAR (Rojo) y GUARDAR CAMBIOS (Verde) -->
                                        <div class="modal-footer bg-light py-2 px-3 gap-2">
                                            <button type="button" class="btn btn-danger fw-bold px-3 py-1.5 shadow-xs" style="font-size: 13px;" data-bs-dismiss="modal">
                                                <i class="ti ti-x me-1 fs-3"></i> CANCELAR
                                            </button>
                                            <button type="submit" class="btn btn-success fw-bold px-3 py-1.5 shadow-xs" style="font-size: 13px;">
                                                <i class="ti ti-device-floppy me-1 fs-3"></i> GUARDAR CAMBIOS
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endforeach

                        <!-- ======================================================== -->
                        <!-- MODAL: CREAR NUEVO GRUPO DE ALERTA -->
                        <!-- ======================================================== -->
                        <div class="modal modal-blur fade" id="modal-nuevo-grupo" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                                <div class="modal-content shadow-lg border-0 rounded-3">
                                    <form action="{{ route('alertas.store-grupo') }}" method="POST" id="form-nuevo-grupo">
                                        @csrf

                                        <div class="modal-header bg-light py-3 px-3 border-bottom">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar avatar-md rounded-circle bg-success-lt text-success fw-bold shadow-xs">
                                                    <i class="ti ti-plus fs-2"></i>
                                                </span>
                                                <div>
                                                    <h3 class="modal-title fw-bold m-0 fs-2 text-dark">Crear Nuevo Grupo de Alerta</h3>
                                                    <span class="text-secondary small">Define un nuevo tipo de notificación y configura qué canales utilizará</span>
                                                </div>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>

                                        <div class="modal-body p-3 p-md-4">

                                            <!-- Estado Inicial -->
                                            <div class="card p-3 mb-3 border rounded-3 bg-light">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="avatar avatar-sm rounded-circle bg-success text-white">
                                                            <i class="ti ti-check fs-3"></i>
                                                        </span>
                                                        <div>
                                                            <span class="fw-bold small d-block text-dark fs-4">Estado Inicial de la Alerta</span>
                                                            <span class="text-secondary" style="font-size: 0.75rem;">
                                                                La alerta iniciará activa para despachar notificaciones una vez guardada.
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input cursor-pointer" type="checkbox" name="activo" value="1" checked style="transform: scale(1.2);">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Datos Básicos -->
                                            <div class="row g-2 mb-3">
                                                <div class="col-12 col-md-7">
                                                    <label class="form-label required small fw-bold mb-1">Nombre del Grupo de Alerta</label>
                                                    <input type="text" name="nombre" class="form-control form-control-sm fw-bold" required placeholder="Ej: Alertas de Aprobación">
                                                </div>
                                                <div class="col-12 col-md-5">
                                                    <label class="form-label small fw-bold mb-1">Clave Identificadora <span class="text-muted fw-normal">(Opcional)</span></label>
                                                    <input type="text" name="clave" class="form-control form-control-sm font-monospace" placeholder="Ej: aprobaciones">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-bold mb-1">Descripción Operativa</label>
                                                    <input type="text" name="descripcion" class="form-control form-control-sm" placeholder="Describe cuándo se emitirá esta notificación">
                                                </div>
                                            </div>

                                            <!-- Canales de Salida -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-dark small mb-2 d-flex align-items-center gap-1">
                                                    <i class="ti ti-broadcast text-primary fs-3"></i> Canales de Salida Habilitados:
                                                </label>
                                                <div class="row g-2">
                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card is-selected p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-primary-lt text-primary">
                                                                        <i class="ti ti-device-desktop"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Campana In-App</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_sistema" value="1" checked>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Notificación en tiempo real en la barra superior.
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card is-selected p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-indigo-lt text-indigo">
                                                                        <i class="ti ti-mail"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Correo Electrónico</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_email" value="1" checked>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Envío de reporte formateado en HTML por correo.
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12 col-md-4">
                                                        <div class="channel-card is-selected p-2.5 rounded-3 border bg-white h-100 cursor-pointer">
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="avatar avatar-xs rounded-circle bg-azure-lt text-azure">
                                                                        <i class="ti ti-brand-telegram"></i>
                                                                    </span>
                                                                    <span class="fw-bold small text-dark">Bot de Telegram</span>
                                                                </div>
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input channel-switch" type="checkbox" name="canal_telegram" value="1" checked>
                                                                </div>
                                                            </div>
                                                            <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.25;">
                                                                Envío directo a las cuentas personales de Telegram.
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Perfiles / Roles Destinatarios -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small text-dark mb-1 d-flex align-items-center gap-1">
                                                    <i class="ti ti-shield-check text-blue fs-3"></i> Perfiles / Roles Destinatarios
                                                </label>
                                                <p class="text-secondary small mb-2" style="font-size: 0.75rem;">
                                                    Selecciona qué roles del sistema recibirán este tipo de alerta:
                                                </p>
                                                <div class="row g-2">
                                                    @foreach($roles as $role)
                                                    <div class="col-6 col-md-4">
                                                        <label class="role-selector-card p-2 rounded-2 border d-flex align-items-center justify-content-between cursor-pointer bg-white" for="new-role-{{ $role->id }}">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="ti ti-user-shield text-blue fs-3"></i>
                                                                <span class="fw-semibold small text-dark">{{ $role->name }}</span>
                                                            </div>
                                                            <input type="checkbox" name="roles_sistema[]" value="{{ $role->name }}" id="new-role-{{ $role->id }}" class="form-check-input role-checkbox m-0">
                                                        </label>
                                                    </div>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Usuarios Específicos -->
                                            <div class="mb-3 user-checklist-wrapper">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="form-label fw-bold small text-dark m-0">
                                                        <i class="ti ti-users text-primary me-1"></i> Usuarios Específicos Adicionales
                                                    </label>
                                                    <input type="text" class="form-control form-control-sm user-checklist-search" placeholder="Filtrar usuarios..." style="max-width: 210px;">
                                                </div>
                                                <div class="border rounded-2 bg-light p-2" style="max-height: 155px; overflow-y: auto;">
                                                    @foreach($usuarios as $usr)
                                                    <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-2 rounded user-checklist-item cursor-pointer">
                                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                                            <input type="checkbox" name="usuarios_sistema_ids[]" value="{{ $usr->id }}" class="form-check-input m-0">
                                                            <span class="small fw-semibold text-dark text-truncate">{{ $usr->name }}</span>
                                                            <span class="text-muted small text-truncate d-none d-sm-inline">({{ $usr->email }})</span>
                                                        </div>
                                                        <span class="badge bg-blue-lt flex-shrink-0" style="font-size: 0.65rem;">{{ $usr->getRoleNames()->first() ?? 'Sin Rol' }}</span>
                                                    </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Correos Externos & Telegram -->
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label fw-bold small text-dark mb-1">
                                                        <i class="ti ti-mail-forward text-indigo me-1"></i> Correos Externos Adicionales
                                                    </label>
                                                    <textarea name="correos_texto" rows="2" class="form-control form-control-sm" placeholder="ejemplo@empresa.com, gerencia@empresa.com"></textarea>
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label fw-bold small text-dark mb-1">
                                                        <i class="ti ti-brand-telegram text-azure me-1"></i> Cuentas Personales de Telegram Adicionales (Chat ID)
                                                    </label>
                                                    <textarea name="telegram_texto" rows="2" class="form-control form-control-sm font-monospace" placeholder="Ej: 123456789, 987654321"></textarea>
                                                </div>
                                            </div>

                                        </div>

                                        <div class="modal-footer bg-light py-2 px-3 gap-2">
                                            <button type="button" class="btn btn-danger fw-bold px-3 py-1.5 shadow-xs" style="font-size: 13px;" data-bs-dismiss="modal">
                                                <i class="ti ti-x me-1 fs-3"></i> CANCELAR
                                            </button>
                                            <button type="submit" class="btn btn-success fw-bold px-3 py-1.5 shadow-xs" style="font-size: 13px;">
                                                <i class="ti ti-plus me-1 fs-3"></i> CREAR GRUPO DE ALERTA
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- ======================================================== -->
                    <!-- TAB 2: CONFIGURACIÓN GLOBAL DE CANALES (TELEGRAM & SMTP) -->
                    <!-- ======================================================== -->
                    <div class="tab-pane {{ $activeTab === 'canales' ? 'active show' : '' }}" id="tab-canales" role="tabpanel">
                        <div class="row g-4">
                            <!-- Telegram Bot Configuration -->
                            <div class="col-12 col-lg-6">
                                <div class="card border shadow-xs h-100">
                                    <div class="card-header bg-light py-2.5 px-3 border-bottom d-flex align-items-center gap-2">
                                        <i class="ti ti-brand-telegram text-azure fs-2"></i>
                                        <h3 class="card-title fw-bold m-0 fs-3">Configuración de Telegram Bot</h3>
                                    </div>
                                    <div class="card-body p-3 p-md-4">
                                        <form action="{{ route('alertas.update-global') }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="section" value="telegram">

                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" name="telegram_activo" value="1" id="telegram_activo" {{ $ajustesGlobales->telegram_activo ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold text-dark small" for="telegram_activo">Habilitar Envíos por Telegram en todo el Sistema</label>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label required small fw-bold">Bot Token de Telegram</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="ti ti-key"></i></span>
                                                    <input type="password" name="telegram_bot_token" id="telegram_bot_token" class="form-control form-control-sm font-monospace"
                                                           value="{{ old('telegram_bot_token', $ajustesGlobales->telegram_bot_token) }}" placeholder="Ej: 7123456789:AAHxxxxx_xxxxxxxxxxxx">
                                                    <button class="btn btn-outline-secondary" type="button" id="btn-toggle-token" title="Mostrar/Ocultar Token">
                                                        <i class="ti ti-eye"></i>
                                                    </button>
                                                </div>
                                                <span class="form-hint small">Obtén tu token hablando con <a href="https://t.me/BotFather" target="_blank" class="fw-bold">@BotFather</a> en Telegram.</span>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold d-flex align-items-center justify-content-between mb-1">
                                                    <span><i class="ti ti-users text-azure me-1"></i> Cuentas Personales de Telegram por Usuario</span>
                                                    <span class="badge bg-azure-lt text-azure">Envío Personal Directo</span>
                                                </label>
                                                <div class="border rounded-2 bg-light p-2" style="max-height: 230px; overflow-y: auto;">
                                                    @foreach($usuarios as $usr)
                                                    <div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom">
                                                        <div class="text-truncate" style="min-width: 150px; max-width: 55%;">
                                                            <div class="fw-bold text-dark small text-truncate">{{ $usr->name }}</div>
                                                            <span class="badge bg-blue-lt" style="font-size: 0.62rem;">{{ $usr->getRoleNames()->first() ?? 'Usuario' }}</span>
                                                        </div>
                                                        <div class="input-group input-group-sm" style="max-width: 195px;">
                                                            <span class="input-group-text font-monospace text-muted">ID</span>
                                                            <input type="text" name="user_telegram_ids[{{ $usr->id }}]" class="form-control form-control-sm font-monospace input-user-tg-id"
                                                                   value="{{ $usr->telegram_chat_id }}" placeholder="Ej: 123456789">
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>
                                                <span class="form-hint small">Las notificaciones se envían de forma privada al Chat ID personal de cada usuario involucrado (no a grupos).</span>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Chat ID Personal para Prueba Rápida</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="ti ti-user-check"></i></span>
                                                    <input type="text" id="telegram_chat_id_default" class="form-control form-control-sm font-monospace"
                                                           value="{{ auth()->user()?->telegram_chat_id }}" placeholder="Ingresa un Chat ID personal (Ej: 123456789) para probar envío">
                                                </div>
                                            </div>

                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                                                <button type="submit" class="btn btn-success btn-sm fw-bold">
                                                    <i class="ti ti-device-floppy me-1"></i> Guardar Ajustes y Cuentas Telegram
                                                </button>
                                                <button type="button" class="btn btn-outline-azure btn-sm fw-bold" id="btn-test-telegram">
                                                    <i class="ti ti-send me-1"></i> Probar Envío Personal
                                                </button>
                                            </div>
                                        </form>

                                        <hr class="my-3">

                                        <!-- Guía Rápida de Telegram Personal -->
                                        <div class="bg-azure-lt p-3 rounded-2 small">
                                            <div class="fw-bold text-azure mb-1"><i class="ti ti-help me-1"></i> ¿Cómo vincular la Cuenta Personal de Telegram?</div>
                                            <ol class="ps-3 mb-0 text-secondary" style="font-size: 0.78rem;">
                                                <li>Cada usuario debe abrir Telegram, buscar el bot del sistema e iniciar conversación presionando <b>Iniciar (/start)</b>.</li>
                                                <li>Para conocer su <b>Chat ID personal</b>, escribe cualquier mensaje a <a href="https://t.me/userinfobot" target="_blank" class="fw-bold">@userinfobot</a> en Telegram.</li>
                                                <li>El bot responderá con su <b>Id</b> numérico personal (ej: <code>123456789</code>).</li>
                                                <li>Registra ese número arriba (o en <b>Mi Perfil</b> / <b>Usuarios</b>) y guarda los cambios.</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Email / SMTP Configuration -->
                            <div class="col-12 col-lg-6">
                                <div class="card border shadow-xs h-100">
                                    <div class="card-header bg-light py-2.5 px-3 border-bottom d-flex align-items-center gap-2">
                                        <i class="ti ti-mail text-indigo fs-2"></i>
                                        <h3 class="card-title fw-bold m-0 fs-3">Configuración de Correo Electrónico</h3>
                                    </div>
                                    <div class="card-body p-3 p-md-4">
                                        <form action="{{ route('alertas.update-global') }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="section" value="email">

                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" name="email_activo" value="1" id="email_activo" {{ $ajustesGlobales->email_activo ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold text-dark small" for="email_activo">Habilitar Envíos de Correo en todo el Sistema</label>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label required small fw-bold">Correo Remitente (From Address)</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="ti ti-at"></i></span>
                                                    <input type="email" name="email_remitente" class="form-control form-control-sm"
                                                           value="{{ old('email_remitente', $ajustesGlobales->email_remitente) }}" placeholder="notificaciones@empresa.com">
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label required small fw-bold">Nombre del Remitente (From Name)</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="ti ti-building"></i></span>
                                                    <input type="text" name="email_nombre" class="form-control form-control-sm"
                                                           value="{{ old('email_nombre', $ajustesGlobales->email_nombre) }}" placeholder="{{ setting('app_name', config('app.name', 'Sistema Base')) }}">
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-secondary">Driver Actual de Correo (.env)</label>
                                                <div class="form-control form-control-sm bg-light font-monospace text-muted">
                                                    MAIL_MAILER={{ config('mail.default') }} | HOST={{ config('mail.mailers.smtp.host') ?? 'localhost' }}
                                                </div>
                                            </div>

                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                                                <button type="submit" class="btn btn-success btn-sm fw-bold">
                                                    <i class="ti ti-device-floppy me-1"></i> Guardar Ajustes Correo
                                                </button>
                                                <button type="button" class="btn btn-outline-indigo btn-sm fw-bold" id="btn-test-email">
                                                    <i class="ti ti-send me-1"></i> Enviar Correo de Prueba
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================================== -->
                    <!-- TAB 3: HISTORIAL DE ENVÍOS -->
                    <!-- ======================================================== -->
                    <div class="tab-pane {{ $activeTab === 'historial' ? 'active show' : '' }}" id="tab-historial" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="fw-bold m-0 fs-3">Registro de Últimas Alertas Procesadas</h4>
                            <span class="badge bg-primary-lt text-primary fw-bold">{{ $historial->count() }} registros en historial</span>
                        </div>

                        <div class="card border shadow-sm">
                            <table id="tabla-historial-alertas" class="table table-vcenter table-hover table-striped card-table text-nowrap w-100">
                                <thead>
                                    <tr class="bg-light">
                                        <th class="fw-bold text-dark text-uppercase">FECHA / HORA</th>
                                        <th class="fw-bold text-dark text-uppercase">GRUPO</th>
                                        <th class="fw-bold text-dark text-uppercase">TÍTULO DE ALERTA</th>
                                        <th class="fw-bold text-dark text-uppercase">CANALES</th>
                                        <th class="fw-bold text-dark text-uppercase">ESTADO</th>
                                        <th class="fw-bold text-dark text-uppercase text-center w-1 no-sort">ACCIONES</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($historial as $h)
                                    @php
                                        $canales = $h->canales ?? [];
                                        $grupoClave = strtolower($h->alerta_grupo_clave ?? 'sistema');
                                        $estiloH = \App\Models\AlertaGrupo::estiloParaClave($grupoClave);
                                    @endphp
                                    <tr>
                                        <td class="font-monospace small">
                                            {{ $h->created_at->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td>
                                            <span class="badge {{ $estiloH['badge_solid'] }} font-monospace text-uppercase fw-bold px-2 py-1 shadow-xs">
                                                {{ strtoupper($h->alerta_grupo_clave ?? 'GENERAL') }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark fs-5">{{ $h->titulo }}</div>
                                            <div class="text-secondary small">{{ \Illuminate\Support\Str::limit($h->mensaje, 70) }}</div>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                @if(($canales['sistema'] ?? 0) > 0)
                                                    <span class="badge bg-primary-lt text-primary fw-bold" title="Destinatarios en Sistema (In-App)">
                                                        <i class="ti ti-device-desktop me-1"></i>{{ $canales['sistema'] }}
                                                    </span>
                                                @endif
                                                @if(($canales['email'] ?? 0) > 0)
                                                    <span class="badge bg-indigo-lt text-indigo fw-bold" title="Correos Electrónicos Enviados">
                                                        <i class="ti ti-mail me-1"></i>{{ $canales['email'] }}
                                                    </span>
                                                @endif
                                                @if(($canales['telegram'] ?? 0) > 0)
                                                    <span class="badge bg-azure-lt text-azure fw-bold" title="Mensajes Telegram Enviados">
                                                        <i class="ti ti-brand-telegram me-1"></i>{{ $canales['telegram'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-lt text-success fw-bold">
                                                <i class="ti ti-check me-1"></i> {{ ucfirst($h->estado ?? 'Exitoso') }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-outline-primary btn-ver-detalle-envio shadow-xs"
                                                    title="Ver Detalle de Envío por Canal"
                                                    data-titulo="{{ $h->titulo }}"
                                                    data-fecha="{{ $h->created_at->format('d/m/Y h:i:s A') }}"
                                                    data-grupo="{{ $h->alerta_grupo_clave }}"
                                                    data-badge-class="{{ $estiloH['badge_solid'] }}"
                                                    data-mensaje="{{ $h->mensaje }}"
                                                    data-estado="{{ ucfirst($h->estado ?? 'Exitoso') }}"
                                                    data-sistema="{{ $canales['sistema'] ?? 0 }}"
                                                    data-email="{{ $canales['email'] ?? 0 }}"
                                                    data-telegram="{{ $canales['telegram'] ?? 0 }}"
                                                    data-destinatarios='@json($h->detalle_destinatarios)'>
                                                <i class="ti ti-eye fs-3"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: DETALLE DE ENVÍO POR CANAL -->
<!-- ======================================================== -->
<div class="modal modal-blur fade" id="modal-detalle-envio-canal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-light py-2.5 px-3 border-bottom d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm bg-primary-lt text-primary rounded-circle">
                        <i class="ti ti-send fs-2"></i>
                    </span>
                    <div>
                        <h4 class="modal-title fw-bold text-dark mb-0 fs-3">Detalle de Envío por Canal</h4>
                        <span class="text-muted small" id="m-envio-fecha">--</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <!-- Resumen de la Alerta -->
                <div class="card border bg-light-subtle mb-3 shadow-none">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span id="m-envio-grupo-badge" class="badge font-monospace text-uppercase fw-bold px-2 py-1">--</span>
                            <span class="badge bg-success-lt text-success fw-bold d-inline-flex align-items-center gap-1">
                                <i class="ti ti-circle-check"></i> <span id="m-envio-estado">Exitoso</span>
                            </span>
                        </div>
                        <h5 class="fw-bold text-dark fs-3 mb-1" id="m-envio-titulo">--</h5>
                        <p class="text-secondary small mb-0" id="m-envio-mensaje">--</p>
                    </div>
                </div>

                <!-- Desglose por Canal -->
                <label class="form-label fw-bold text-dark small text-uppercase mb-2" style="letter-spacing: 0.04em;">
                    <i class="ti ti-broadcast me-1 text-primary"></i> Canales de Notificación Procesados
                </label>
                <div class="list-group list-group-flush border rounded-2 mb-2">
                    <!-- Canal Sistema In-App -->
                    <div class="list-group-item py-2.5 px-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-primary-lt text-primary rounded-2">
                                    <i class="ti ti-device-desktop fs-2"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark fs-4">Sistema (In-App)</div>
                                    <div class="text-secondary small">Campana de alertas en la plataforma</div>
                                </div>
                            </div>
                            <div id="m-envio-canal-sistema"></div>
                        </div>
                        <div class="canal-destinatarios-box mt-2" id="collapse-canal-sistema" style="display: none;">
                            <div class="p-2.5 bg-light rounded-2 border">
                                <div class="fw-bold text-dark small mb-1.5 d-flex align-items-center gap-1">
                                    <i class="ti ti-users text-primary fs-3"></i>
                                    <span>Usuarios Notificados:</span>
                                </div>
                                <div id="lista-usuarios-sistema" class="d-flex flex-wrap gap-1 pt-1"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Canal Correo Electrónico -->
                    <div class="list-group-item py-2.5 px-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-indigo-lt text-indigo rounded-2">
                                    <i class="ti ti-mail fs-2"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark fs-4">Correo Electrónico</div>
                                    <div class="text-secondary small">Envíos por servidor SMTP</div>
                                </div>
                            </div>
                            <div id="m-envio-canal-email"></div>
                        </div>
                        <div class="canal-destinatarios-box mt-2" id="collapse-canal-email" style="display: none;">
                            <div class="p-2.5 bg-light rounded-2 border">
                                <div class="fw-bold text-dark small mb-1.5 d-flex align-items-center gap-1">
                                    <i class="ti ti-at text-indigo fs-3"></i>
                                    <span>Correos Electrónicos Destinatarios:</span>
                                </div>
                                <div id="lista-correos-email" class="d-flex flex-wrap gap-1 pt-1"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Canal Telegram -->
                    <div class="list-group-item py-2.5 px-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-azure-lt text-azure rounded-2">
                                    <i class="ti ti-brand-telegram fs-2"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark fs-4">Telegram Bot</div>
                                    <div class="text-secondary small">Cuentas personales configuradas</div>
                                </div>
                            </div>
                            <div id="m-envio-canal-telegram"></div>
                        </div>
                        <div class="canal-destinatarios-box mt-2" id="collapse-canal-telegram" style="display: none;">
                            <div class="p-2.5 bg-light rounded-2 border">
                                <div class="fw-bold text-dark small mb-1.5 d-flex align-items-center gap-1">
                                    <i class="ti ti-brand-telegram text-azure fs-3"></i>
                                    <span>Cuentas de Telegram Notificadas:</span>
                                </div>
                                <div id="lista-chats-telegram" class="d-flex flex-wrap gap-1 pt-1"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-end">
                <button type="button" class="btn btn-danger fw-bold px-4 py-1.5 shadow-xs" data-bs-dismiss="modal">
                    <i class="ti ti-x me-1"></i> CERRAR
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/responsive.bootstrap5.min.css') }}">
<style>
    .channel-card {
        transition: all 0.2s ease-in-out;
        border: 1.5px solid #e2e8f0 !important;
    }
    .channel-card:hover {
        border-color: #206bc4 !important;
        background-color: #f8fafc !important;
    }
    .channel-card.is-selected {
        border-color: #206bc4 !important;
        background-color: #f0f7ff !important;
        box-shadow: 0 2px 6px rgba(32, 107, 196, 0.12);
    }

    .role-selector-card {
        transition: all 0.15s ease-in-out;
        border: 1px solid #e2e8f0;
    }
    .role-selector-card:hover {
        border-color: #206bc4;
    }
    .role-selector-card.is-selected {
        border-color: #206bc4 !important;
        background-color: rgba(32, 107, 196, 0.08) !important;
    }

    #tabla-historial-alertas thead th {
        font-weight: 700 !important;
        color: #1e293b !important;
        font-size: 0.76rem !important;
        letter-spacing: 0.04em !important;
        background-color: #f8fafc !important;
    }
</style>
@endpush

@push('js')
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/responsive.bootstrap5.min.js') }}"></script>
<script src="{{ asset('js/datatable-helper.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    // Filtro en vivo para checklists de usuarios dentro de modales
    $(document).on('input', '.user-checklist-search', function () {
        const q = $(this).val().toLowerCase().trim();
        const wrapper = $(this).closest('.user-checklist-wrapper');
        wrapper.find('.user-checklist-item').each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggleClass('d-none', q.length > 0 && !text.includes(q));
        });
    });

    // Click en Channel Card activa/desactiva el switch
    $(document).on('click', '.channel-card', function (e) {
        if ($(e.target).is('input[type="checkbox"]')) return;
        const sw = $(this).find('.channel-switch');
        sw.prop('checked', !sw.prop('checked')).trigger('change');
    });

    $(document).on('change', '.channel-switch', function () {
        $(this).closest('.channel-card').toggleClass('is-selected', this.checked);
    });

    // Role Cards
    $(document).on('change', '.role-checkbox', function () {
        $(this).closest('.role-selector-card').toggleClass('is-selected border-primary bg-primary-lt', this.checked);
    });

    // Mostrar/Ocultar Token de Telegram
    const btnToggleToken = document.getElementById('btn-toggle-token');
    const inputToken = document.getElementById('telegram_bot_token');
    if (btnToggleToken && inputToken) {
        btnToggleToken.addEventListener('click', function () {
            inputToken.type = inputToken.type === 'password' ? 'text' : 'password';
            this.querySelector('i')?.classList.toggle('ti-eye');
            this.querySelector('i')?.classList.toggle('ti-eye-off');
        });
    }

    // Toggle rápido de estado activo de grupos
    document.querySelectorAll('.switch-toggle-grupo').forEach(sw => {
        sw.addEventListener('change', function () {
            const url = this.getAttribute('data-url');
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 2500
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo cambiar el estado de la alerta.',
                    confirmButtonColor: '#2fb344'
                });
            });
        });
    });

    // Enviar alerta de prueba por grupo
    $(document).on('click', '.btn-test-grupo', function () {
        const name = $(this).data('name');
        const url = $(this).data('url');

        Swal.fire({
            title: `¿Emitir prueba de '${name}'?`,
            text: 'Se generará una notificación real para este grupo por los canales habilitados y aparecerá en tu campana e historial.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="ti ti-send me-1"></i> Sí, enviar prueba',
            cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
            confirmButtonColor: '#2fb344',
            cancelButtonColor: '#d63939',
            reverseButtons: true,
            focusCancel: true,
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .catch(err => Swal.showValidationMessage('Error de red: ' + err));
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then(result => {
            if (result.isConfirmed && result.value) {
                const data = result.value;
                if (data.success) {
                    if (typeof window.refreshAppNotifications === 'function') {
                        window.refreshAppNotifications();
                    }
                    Swal.fire({
                        icon: 'success',
                        title: '¡Prueba Despachada!',
                        text: data.message,
                        confirmButtonColor: '#2fb344'
                    }).then(() => window.location.reload());
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: data.message || 'No se pudo emitir la prueba.',
                        confirmButtonColor: '#2fb344'
                    });
                }
            }
        });
    });

    // AJAX para crear nuevo grupo
    $('#form-nuevo-grupo').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Creando...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function (res) {
                bootstrap.Modal.getInstance(document.getElementById('modal-nuevo-grupo'))?.hide();
                Swal.fire({
                    icon: 'success',
                    title: '¡Grupo Creado!',
                    text: res.message,
                    confirmButtonColor: '#2fb344'
                }).then(() => window.location.reload());
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-plus me-1 fs-3"></i> CREAR GRUPO DE ALERTA');
                const msg = xhr.responseJSON?.message || 'Error al crear el grupo de alerta.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error de Validación',
                    text: msg,
                    confirmButtonColor: '#2fb344'
                });
            }
        });
    });

    // AJAX para editar grupos
    $('.form-update-grupo').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const modalEl = form.closest('.modal')[0];
        const btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Guardando...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function (res) {
                if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
                Swal.fire({
                    icon: 'success',
                    title: '¡Guardado!',
                    text: res.message,
                    confirmButtonColor: '#2fb344'
                }).then(() => window.location.reload());
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-device-floppy me-1 fs-3"></i> GUARDAR CAMBIOS');
                const msg = xhr.responseJSON?.message || 'No se pudo actualizar la configuración.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    confirmButtonColor: '#2fb344'
                });
            }
        });
    });

    // Eliminar grupo personalizado
    $(document).on('click', '.btn-delete-grupo', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const url = $(this).data('url');

        Swal.fire({
            title: `¿Eliminar '${name}'?`,
            text: 'Este grupo de alerta será eliminado permanentemente. Los eventos asociados ya no enviarán notificaciones.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '<i class="ti ti-trash me-1"></i> Sí, eliminar',
            cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
            confirmButtonColor: '#2fb344',
            cancelButtonColor: '#d63939',
            reverseButtons: true,
            focusCancel: true
        }).then((res) => {
            if (res.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    success: function (resp) {
                        $(`#fila-grupo-${id}`).fadeOut(300, function () {
                            $(this).remove();
                            const current = parseInt($('#tab-count-grupos').text(), 10) || 1;
                            $('#tab-count-grupos').text(Math.max(0, current - 1));
                        });
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: resp.message,
                            confirmButtonColor: '#2fb344'
                        });
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'No se pudo eliminar el grupo.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonColor: '#2fb344'
                        });
                    }
                });
            }
        });
    });

    // Probar Bot de Telegram
    const btnTestTelegram = document.getElementById('btn-test-telegram');
    if (btnTestTelegram) {
        btnTestTelegram.addEventListener('click', function () {
            Swal.fire({
                title: 'Probar Bot de Telegram',
                text: 'Ingresa tu Chat ID personal para enviar un mensaje de prueba:',
                input: 'text',
                inputValue: document.getElementById('telegram_chat_id_default')?.value || '',
                inputPlaceholder: 'Ej: 123456789',
                showCancelButton: true,
                confirmButtonText: '<i class="ti ti-send me-1"></i> Enviar Prueba',
                cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
                confirmButtonColor: '#2fb344',
                cancelButtonColor: '#d63939',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                preConfirm: (chatId) => {
                    if (!chatId) {
                        Swal.showValidationMessage('Debes ingresar un Chat ID');
                        return false;
                    }
                    const currentToken = document.getElementById('telegram_bot_token')?.value || '';
                    return fetch("{{ route('alertas.test-telegram') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ chat_id: chatId, token: currentToken })
                    })
                    .then(response => {
                        if (!response.ok) throw new Error(response.statusText);
                        return response.json();
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Falló la petición: ${error}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    const data = result.value;
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Conexión Exitosa!',
                            text: data.message,
                            confirmButtonColor: '#2fb344'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Fallo al Enviar',
                            text: data?.message || 'No se pudo enviar el mensaje a Telegram. Verifica el Token y el Chat ID.',
                            confirmButtonColor: '#2fb344'
                        });
                    }
                }
            });
        });
    }

    // Probar Envío de Correo
    const btnTestEmail = document.getElementById('btn-test-email');
    if (btnTestEmail) {
        btnTestEmail.addEventListener('click', function () {
            Swal.fire({
                title: 'Probar Envío de Correo',
                text: 'Ingresa el correo electrónico donde deseas recibir la prueba:',
                input: 'email',
                inputValue: "{{ auth()->user()->email }}",
                showCancelButton: true,
                confirmButtonText: '<i class="ti ti-send me-1"></i> Enviar Correo',
                cancelButtonText: '<i class="ti ti-x me-1"></i> Cancelar',
                confirmButtonColor: '#2fb344',
                cancelButtonColor: '#d63939',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                preConfirm: (email) => {
                    if (!email) {
                        Swal.showValidationMessage('Debes ingresar un correo electrónico');
                        return false;
                    }
                    return fetch("{{ route('alertas.test-email') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ email: email })
                    })
                    .then(response => response.json())
                    .catch(error => {
                        Swal.showValidationMessage(`Error en el servidor: ${error}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    const data = result.value;
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Correo Despachado!',
                            text: data.message,
                            confirmButtonColor: '#2fb344'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error en el Envío',
                            text: data?.message || 'Hubo un problema comunicándose con el servidor SMTP.',
                            confirmButtonColor: '#2fb344'
                        });
                    }
                }
            });
        });
    }

    // DataTable Historial de Envíos
    window.UserExcelPermissions = { alertas: false };
    if (typeof initStandardDataTable === 'function') {
        initStandardDataTable('#tabla-historial-alertas', {
            order: [[0, 'desc']],
            pageLength: 10,
            columnDefs: [
                { targets: 'no-sort', orderable: false, searchable: false }
            ],
            language: Object.assign({}, window.AppDataTableSpanish || {}, {
                search: "<i class='ti ti-search text-muted'></i> Buscar:",
                searchPlaceholder: "Filtrar por fecha, grupo, título, canal...",
                emptyTable: "<div class='text-center py-4 text-muted'><i class='ti ti-bell-off fs-1 d-block mb-1 opacity-50'></i>No se han emitido alertas en el sistema aún.</div>",
                zeroRecords: "<div class='text-center py-4 text-muted'><i class='ti ti-search-off fs-1 d-block mb-1 opacity-50'></i>No se encontraron alertas coincidentes con la búsqueda.</div>"
            })
        });

        $('a[href="#tab-historial"]').on('shown.bs.tab', function () {
            if ($.fn.DataTable.isDataTable('#tabla-historial-alertas')) {
                $('#tabla-historial-alertas').DataTable().columns.adjust().draw();
            }
        });
    }

    // Modal Detalle de Envío por Canal
    $(document).on('click', '.btn-ver-detalle-envio', function () {
        const btn = $(this);
        const titulo = btn.data('titulo') || 'Detalle de Alerta';
        const fecha = btn.data('fecha') || '';
        const grupo = (btn.data('grupo') || 'GENERAL').toUpperCase();
        const badgeClass = btn.data('badge-class') || 'bg-secondary text-white';
        const mensaje = btn.data('mensaje') || 'Sin mensaje adicional.';
        const estado = btn.data('estado') || 'Exitoso';
        const cantSistema = parseInt(btn.data('sistema'), 10) || 0;
        const cantEmail = parseInt(btn.data('email'), 10) || 0;
        const cantTelegram = parseInt(btn.data('telegram'), 10) || 0;
        const destinatarios = btn.data('destinatarios') || { sistema: [], email: [], telegram: [] };

        $('.canal-destinatarios-box').hide();

        $('#m-envio-titulo').text(titulo);
        $('#m-envio-fecha').text(fecha ? 'Procesado el ' + fecha : '');
        $('#m-envio-mensaje').text(mensaje);
        $('#m-envio-estado').text(estado);

        $('#m-envio-grupo-badge')
            .attr('class', 'badge font-monospace text-uppercase fw-bold px-2 py-1 ' + badgeClass)
            .text(grupo);

        if (cantSistema > 0) {
            $('#m-envio-canal-sistema').html(`
                <button type="button" class="btn btn-sm btn-outline-primary btn-toggle-destinatarios d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-bold shadow-xs cursor-pointer"
                        data-target="#collapse-canal-sistema" title="Clic para desplegar usuarios">
                    <i class="ti ti-check fs-4"></i> ${cantSistema} ${cantSistema === 1 ? 'usuario' : 'usuarios'}
                    <i class="ti ti-chevron-down fs-4 ms-1 icon-toggle-chevron"></i>
                </button>
            `);
            if (destinatarios.sistema && destinatarios.sistema.length > 0) {
                $('#lista-usuarios-sistema').html(
                    destinatarios.sistema.map(nombre =>
                        `<span class="badge bg-white text-dark border shadow-xs px-2 py-1 d-inline-flex align-items-center"><i class="ti ti-user me-1 text-primary"></i> ${escapeHtml(nombre)}</span>`
                    ).join('')
                );
            } else {
                $('#lista-usuarios-sistema').html('<span class="text-secondary small fst-italic">Usuarios autorizados del grupo.</span>');
            }
        } else {
            $('#m-envio-canal-sistema').html('<span class="badge bg-secondary-lt text-secondary px-2 py-1"><i class="ti ti-minus me-1"></i> No enviado (0)</span>');
            $('#lista-usuarios-sistema').html('');
        }

        if (cantEmail > 0) {
            $('#m-envio-canal-email').html(`
                <button type="button" class="btn btn-sm btn-outline-indigo btn-toggle-destinatarios d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-bold shadow-xs cursor-pointer"
                        data-target="#collapse-canal-email" title="Clic para desplegar correos">
                    <i class="ti ti-check fs-4"></i> ${cantEmail} ${cantEmail === 1 ? 'correo' : 'correos'}
                    <i class="ti ti-chevron-down fs-4 ms-1 icon-toggle-chevron"></i>
                </button>
            `);
            if (destinatarios.email && destinatarios.email.length > 0) {
                $('#lista-correos-email').html(
                    destinatarios.email.map(correo =>
                        `<span class="badge bg-white text-dark border font-monospace shadow-xs px-2 py-1 d-inline-flex align-items-center"><i class="ti ti-mail me-1 text-indigo"></i> ${escapeHtml(correo)}</span>`
                    ).join('')
                );
            } else {
                $('#lista-correos-email').html('<span class="text-secondary small fst-italic">Correos electrónicos de los roles autorizados.</span>');
            }
        } else {
            $('#m-envio-canal-email').html('<span class="badge bg-secondary-lt text-secondary px-2 py-1"><i class="ti ti-minus me-1"></i> No enviado (0)</span>');
            $('#lista-correos-email').html('');
        }

        if (cantTelegram > 0) {
            $('#m-envio-canal-telegram').html(`
                <button type="button" class="btn btn-sm btn-outline-azure btn-toggle-destinatarios d-inline-flex align-items-center gap-1 px-2.5 py-1 fw-bold shadow-xs cursor-pointer"
                        data-target="#collapse-canal-telegram" title="Clic para desplegar destinatarios Telegram">
                    <i class="ti ti-check fs-4"></i> ${cantTelegram} ${cantTelegram === 1 ? 'destinatario' : 'destinatarios'}
                    <i class="ti ti-chevron-down fs-4 ms-1 icon-toggle-chevron"></i>
                </button>
            `);
            if (destinatarios.telegram && destinatarios.telegram.length > 0) {
                $('#lista-chats-telegram').html(
                    destinatarios.telegram.map(chat =>
                        `<span class="badge bg-white text-dark border font-monospace shadow-xs px-2 py-1 d-inline-flex align-items-center"><i class="ti ti-brand-telegram me-1 text-azure"></i> ${escapeHtml(chat)}</span>`
                    ).join('')
                );
            } else {
                $('#lista-chats-telegram').html('<span class="text-secondary small fst-italic">Cuentas personales de Telegram configuradas.</span>');
            }
        } else {
            $('#m-envio-canal-telegram').html('<span class="badge bg-secondary-lt text-secondary px-2 py-1"><i class="ti ti-minus me-1"></i> No enviado (0)</span>');
            $('#lista-chats-telegram').html('');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-detalle-envio-canal')).show();
    });

    $(document).on('click', '.btn-toggle-destinatarios', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const btn = $(this);
        const targetBox = $(btn.data('target'));
        const chevron = btn.find('.icon-toggle-chevron');

        if (targetBox.is(':visible')) {
            targetBox.slideUp(200);
            chevron.removeClass('ti-chevron-up').addClass('ti-chevron-down');
        } else {
            targetBox.slideDown(200);
            chevron.removeClass('ti-chevron-down').addClass('ti-chevron-up');
        }
    });

    $('#modal-detalle-envio-canal').on('hidden.bs.modal', function () {
        $('.canal-destinatarios-box').hide();
        $('.icon-toggle-chevron').removeClass('ti-chevron-up').addClass('ti-chevron-down');
    });
});
</script>
@endpush
