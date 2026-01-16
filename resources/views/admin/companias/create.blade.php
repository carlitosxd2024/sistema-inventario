@extends('adminlte::page')

@section('content_header')
    <h1><b>Registro de una nueva Compañía</b></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Formulario de registro</h3>
                </div>

                <div class="card-body">
                    <form action="{{ url('admin/companias/create') }}" method="post" enctype="multipart/form-data" id="formularioCompania">
                        @csrf
                        <div class="row">
                            {{-- Nombre de la Compañía --}}
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre">Nombre de la Compañía <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-industry"></i></span>
                                        </div>
                                        <input type="text" class="form-control" value="{{ old('nombre') }}"
                                            name="nombre" placeholder="Nombre legal o comercial..." required>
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
                                    <label for="ruc">RUC <span class="text-danger">*</span></label>

                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-fingerprint"></i></span>
                                        </div>
                                        <input type="text" class="form-control" value="{{ old('ruc') }}"
                                            name="ruc" id="ruc" placeholder="Ingrese 13 dígitos..." minlength="13"
                                            maxlength="13" required>
                                    </div>

                                    <small id="ruc-error" class="text-danger" style="font-weight: bold;"></small>

                                    @error('ruc')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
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
                                        <input type="email" class="form-control" value="{{ old('correo') }}"
                                            name="correo" placeholder="ejemplo@compañia.com">
                                    </div>
                                    @error('correo')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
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
                                            <option value="1" {{ old('estado') == '1' ? 'selected' : '' }}>Activo
                                            </option>
                                            <option value="0" {{ old('estado') == '0' ? 'selected' : '' }}>Inactivo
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
                                        <input type="text" class="form-control" value="{{ old('direccion') }}"
                                            name="direccion" placeholder="Calle principal y secundaria...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">

                            {{-- Logo --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="logo">Logo</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-image"></i></span>
                                        </div>
                                        <div class="custom-file">
                                            {{-- accept limita lo que el usuario ve al abrir la carpeta --}}
                                            <input type="file" class="custom-file-input" name="logo" id="logo"
                                                accept=".jpg,.jpeg,.png">
                                            <label class="custom-file-label" for="logo">Seleccionar PNG o
                                                JPG...</label>
                                        </div>
                                    </div>
                                    <small class="text-muted">Máximo 2MB. Solo formatos JPG y PNG.</small>
                                    @error('logo')
                                        <br><small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- Previsualización del Logo --}}
                            <div class="col-md-3 text-center">
                                <img id="preview" src="#" alt="Vista previa"
                                    style="display: none; max-height: 175px; border: 1px dashed #ccc; padding: 5px;">
                            </div>
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ url('admin/companias') }}" class="btn btn-secondary shadow-sm">Cancelar</a>
                                <button type="submit" class="btn btn-primary shadow-sm">Registrar Compañía</button>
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
        // Lógica para el RUC (Solo números y máximo 13 caracteres)
        document.getElementById('ruc').addEventListener('input', function() {

            this.value = this.value.replace(/\D/g, '');

            let errorSpan = document.getElementById('ruc-error');

            if (this.value.length > 0 && this.value.length < 13) {
                errorSpan.innerText = 'El RUC debe tener exactamente 13 dígitos (Faltan ' + (13 - this.value
                    .length) + ')';
                this.classList.add('is-invalid');
            } else if (this.value.length === 13) {
                errorSpan.innerText = '';
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.value = this.value.slice(0, 13);
            }
        });

        // Previsualización de la imagen y nombre del archivo en el input
        document.getElementById('logo').addEventListener('change', function(e) {
            let fileName = e.target.files[0].name;
            let nextSibling = e.target.nextElementSibling;
            nextSibling.innerText = fileName;

            let reader = new FileReader();
            reader.onload = function(e) {
                let preview = document.getElementById('preview');
                preview.src = e.target.result;
                preview.style.display = 'inline-block';
            };
            reader.readAsDataURL(this.files[0]);
        });

        document.getElementById('formularioCompania').addEventListener('submit', function(e) {
            e.preventDefault(); // Detenemos el envío automático

            let rucValue = document.getElementById('ruc').value;

            if (rucValue.length !== 13) {
                Swal.fire({
                    icon: 'error',
                    title: 'RUC Incompleto',
                    text: 'Por favor, asegúrese de que el RUC tenga exactamente 13 dígitos antes de continuar.',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            Swal.fire({
                title: '¿Está seguro de registrar esta compañía?',
                text: "Verifique que todos los datos sean correctos",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, registrar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    </script>
@stop
