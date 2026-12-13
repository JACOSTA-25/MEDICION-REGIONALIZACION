@php
    $user = auth()->user();
    $roleLabel = match (true) {
        $user->isAdmin() => 'Super administrador',
        $user->isAdmin20() => 'Administrador 2.0',
        $user->isAdminSede() => 'Administrador de sede',
        $user->isLiderProceso() => 'Líder de proceso',
        $user->isLiderDependencia() => 'Líder de dependencia',
        default => (string) $user->rol,
    };
    $sidebarInitials = collect(preg_split('/\s+/', trim((string) $user->nombre)))
        ->reject(fn ($part) => $part === '' || str_ends_with($part, '.'))
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<aside class="ms-sidebar menu-toggle" id="ms-sidebar">
    <a class="ms-sidebar-brand" href="{{ route('dashboard') }}" title="Ir al inicio">
        <img class="ms-sidebar-ug" src="{{ asset('assets/images/logo-uniguajira-blanco.webp') }}" alt="Universidad de La Guajira">
        <img class="ms-sidebar-elisa" src="{{ asset('images/logo-elisa-blanco.png') }}" alt="ELISA">
    </a>

    <nav>
        <ul class="list-unstyled">
            <li>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'selected' : '' }}">
                    <span class="icon"><img src="{{ asset('assets/icons/home.svg') }}" alt=""></span>
                    <span>Inicio</span>
                </a>
            </li>

            @if ($user->puedeAccederModuloReportes())
                <li>
                    <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'selected' : '' }}">
                        <span class="icon"><img src="{{ asset('assets/icons/reportes.svg') }}" alt=""></span>
                        <span>Reportes</span>
                    </a>
                </li>
            @endif

            @if ($user->puedeAccederModuloEstadisticas())
                <li>
                    <a href="{{ route('statistics.index') }}" class="{{ request()->routeIs('statistics.*') ? 'selected' : '' }}">
                        <span class="icon"><img src="{{ asset('assets/icons/estadisticas.svg') }}" alt=""></span>
                        <span>Estadísticas</span>
                    </a>
                </li>
            @endif

            @if ($user->puedeAccederModuloUsuarios())
                <li>
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.index') ? 'selected' : '' }}">
                        <span class="icon"><img src="{{ asset('assets/icons/usuarios.svg') }}" alt=""></span>
                        <span>Usuarios</span>
                    </a>
                </li>
            @endif

            @if ($user->puedeAccederModuloProgramas())
                <li>
                    <a href="{{ route('programs.index') }}" class="{{ request()->routeIs('programs.*') ? 'selected' : '' }}">
                        <span class="icon"><img src="{{ asset('assets/icons/programas.svg') }}" alt=""></span>
                        <span>Programas</span>
                    </a>
                </li>
            @endif

            @if ($user->puedeAccederModuloEstructuraOrganizacional())
                <li>
                    <a href="{{ route('process-dependency.index') }}" class="{{ request()->routeIs('process-dependency.*') ? 'selected' : '' }}">
                        <span class="icon"><img src="{{ asset('assets/icons/estructura.svg') }}" alt=""></span>
                        <span>Procesos y dependencias</span>
                    </a>
                </li>
            @endif
        </ul>
    </nav>

    <div class="ms-sidebar-user" title="{{ $user->display_name }}">
        <span class="ms-sidebar-avatar">{{ $sidebarInitials ?: 'U' }}</span>
        <span class="ms-sidebar-user-text">
            <b>{{ $user->display_name }}</b>
            <small>{{ $roleLabel }}</small>
        </span>
    </div>
</aside>
