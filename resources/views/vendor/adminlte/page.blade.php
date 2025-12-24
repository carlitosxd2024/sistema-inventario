@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@section('adminlte_css')
    @stack('css')
    @yield('css')
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
    <div class="wrapper">

        {{-- Preloader Animation (fullscreen mode) --}}
        @if ($preloaderHelper->isPreloaderEnabled())
            @include('adminlte::partials.common.preloader')
        @endif

        {{-- Top Navbar --}}
        @if ($layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.navbar.navbar-layout-topnav')
        @else
            @include('adminlte::partials.navbar.navbar')
        @endif

        {{-- Left Main Sidebar --}}
        @if (!$layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.sidebar.left-sidebar')
        @endif

        {{-- Content Wrapper --}}
        @empty($iFrameEnabled)
            @include('adminlte::partials.cwrapper.cwrapper-default')
        @else
            @include('adminlte::partials.cwrapper.cwrapper-iframe')
        @endempty

        {{-- Footer --}}
        @hasSection('footer')
            @yield('footer') <!-- Esto mostrará el footer personalizado de las vistas -->
        @else
            @include('adminlte::partials.footer.footer') <!-- Esto incluirá el footer global -->
        @endif

        {{-- Right Control Sidebar --}}
        @if ($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.sidebar.right-sidebar')
        @endif

    </div>
@stop

@section('adminlte_js')
    @stack('js')
    @yield('js')

    <!-- ES EL CODIGO DE LAS NOTIFICACIONES DEL SWEET ALERT-->
    @if (($mensaje = Session::get('mensaje')) && ($icono = Session::get('icono')))
        <script>
            Swal.fire({
                position: "top-end",
                icon: "{{ $icono }}",
                title: "{{ $mensaje }}",
                showConfirmButton: false,
                timer: 4000
            });
        </script>
    @endif
    <!-- MAYÚSCULAS AUTOMÁTICAS EN INPUTS DE TEXTO -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const inputs = document.querySelectorAll('input.uppercase-save');

            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.toUpperCase();
                });
            });

        });

        // solo me permite ingresar numero
        document.addEventListener('DOMContentLoaded', function() {
            const numericInputs = document.querySelectorAll('.only-numbers');

            numericInputs.forEach(function(input) {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            });
        });



        document.addEventListener('DOMContentLoaded', function() {

            const btn = document.getElementById('btn-notificaciones');

            if (btn) {
                btn.addEventListener('click', function() {

                    // Oculta el badge
                    const badge = document.getElementById('badge-notificaciones');
                    if (badge) badge.remove();

                    // Marca en sesión que ya las viste
                    fetch('{{ route('notifications.seen') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });

                });
            }

        });
    </script>
@stop
