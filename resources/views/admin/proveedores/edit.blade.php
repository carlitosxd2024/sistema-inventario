@extends('adminlte::page')

@section('content_header')
    <h1><i class="fas fa-edit"></i> <b>Editar Proveedor</b></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-success card-outline shadow">
                <div class="card-header">
                    <h3 class="card-title">Edición del formulario</h3>
                </div>

                <div class="card-body">
                    <form action="{{ route('admin.proveedores.update', $proveedor->id) }}" method="post"
                        id="formularioEditar">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            {{-- Nombre del Proveedor --}}
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="nombre">Nombre o Razón Social <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-truck"></i></span>
                                        </div>
                                        <input type="text" class="form-control"
                                            value="{{ old('nombre', $proveedor->nombre) }}" name="nombre" id="nombre"
                                            required>
                                    </div>
                                    @error('nombre')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- RUC --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="ruc">RUC <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        </div>
                                        <input type="text" class="form-control bg-light" value="{{ $proveedor->ruc }}"
                                            id="ruc_visible" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- Teléfono --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="telefono">Teléfono <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        </div>
                                        <input type="text" class="form-control" name="telefono" id="telefono"
                                            value="{{ old('telefono', $proveedor->telefono) }}" maxlength="10" required>
                                    </div>
                                    <small id="tel-error" class="text-danger font-weight-bold"></small>
                                </div>
                            </div>

                            {{-- Correo --}}
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="email">Correo Electrónico</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        </div>
                                        <input type="email" class="form-control" name="email"
                                            value="{{ old('email', $proveedor->email) }}">
                                    </div>
                                </div>
                            </div>

                            {{-- Estado --}}
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="estado">Estado <span class="text-danger">*</span></label>
                                    <select name="estado" class="form-control" required>
                                        <option value="1"
                                            {{ old('estado', $proveedor->estado) == '1' ? 'selected' : '' }}>Activo</option>
                                        <option value="0"
                                            {{ old('estado', $proveedor->estado) == '0' ? 'selected' : '' }}>Inactivo
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- Dirección --}}
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="direccion">Dirección</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                        </div>
                                        <input type="text" class="form-control" name="direccion"
                                            value="{{ old('direccion', $proveedor->direccion) }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ route('admin.proveedores.index') }}"
                                    class="btn btn-secondary shadow-sm">Cancelar</a>
                                <button type="submit" class="btn btn-success shadow-sm">Actualizar Proveedor</button>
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
        // Validación de Teléfono (10 dígitos, solo números)
        document.getElementById('telefono').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '');
            let errorSpan = document.getElementById('tel-error');
            if (this.value.length > 0 && this.value.length < 10) {
                errorSpan.innerText = 'Debe tener 10 dígitos';
                this.classList.add('is-invalid');
            } else {
                errorSpan.innerText = '';
                this.classList.remove('is-invalid');
            }
        });

        // Validación de Nombre (Solo letras y espacios)
        document.getElementById('nombre').addEventListener('input', function() {
            this.value = this.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ \.]/g, '');
        });

        // Confirmación con SweetAlert2
        document.getElementById('formularioEditar').addEventListener('submit', function(e) {
            e.preventDefault();
            let tel = document.getElementById('telefono').value;

            if (tel.length !== 10) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Teléfono Incompleto',
                    text: 'El número de teléfono debe tener 10 dígitos.',
                });
                return;
            }

            Swal.fire({
                title: '¿Guardar cambios?',
                text: "Se actualizará la información del proveedor",
                icon: 'question',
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
    </script>
@stop
