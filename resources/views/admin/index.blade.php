@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Dashboard</h1>
    <hr>
@stop

@section('content')
    <div class="container-fluid">
        <div class="row">

            {{-- Caja de Productos --}}
            {{-- <div class="col-lg-3 col-12">
                <div class="small-box bg-info shadow">
                    <div class="inner">
                        <h3>{{ $total_items }}</h3>
                        <p>Productos Registrados</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <a href="{{ route('admin.Item.index') }}" class="small-box-footer">
                        Ver Inventario <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div> --}}

            {{-- Caja de Bodegas --}}
            {{-- <div class="col-lg-3 col-12">
                <div class="small-box bg-success shadow">
                    <div class="inner">
                        <h3>{{ $total_bodegas }}</h3>
                        <p>Bodegas Activas</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-warehouse"></i>
                    </div>
                    <a href="{{ route('admin.bodegas.index') }}" class="small-box-footer">
                        Gestionar Bodegas <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div> --}}

            {{-- Caja de Compras Pendientes --}}
            {{-- <div class="col-lg-3 col-12">
                <div class="small-box bg-warning shadow">
                    <div class="inner">
                        <h3>{{ $compras_pendientes }}</h3>
                        <p>Compras Pendientes</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <a href="{{ route('admin.solicitudes.index') }}" class="small-box-footer">
                        Revisar Solicitudes <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div> --}}

            {{-- Caja de Suministros Pendientes --}}
            {{-- <div class="col-lg-3 col-12">
                <div class="small-box bg-teal shadow" style="background-color: #17A2B8 !important; color:white;">
                    <div class="inner">
                        <h3>{{ $suministros_pendientes }}</h3>
                        <p>Suministros por Despachar</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-truck-loading"></i>
                    </div>
                    <a href="{{ route('admin.solicitudes.index') }}" class="small-box-footer">
                        Revisar Solicitudes <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div> --}}

        </div>

        <div class="row">
            {{-- 1. Gráfico de Bodegas (Pastel/Doughnut) --}}
            {{-- <div class="col-lg-4 col-md-12">
                <div class="card card-outline card-primary shadow">
                    <div class="card-header border-0">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-boxes mr-1"></i> Variedad por Bodega
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="height: 300px;">
                            <canvas id="itemsBodegaChart"></canvas>
                        </div>
                    </div>
                </div>

            </div> --}}

            {{-- 2. Gráfico de Compras (Barras Horizontales) --}}
            {{-- <div class="col-lg-4 col-md-12">
                <div class="card card-outline card-info shadow">
                    <div class="card-header border-0">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-shopping-cart mr-1"></i> Solicitudes de Compras
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="height: 300px;">
                            <canvas id="comprasEstadoChart"></canvas>
                        </div>
                    </div>
                </div>
            </div> --}}

            {{-- 3. Gráfico de Suministros (Líneas) --}}
            {{-- <div class="col-lg-4 col-md-12">
                <div class="card card-outline card-success shadow">
                    <div class="card-header border-0">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-truck-loading mr-1"></i> Solicitudes de Suministros
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="height: 300px;">
                            <canvas id="suministrosLineChart"></canvas>
                        </div>
                    </div>
                </div>
            </div> --}}
        </div>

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
    <div class="modal fade" id="passwordChangeModal" tabindex="-1" role="dialog"
        aria-labelledby="passwordChangeModalLabel" aria-hidden="true">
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

    <script>
        $(function() {
            var ctx = document.getElementById('itemsBodegaChart').getContext('2d');
            var myChart = new Chart(ctx, {
                type: 'doughnut', // Puedes cambiar a 'bar' si prefieres barras
                data: {
                    labels: {!! json_encode($labels) !!},
                    datasets: [{
                        data: {!! json_encode($counts) !!},
                        backgroundColor: ['#17A2B8', '#28A745', '#FFC107', '#DC3545', '#6C757D'],
                        borderWidth: 1,
                        hoverOffset: 10
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });
        });

        var ctxCompra = document.getElementById('comprasEstadoChart').getContext('2d');
        var comprasChart = new Chart(ctxCompra, {
            type: 'bar',
            data: {
                labels: {!! json_encode($estadosCompra) !!},
                datasets: [{
                    label: 'Cantidad de Solicitudes',
                    data: {!! json_encode($countsCompra) !!},
                    backgroundColor: [
                        '#BDBDBD', // Pendiente - Gris
                        '#8BC34A', // Aprobado - Verde Lima
                        '#F88379', // Rechazado - Coral
                        '#90CAF9' // Recibido - Celeste
                    ],
                    borderRadius: 5
                }]
            },
            options: {
                indexAxis: 'y', // <--- convierte las barras en horizontales
                maintainAspectRatio: false,
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        var ctxSuministro = document.getElementById('suministrosLineChart').getContext('2d');
        var suministrosChart = new Chart(ctxSuministro, {
            type: 'line', // Cambio de radar a línea
            data: {
                labels: {!! json_encode($estadosSuministro) !!},
                datasets: [{
                    label: 'Solicitudes',
                    data: {!! json_encode($countsSuministro) !!},
                    borderColor: '#28A745', // Verde
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true,
                    tension: 0.4, // Esto hace que la línea sea curva y suave
                    pointRadius: 5,
                    pointBackgroundColor: '#28A745'
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>

@stop
