@extends('adminlte::page')

@section('title', 'Crear Departamento')

@section('content_header')
    <h1 class=""><b>Crear Nuevo Departamento</b></h1>
    <hr>
@stop

@section('content')
    <div class="container-fluid">
        <div class="card shadow-lg border-primary">
            <div class="card-header bg-primary text-white">
                <h4 class="card-title mb-0">
                    <i class="fas fa-calendar-plus"></i> Formulario de Registro de Departamento
                </h4>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.departamentos.store') }}" method="POST" novalidate>
                    @csrf

                    <div class="row">
                        {{-- Columna Izquierda --}}
                        <div class="col-md-6">
                            {{-- Nombre del Departamento --}}
                            <div class="form-group mb-4">
                                <label for="nombre" class="form-label fw-bold">
                                    <i class="fas fa-calendar-alt text-primary"></i> Departamento
                                    <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="nombre" id="departamentos"
                                    class="form-control solo-letras  @error('nombre') is-invalid @enderror"
                                    value="{{ old('nombre') }}" placeholder="Ej: Recursos humano.." required>
                                @error('nombre')
                                    <span class="invalid-feedback"><i class="fas fa-exclamation-circle"></i>
                                        {{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Columna Derecha --}}
                        <div class="col-md-6">
                            {{-- Estado --}}
                            <div class="form-group mb-4">
                                <label for="estado" class="form-label fw-bold">
                                    <i class="fas fa-toggle-on text-primary"></i> Estado
                                    <span class="text-danger">*</span>
                                </label>
                                <select name="estado" id="estado"
                                    class="form-control @error('estado') is-invalid @enderror" required>
                                    <option value="">-- Seleccione el estado --</option>
                                    <option value="1" {{ old('estado') == 1 ? 'selected' : '' }}>Activo</option>
                                    <option value="0" {{ old('estado') == 0 ? 'selected' : '' }}>Inactivo</option>
                                </select>
                                @error('estado')
                                    <span class="invalid-feedback"><i class="fas fa-exclamation-circle"></i>
                                        {{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Botones --}}
                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('admin.departamentos.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Volver
                        </a>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        /* Estilos para enfoque en inputs */
        input:focus,
        select:focus {
            border-color: #0d6efd !important;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        /* Íconos y etiquetas */
        .form-label i {
            margin-right: 6px;
        }

        .card-header i {
            margin-right: 8px;
        }

        /* Botones */
        .btn-outline-secondary:hover {
            background-color: #6c757d;
            color: #fff;
        }

        /* Ajuste general */
        .card {
            border-radius: 10px;
        }

        .card-header {
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
    </style>
@stop
@section('js')
    <script>
        const camposSoloLetras = document.querySelectorAll('.solo-letras');

        camposSoloLetras.forEach(campo => {
            campo.addEventListener('input', function() {
                this.value = this.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, '');
            });
        });
    </script>
@stop
