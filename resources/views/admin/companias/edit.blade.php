@extends('adminlte::page')

@section('content_header')
    <h1><i class="fas fa-edit"></i> <b>Editar Compañía</b></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h3 class="card-title">Formulario de edición</h3>
                </div>

                <div class="card-body">
                    <form action="{{ url('admin/companias', $compania->id) }}" method="post" enctype="multipart/form-data"
                        id="formularioEdit">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            {{-- Nombre --}}
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre">Nombre de la Compañía <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-industry"></i></span>
                                        </div>
                                        <input type="text" class="form-control"
                                            value="{{ old('nombre', $compania->nombre) }}" name="nombre" required>
                                    </div>
                                    @error('nombre')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- RUC --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="ruc">RUC</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-fingerprint"></i></span>
                                        </div>
                                        <input type="text" class="form-control" value="{{ $compania->ruc }}"
                                            name="ruc" id="ruc" readonly style="background-color: #e9ecef">
                                    </div>
                                </div>
                            </div>

                            {{-- Correo --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="correo">Correo Electrónico</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        </div>
                                        <input type="email" class="form-control"
                                            value="{{ old('correo', $compania->correo) }}" name="correo">
                                    </div>
                                </div>
                            </div>

                            {{-- Estado --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="estado">Estado <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-toggle-on"></i></span>
                                        </div>
                                        <select name="estado" class="form-control" required>
                                            <option value="1"
                                                {{ old('estado', $compania->estado) == '1' ? 'selected' : '' }}>Activo
                                            </option>
                                            <option value="0"
                                                {{ old('estado', $compania->estado) == '0' ? 'selected' : '' }}>Inactivo
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- Dirección --}}
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="direccion">Dirección</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                        </div>
                                        <input type="text" class="form-control"
                                            value="{{ old('direccion', $compania->direccion) }}" name="direccion">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- Logo --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="logo">Cambiar Logo</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-image"></i></span>
                                        </div>
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" name="logo" id="logo"
                                                accept=".jpg,.jpeg,.png">
                                            <label class="custom-file-label" for="logo">Seleccionar nuevo...</label>
                                        </div>
                                    </div>
                                    <small class="text-muted">Si no selecciona nada, se mantendrá el logo actual.</small>
                                    @error('logo')
                                        <br><small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- Previsualización --}}
                            <div class="col-md-3 text-center">
                                <label>Logo actual</label><br>
                                <div id="contenedor-logo">
                                    @if ($compania->logo)
                                        <img id="preview" src="{{ asset('storage/' . $compania->logo) }}" alt="Logo"
                                            style="max-height: 150px; border: 1px solid #ccc; padding: 5px;">
                                        <br>
                                        {{-- Botón para eliminar --}}
                                        <button type="button" class="btn btn-danger btn-sm mt-2"
                                            onclick="eliminarLogoExistente()">
                                            <i class="fas fa-trash"></i> Eliminar Logo
                                        </button>
                                    @else
                                        <img id="preview" src="#" alt="Vista previa"
                                            style="display: none; max-height: 150px; border: 1px dashed #ccc; padding: 5px;">
                                        <p id="no-logo-text" class="text-muted">Sin logo registrado</p>
                                    @endif
                                </div>
                                {{-- Campo oculto para avisar al controlador --}}
                                <input type="hidden" name="eliminar_logo" id="eliminar_logo" value="0">
                            </div>
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ url('admin/companias') }}" class="btn btn-secondary shadow-sm">Cancelar</a>
                                <button type="submit" class="btn btn-success shadow-sm">Actualizar Compañía</button>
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
        // Mantenemos tu lógica de RUC
        document.getElementById('ruc').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '');
            let errorSpan = document.getElementById('ruc-error');
            if (this.value.length > 0 && this.value.length < 13) {
                errorSpan.innerText = 'Faltan ' + (13 - this.value.length) + ' dígitos';
                this.classList.add('is-invalid');
            } else {
                errorSpan.innerText = '';
                this.classList.remove('is-invalid');
            }
        });

        // Previsualización de imagen nueva
        document.getElementById('logo').addEventListener('change', function(e) {
            let fileName = e.target.files[0].name;
            e.target.nextElementSibling.innerText = fileName;

            let reader = new FileReader();
            reader.onload = function(e) {
                let preview = document.getElementById('preview');
                preview.src = e.target.result;
                preview.style.display = 'inline-block';
            };
            reader.readAsDataURL(this.files[0]);
        });

        // Confirmación con SweetAlert2
        document.getElementById('formularioEdit').addEventListener('submit', function(e) {
            e.preventDefault();
            Swal.fire({
                title: '¿Actualizar datos?',
                text: "Se guardarán los cambios realizados",
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, actualizar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });

        function eliminarLogoExistente() {
            Swal.fire({
                title: '¿Desea quitar el logo actual?',
                text: "El logo se borrará permanentemente al actualizar.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Marcamos para eliminar en el controlador
                    document.getElementById('eliminar_logo').value = "1";
                    // Limpiamos la vista previa
                    document.getElementById('contenedor-logo').innerHTML =
                        '<p class="text-danger">Logo marcado para borrar</p>';
                }
            });
        }
    </script>
@stop
