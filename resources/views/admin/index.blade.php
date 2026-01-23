@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Dashboard</h1>
    <hr>
@stop

@section('content')
    <div class="container-fluid">
        {{-- Dashboard para Admin o Bodega --}}
        @hasanyrole('ADMIN|BODEGA')
            @include('admin.dashboards._admin_bodega')
        @endhasanyrole

        {{-- Dashboard para Supervisor --}}
        @role('SUPERVISOR')
            @include('admin.dashboards._supervisor')
        @endrole

        @hasanyrole('PERSONAL|COMPRAS|ASISTENTE')
            @include('admin.dashboards._personal_compras_asistente')
        @endrole
    </div>

@stop

@section('css')
    <style>
        .custom-modal {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25);
            padding: 10px 20px;
            border: none;
        }

        .custom-modal .modal-header h5 {
            font-weight: bold;
            color: #333;
        }

        .custom-modal .modal-body {
            padding-top: 0;
        }

        .custom-modal .input-group-text {
            background: #f1f1f1;
            border: none;
        }

        .custom-modal .form-control {
            border-radius: 8px 0 0 8px;
            border: 1px solid #d6d6d6;
        }

        .custom-modal .btn-primary {
            border-radius: 8px;
            padding: 10px;
            font-weight: bold;
        }
    </style>
@stop

@if (session('force_password_change'))
    <div class="modal fade" id="passwordChangeModal" tabindex="-1" role="dialog" aria-labelledby="passwordChangeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content custom-modal">

                <div class="modal-header border-0">
                    <h5 class="modal-title">
                        <i class="fas fa-key"></i> Cambio obligatorio de contraseña
                    </h5>
                </div>

                <div class="modal-body">
                    <p class="text-muted">
                        Tu contraseña actual coincide con tu número de cédula. Por tu seguridad, cámbiala ahora.
                    </p>

                    <form method="POST" action="{{ route('admin.usuarios.updatePassword') }}">
                        @csrf

                        {{-- Campo contraseña --}}
                        <div class="form-group">
                            <label>Nueva contraseña <span class="text-danger">*</span></label>

                            <div class="input-group mb-3">
                                <input type="password" class="form-control password-field" name="password" required
                                    minlength="8">

                                <div class="input-group-append">
                                    <span class="input-group-text toggle-password" style="cursor:pointer;">
                                        <i class="fa-solid fa-eye-slash"></i>
                                    </span>
                                </div>
                            </div>

                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Confirmación --}}
                        <div class="form-group">
                            <label>Confirmar nueva contraseña <span class="text-danger">*</span></label>

                            <div class="input-group mb-3">
                                <input type="password" class="form-control password-field" name="password_confirmation"
                                    required minlength="8">

                                <div class="input-group-append">
                                    <span class="input-group-text toggle-password" style="cursor:pointer;">
                                        <i class="fa-solid fa-eye-slash"></i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-0">
                            <button type="submit" class="btn btn-primary btn-block">
                                Actualizar contraseña
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
@endif

@section('js')

    @if (session('force_password_change'))
        <script>
            $(document).ready(function() {
                $('#passwordChangeModal').modal({
                    backdrop: 'static', // impide cerrar al hacer clic fuera
                    keyboard: false // impide cerrar con Esc
                });
                $('#passwordChangeModal').modal('show');
            });
        </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const togglers = document.querySelectorAll('.toggle-password');

            togglers.forEach(toggler => {
                toggler.addEventListener('click', function() {

                    const input = this.closest('.input-group').querySelector('.password-field');

                    if (input.type === "password") {
                        input.type = "text";
                        this.querySelector('i').classList.remove('fa-eye-slash');
                        this.querySelector('i').classList.add('fa-eye');
                    } else {
                        input.type = "password";
                        this.querySelector('i').classList.remove('fa-eye');
                        this.querySelector('i').classList.add('fa-eye-slash');
                    }
                });
            });

        });
    </script>

    {{-- CARGA DE GRÁFICOS DINÁMICA --}}
    @hasanyrole('ADMIN|BODEGA|SUPERVISOR')
        @include('admin.dashboards.scripts._admin_bodega_supervisorjs')
    @endhasanyrole

    @hasanyrole('PERSONAL|COMPRAS|ASISTENTE')
        @include('admin.dashboards.scripts._personal_compras__asistente_js')
    @endrole
@stop
