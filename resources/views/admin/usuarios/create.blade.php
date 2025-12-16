@extends('adminlte::page')

@section('content_header')
    <h1><b>Registro de un nuevo Usuario</b></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Creación del formulario</h3>
                </div>

                <div class="card-body">
                    <form action="{{ url('admin/usuarios/create') }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="">Seleccionar Rol <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-users-cog"></i></span>
                                        </div>
                                        <select id="select-rol" class="form-control">
                                            <option value="">-- Seleccione un rol --</option>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-success" id="btn-agregar-rol"
                                                title="Agregar">
                                                <i class="fas fa-plus-circle"></i>
                                            </button>
                                        </div>
                                    </div>
                                    @error('role')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="">Cédula de Identidad <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                        </div>
                                        <input type="text" class="form-control" value="{{ old('ci') }}"
                                            name="ci" id="ci" placeholder="Escriba aquí..." required>
                                    </div>
                                    <small id="ci-error" style="color:red;"></small>
                                    @error('ci')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="">Nombre del Usuario <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        </div>
                                        <input type="text" class="form-control solo-letras" value="{{ old('name') }}"
                                            name="name" placeholder="Escriba aquí..." required>
                                    </div>
                                    @error('name')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="password">Password <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        </div>
                                        <input type="password" class="form-control" value="{{ old('password') }}"
                                            name="password" id="password" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">
                                                <i class="fa fa-eye-slash toggle-password" toggle="#password"
                                                    style="cursor: pointer;"></i>
                                            </span>
                                        </div>
                                    </div>
                                    @error('password')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="password_confirmation">Password Confirmación <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        </div>
                                        <input type="password" class="form-control"
                                            value="{{ old('password_confirmation') }}" name="password_confirmation"
                                            id="password_confirmation" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">
                                                <i class="fa fa-eye-slash toggle-password" toggle="#password_confirmation"
                                                    style="cursor: pointer;"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="">Email <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        </div>
                                        <input type="email" class="form-control" value="{{ old('email') }}"
                                            name="email" placeholder="Escriba aquí..." required>
                                    </div>
                                    @error('email')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="">Seleccionar Departamento <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-building"></i></span>
                                    </div>
                                    <select id="select-departamento" name="departamentos_id" class="form-control">
                                        <option value="">-- Seleccione un Departamento --</option>
                                        @foreach ($departamentos as $departamento)
                                            <option value="{{ $departamento->id }}"
                                                {{ old('departamentos_id', $usuario->departamentos_id ?? '') == $departamento->id ? 'selected' : '' }}>
                                                {{ $departamento->nombre }}
                                            </option>
                                        @endforeach
                                    </select>

                                </div>
                                @error('departamento')
                                    <small style="color: red">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                        <h5><strong>Roles Seleccionados</strong></h5>
                        <div class="row">
                            <div class="col-md-5">
                                <table class="table table-sm table-striped table-hover table-bordered" id="tabla-roles"
                                    style="width: 100%; table-layout: fixed;">
                                    <thead class="thead-dark text-center">
                                        <tr>
                                            <th style="width: 70%">Rol</th>
                                            <th style="width: 30%">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-center">
                                        <tr id="fila-vacia">
                                            <td colspan="2">No hay roles seleccionados.</td>
                                        </tr>
                                    </tbody>
                                </table>
                                @error('roles')
                                    <small style="color: red" id="error-roles">{{ $message }}</small>
                                @enderror
                            </div>

                        </div>


                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ url('admin/usuarios') }}" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Registrar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #tabla-roles th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 13px;
        }

        #tabla-roles td {
            vertical-align: middle;
            font-size: 14px;
        }

        .table td,
        .table th {
            padding: 0.5rem;
        }

        .btn-sm i {
            margin-right: 5px;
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

        document.addEventListener('DOMContentLoaded', function() {
            const cedulaInput = document.getElementById('ci');
            const errorMsg = document.getElementById('ci-error');

            cedulaInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, ''); // solo números

                if (this.value.length > 10) {
                    this.value = this.value.slice(0, 10); // máximo 10
                }

                validarCedulaTiempoReal(this.value);
            });

            function validarCedulaTiempoReal(cedula) {
                if (cedula.length < 10) {
                    mostrarError('La cédula debe tener 10 dígitos.');
                } else if (!validarCedulaEcuatoriana(cedula)) {
                    mostrarError('La cédula ingresada no es válida.');
                } else {
                    limpiarError();
                }
            }

            function mostrarError(mensaje) {
                errorMsg.textContent = mensaje;
            }

            function limpiarError() {
                errorMsg.textContent = '';
            }

            function validarCedulaEcuatoriana(cedula) {
                if (!/^\d{10}$/.test(cedula)) return false;

                const provincia = parseInt(cedula.substring(0, 2), 10);
                if (provincia < 1 || provincia > 24) return false;

                const digitoVerificador = parseInt(cedula.charAt(9), 10);
                let suma = 0;

                for (let i = 0; i < 9; i++) {
                    let digito = parseInt(cedula.charAt(i), 10);
                    if (i % 2 === 0) {
                        digito *= 2;
                        if (digito > 9) digito -= 9;
                    }
                    suma += digito;
                }

                const resultado = 10 - (suma % 10);
                const digitoCalculado = resultado === 10 ? 0 : resultado;

                return digitoCalculado === digitoVerificador;
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const toggles = document.querySelectorAll('.toggle-password');
            toggles.forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const input = document.querySelector(this.getAttribute('toggle'));
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            });
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectRol = document.getElementById('select-rol');
            const btnAgregarRol = document.getElementById('btn-agregar-rol');
            const tablaRoles = document.getElementById('tabla-roles').querySelector('tbody');
            const filaVacia = document.getElementById('fila-vacia');
            let rolesSeleccionados = [];

            btnAgregarRol.addEventListener('click', function() {
                const rolSeleccionado = selectRol.value;
                const rolTexto = selectRol.options[selectRol.selectedIndex].text;

                if (!rolSeleccionado) return;

                if (rolesSeleccionados.includes(rolSeleccionado)) {
                    alert('Este rol ya fue seleccionado.');
                    return;
                }

                rolesSeleccionados.push(rolSeleccionado);

                // Oculta la fila "no hay roles"
                if (filaVacia) filaVacia.style.display = 'none';

                const fila = document.createElement('tr');
                fila.innerHTML = `
            <td>${rolTexto}</td>
            <td>
                <button type="button" class="btn btn-danger btn-sm eliminar-rol" data-rol="${rolSeleccionado}">
                    <i class="fas fa-trash-alt"></i> Eliminar
                </button>
                <input type="hidden" name="roles[]" value="${rolSeleccionado}">
            </td>
        `;
                tablaRoles.appendChild(fila);
            });

            tablaRoles.addEventListener('click', function(e) {
                if (e.target.closest('.eliminar-rol')) {
                    const boton = e.target.closest('.eliminar-rol');
                    const rol = boton.getAttribute('data-rol');

                    rolesSeleccionados = rolesSeleccionados.filter(r => r !== rol);
                    boton.closest('tr').remove();

                    // Si no quedan roles, muestra la fila vacía
                    if (rolesSeleccionados.length === 0 && filaVacia) {
                        filaVacia.style.display = '';
                    }
                }
            });
        });
    </script>

@stop
