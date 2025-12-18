@extends('adminlte::page')

@section('content_header')
    <h1 class="">
        <i class="fas fa-edit"></i> <b>Editar Bodega</b>
    </h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-success">
                <div class="card-header">
                    <h3 class="card-title">Edición del formulario</h3>
                </div>

                <div class="card-body">
                    <form id="form-edit-bodega" action="{{ route('admin.bodegas.update', $bodega->id) }}" method="post">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <!-- Nombre -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="nombre">Nombre de la Bodega <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                        </div>
                                        <input type="text" class="form-control" name="nombre" id="nombre"
                                            value="{{ old('nombre', $bodega->nombre) }}" placeholder="Escriba aquí..."
                                            {{ $bodega->nombre == 'BODEGA MATRIZ' ? 'readonly' : '' }}
                                            required>
                                    </div>
                                    @error('nombre')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <!-- Número de Perchas -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="numero_perchas">Número de Perchas <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-boxes"></i></span>
                                        </div>
                                        <input type="number" class="form-control" name="numero_perchas" id="numero_perchas"
                                            value="{{ old('numero_perchas', $bodega->numero_perchas) }}" min="0"
                                            required>
                                    </div>
                                    @error('numero_perchas')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <!-- Número de Zonas -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="numero_zonas">Número de Zonas <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-th-large"></i></span>
                                        </div>
                                        <input type="number" class="form-control" name="numero_zonas" id="numero_zonas"
                                            value="{{ old('numero_zonas', $bodega->numero_zonas) }}" min="0"
                                            required>
                                    </div>
                                    @error('numero_zonas')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <!-- Estado -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="estado">Estado <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-toggle-on"></i></span>
                                        </div>
                                        <select name="estado" id="estado" class="form-control" required>
                                            <option value="" disabled>Seleccione una opción</option>
                                            <option value="1"
                                                {{ old('estado', $bodega->estado) == 1 ? 'selected' : '' }}>Activo</option>
                                            <option value="0"
                                                {{ old('estado', $bodega->estado) == 0 ? 'selected' : '' }}>Inactivo
                                            </option>
                                        </select>
                                    </div>
                                    @error('estado')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Dirección -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="direccion">Dirección</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                        </div>
                                        <input type="text" class="form-control" name="direccion" id="direccion"
                                            value="{{ old('direccion', $bodega->direccion) }}"
                                            placeholder="Escriba aquí...">
                                    </div>
                                    @error('direccion')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ route('admin.bodegas.index') }}" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-success">Actualizar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        document.getElementById('form-edit-bodega').addEventListener('submit', function(e) {
            let perchasActuales = {{ $bodega->numero_perchas }};
            let zonasActuales = {{ $bodega->numero_zonas }};

            let perchasIngresadas = parseInt(document.getElementById('numero_perchas').value);
            let zonasIngresadas = parseInt(document.getElementById('numero_zonas').value);

            if (perchasIngresadas < perchasActuales) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Error en Números de Perchas',
                    text: 'No puede ingresar un número menor al actual (' + perchasActuales + ').'
                });
                return;
            }

            if (zonasIngresadas < zonasActuales) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Error en Números de Zonas',
                    text: 'No puede ingresar un número menor al actual (' + zonasActuales + ').'
                });
                return;
            }
        });
    </script>
@stop
