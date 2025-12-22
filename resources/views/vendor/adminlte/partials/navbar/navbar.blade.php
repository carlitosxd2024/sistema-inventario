@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

<nav
    class="main-header navbar
    {{ config('adminlte.classes_topnav_nav', 'navbar-expand') }}
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    {{-- Navbar left links --}}
    <ul class="navbar-nav">
        {{-- Left sidebar toggler link --}}
        @include('adminlte::partials.navbar.menu-item-left-sidebar-toggler')

        {{-- Configured left links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-left'), 'item')

        {{-- Custom left links --}}
        @yield('content_top_nav_left')
    </ul>

    {{-- Navbar right links --}}
    <ul class="navbar-nav ml-auto">
        {{-- Custom right links --}}
        @yield('content_top_nav_right')

        {{-- Configured right links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-right'), 'item')
        {{-- Notifications --}}
        @if (Auth::check())
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-bell"></i>

                    @if (auth()->user()->unreadNotifications->count())
                        <span class="badge badge-danger navbar-badge">
                            {{ auth()->user()->unreadNotifications->count() }}
                        </span>
                    @endif
                </a>

                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right notificaciones-anchas">

                    <span class="dropdown-item dropdown-header">
                        {{ auth()->user()->unreadNotifications->count() }} Notificaciones
                    </span>

                    @forelse(auth()->user()->unreadNotifications->take(5) as $notification)
                        <a href="#" class="dropdown-item abrir-solicitud"
                            data-notification-id="{{ $notification->id }}"
                            data-solicitud-id="{{ $notification->data['solicitud_id'] }}"
                            data-observacion="{{ $notification->data['observacion'] ?? 'Sin observaciones' }}"
                            data-mensaje="{{ $notification->data['mensaje'] ?? 'Nueva notificación' }}"
                            data-solicitante="{{ $notification->data['solicitado_por'] ?? 'Usuario' }}"
                            data-fecha="{{ $notification->created_at->diffForHumans() }}">

                            <i class="fas fa-info-circle mr-2 text-primary"></i>
                            {{ $notification->data['mensaje'] ?? 'Nueva notificación' }}

                            <span class="float-right text-muted text-sm">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </a>
                        <div class="dropdown-divider"></div>
                    @empty
                        <span class="dropdown-item text-center text-muted">
                            No hay notificaciones
                        </span>
                    @endforelse

                    <a href="{{ route('notifications.read') }}" class="dropdown-item dropdown-footer">
                        Marcar todas como leídas
                    </a>
                </div>
            </li>
        @endif

        {{-- User menu link --}}
        @if (Auth::user())
            @if (config('adminlte.usermenu_enabled'))
                @include('adminlte::partials.navbar.menu-item-dropdown-user-menu')
            @else
                @include('adminlte::partials.navbar.menu-item-logout-link')
            @endif
        @endif

        {{-- Right sidebar toggler link --}}
        @if ($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.navbar.menu-item-right-sidebar-toggler')
        @endif
    </ul>
    <style>
        .notificaciones-anchas {
            min-width: 420px;
            /* ajusta a gusto: 380, 450, 500 */
            max-width: 500px;
        }
    </style>

</nav>
