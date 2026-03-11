@extends('adminlte::page')

@section('title', 'Importar Items')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-file-import text-primary"></i> Importar Items desde Excel</h1>
        <a href="{{ route('admin.Item.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver a Items
        </a>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">

            {{-- PASO 1 --}}
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="badge badge-primary mr-2">1</span> Seleccione el archivo Excel
                    </h3>
                    {{-- <div class="card-tools">
                        <a id="btn-descargar-plantilla" href="#" class="btn btn-sm btn-success">
                            <i class="fas fa-download"></i> Descargar Plantilla
                        </a>
                    </div> --}}
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Archivo Excel (.xlsx / .xls)</label>
                                <div class="input-group">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="file-excel" accept=".xlsx,.xls">
                                        <label class="custom-file-label" for="file-excel">Elegir archivo...</label>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Columnas requeridas: <strong>nombre, modelo, marca, serie, unidad_de_medida,
                                        categoria</strong> — descripcion es opcional.
                                    Para ítems sin serie use: <code>N/A</code>, <code>S/N</code>, <code>NINGUNA</code>, etc.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PASO 2 - Vista previa --}}
            <div id="step2" style="display:none;">
                <div class="card card-warning card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <span class="badge badge-warning mr-2">2</span> Vista Previa
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-success px-3 py-2"><i class="fas fa-check"></i> Válido</span>&nbsp;
                            <span class="badge badge-danger px-3 py-2"><i class="fas fa-times"></i> Error</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="stats" class="alert alert-info"></div>
                        <div style="max-height:420px;overflow-y:auto;">
                            <table class="table table-sm table-bordered table-hover" id="preview-table">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Nombre</th>
                                        <th>Modelo</th>
                                        <th>Marca</th>
                                        <th>Serie</th>
                                        <th>Unidad Medida</th>
                                        <th>Categoría</th>
                                        <th>Descripción</th>
                                        <th>Estado</th>
                                        <th>Observación</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- PASO 3 --}}
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <span class="badge badge-success mr-2">3</span> Confirmar e Importar
                        </h3>
                    </div>
                    <div class="card-body">
                        <button type="button" id="btn-import" class="btn btn-success btn-lg" style="display:none;">
                            <i class="fas fa-cloud-upload-alt"></i> Importar Items Válidos
                        </button>
                        <a href="{{ route('admin.Item.importar') }}" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <div id="progress-wrap" style="display:none;margin-top:15px;">
                            <div class="progress">
                                <div id="pbar"
                                    class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                                    role="progressbar" style="width:0%">0%</div>
                            </div>
                            <p id="pmsg" class="text-muted text-center mt-1"></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@stop

@section('css')
    <style>
        .row-ok {
            background-color: #f0fff4 !important;
        }

        .row-err {
            background-color: #fff5f5 !important;
        }

        .badge-valid {
            background: #27ae60;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
        }

        .badge-invalid {
            background: #c0392b;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
        }

        .badge-new {
            background: #e67e22;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
        }

        #preview-table thead th {
            font-size: 11px;
            text-transform: uppercase;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
    <script>
        // ── Columnas esperadas en la plantilla ───────────────────────────────────────
        const COLS = ['nombre', 'modelo', 'marca', 'serie', 'unidad_de_medida', 'categoria'];

        // ── Valores de serie que NO se consideran duplicados ─────────────────────────
        const SERIES_IGNORADAS = [
            'N/A', 'NA', 'NINGUNA', 'NONE', 'NO APLICA', 'NO SERIE',
            '-', '--', '---', 'S/N', 'SN', 'SIN SERIE', 'NO TIENE', 'NT'
        ];

        function serieEsVacia(s) {
            return !s || SERIES_IGNORADAS.includes(s.toUpperCase().trim());
        }

        let parsedRows = [];
        let originalData = null;

        // ── Label del input file ─────────────────────────────────────────────────────
        document.getElementById('file-excel').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.nextElementSibling.textContent = file.name;

            const reader = new FileReader();
            reader.onload = function(evt) {
                originalData = evt.target.result;
                try {
                    const wb = XLSX.read(evt.target.result, {
                        type: 'binary'
                    });
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const raw = XLSX.utils.sheet_to_json(ws, {
                        header: 1,
                        defval: ''
                    });

                    // Buscar fila de encabezados (hasta fila 5)
                    let hRow = -1;
                    for (let i = 0; i < Math.min(raw.length, 5); i++) {
                        const cells = raw[i].map(c => norm(String(c)));
                        if (cells.includes('nombre') && cells.includes('serie')) {
                            hRow = i;
                            break;
                        }
                    }
                    if (hRow === -1) {
                        return Swal.fire({
                            icon: 'error',
                            title: 'Formato inválido',
                            text: 'No se encontró la fila de encabezados. Revise que tenga las columnas: nombre, modelo, marca, serie, unidad_de_medida, categoria.'
                        });
                    }

                    const headers = raw[hRow].map(c => norm(String(c).trim()));
                    const dataRows = raw.slice(hRow + 1).filter(r => r.some(c => String(c).trim() !== ''));

                    // Mapear índices
                    const idx = {};
                    COLS.forEach(col => {
                        idx[col] = headers.findIndex(h => h === col || h === col.replace(/_/g, ' '));
                    });
                    idx['descripcion'] = headers.findIndex(h => h === 'descripcion' || h.includes(
                        'descripcion'));

                    const missing = COLS.filter(c => idx[c] === -1);
                    if (missing.length) {
                        return Swal.fire({
                            icon: 'error',
                            title: 'Columnas faltantes',
                            html: 'Faltan: <strong>' + missing.join(', ') + '</strong>'
                        });
                    }

                    parsedRows = [];
                    const tbody = document.getElementById('tbody');
                    tbody.innerHTML = '';
                    let cntOk = 0,
                        cntErr = 0;

                    // Para detectar series duplicadas DENTRO del mismo Excel
                    const seriesEnExcel = {};

                    dataRows.forEach(function(row, i) {
                        const g = col => String(row[idx[col]] ?? '').trim();

                        const nombre = g('nombre').toUpperCase();
                        const modelo = g('modelo').toUpperCase();
                        const marca = g('marca').toUpperCase();
                        const serie = g('serie').toUpperCase();
                        const unidad = g('unidad_de_medida').toUpperCase();
                        const categ = g('categoria').toUpperCase();
                        const desc = idx['descripcion'] >= 0 ? g('descripcion') : '';

                        const errs = [];
                        if (!nombre) errs.push('Nombre vacío');
                        if (!modelo) errs.push('Modelo vacío');
                        if (!marca) errs.push('Marca vacía');
                        if (!serie) errs.push('Serie vacía — use N/A, S/N o NINGUNA si no aplica');
                        if (!unidad) errs.push('Unidad de medida vacía');
                        if (!categ) errs.push('Categoría vacía');

                        if (serie && !serieEsVacia(serie) && seriesEnExcel[serie] !== undefined)
                            errs.push('Serie duplicada en fila ' + (seriesEnExcel[serie] + 1));

                        const valid = errs.length === 0;

                        if (valid) {
                            if (!serieEsVacia(serie)) seriesEnExcel[serie] = i;
                            cntOk++;
                        } else {
                            cntErr++;
                        }

                        const serieDisplay = serieEsVacia(serie) && serie ?
                            `${esc(serie)} <span style="font-size:10px;color:#888">(sin serie)</span>` :
                            esc(serie);

                        const tr = document.createElement('tr');
                        tr.className = valid ? 'row-ok' : 'row-err';
                        tr.innerHTML = `
                            <td>${i + 1}</td>
                            <td>${esc(nombre)}</td>
                            <td>${esc(modelo)}</td>
                            <td>${esc(marca)}</td>
                            <td>${serieDisplay}</td>
                            <td>${esc(unidad)}</td>
                            <td>${esc(categ)}</td>
                            <td>${esc(desc) || '<span class="text-muted">—</span>'}</td>
                            <td>${valid
                                ? '<span class="badge-valid">✓ Válido</span>'
                                : '<span class="badge-invalid">✗ Error</span>'}</td>
                            <td><small>${valid ? '—' : esc(errs.join(' | '))}</small></td>`;
                        tbody.appendChild(tr);

                        if (valid) {
                            parsedRows.push({
                                _idx: i,
                                nombre,
                                modelo,
                                marca,
                                serie,
                                unidad,
                                categ,
                                desc
                            });
                        }
                    });

                    document.getElementById('stats').innerHTML =
                        `<strong>Total filas:</strong> ${dataRows.length} &nbsp;|&nbsp;` +
                        `<span style="color:#27ae60"><strong>${cntOk}</strong> válidas</span> &nbsp;|&nbsp;` +
                        `<span style="color:#c0392b"><strong>${cntErr}</strong> con errores (serán omitidas)</span>`;

                    document.getElementById('step2').style.display = 'block';
                    document.getElementById('btn-import').style.display = parsedRows.length ? 'inline-block' :
                        'none';

                } catch (ex) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al leer el archivo',
                        text: ex.message
                    });
                }
            };
            reader.readAsBinaryString(file);
        });

        // ── Botón importar ───────────────────────────────────────────────────────────
        document.getElementById('btn-import').addEventListener('click', function() {
            if (!parsedRows.length) return;

            Swal.fire({
                title: '¿Confirmar importación?',
                html: `Se importarán <strong>${parsedRows.length}</strong> item(s).`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, importar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#27ae60'
            }).then(res => {
                if (!res.isConfirmed) return;

                this.disabled = true;
                document.getElementById('progress-wrap').style.display = 'block';

                const pbar = document.getElementById('pbar');
                const pmsg = document.getElementById('pmsg');
                const BATCH = 30;
                let done = 0;
                const total = parsedRows.length;
                const r = {
                    insertados: 0,
                    duplicados_serie: 0,
                    errores: 0,
                    marcas_nuevas: 0,
                    categorias_nuevas: 0,
                    unidades_nuevas: 0
                };
                const avisos = [];
                const filasConError = []; // filas que el servidor rechazó

                // ── Genera y descarga el Excel de resultado ──────────────────────────
                function generarExcelResultado(hayErrores) {
                    if (!originalData) return;

                    const wbOrig = XLSX.read(originalData, {
                        type: 'binary'
                    });
                    const wsOrig = wbOrig.Sheets[wbOrig.SheetNames[0]];
                    const rawOrig = XLSX.utils.sheet_to_json(wsOrig, {
                        header: 1,
                        defval: ''
                    });

                    // Encontrar fila de encabezado
                    let hRow = -1;
                    for (let i = 0; i < Math.min(rawOrig.length, 5); i++) {
                        const cells = rawOrig[i].map(c => norm(String(c)));
                        if (cells.includes('nombre') && cells.includes('serie')) {
                            hRow = i;
                            break;
                        }
                    }
                    if (hRow === -1) return;

                    // Construir sets de índices con error e índices OK
                    const idxErr = new Set(filasConError.map(f => f._idx));
                    const idxOk = new Set(parsedRows.filter(p => !idxErr.has(p._idx)).map(p => p._idx));

                    // Estilos
                    const estiloOk = {
                        fill: {
                            fgColor: {
                                rgb: 'C6EFCE'
                            }
                        },
                        font: {
                            bold: false,
                            color: {
                                rgb: '276221'
                            }
                        }
                    };
                    const estiloErr = {
                        fill: {
                            fgColor: {
                                rgb: 'FFC7CE'
                            }
                        },
                        font: {
                            bold: false,
                            color: {
                                rgb: '9C0006'
                            }
                        }
                    };
                    const estiloHdr = {
                        fill: {
                            fgColor: {
                                rgb: '2E75B6'
                            }
                        },
                        font: {
                            bold: true,
                            color: {
                                rgb: 'FFFFFF'
                            }
                        }
                    };

                    // Agregar columna RESULTADO a cada fila
                    const newData = rawOrig.map((row, ri) => {
                        const nr = [...row];
                        if (ri === hRow) {
                            nr.push('RESULTADO');
                        } else if (ri > hRow) {
                            const rowIdx = ri - hRow - 1;
                            const fe = filasConError.find(f => f._idx === rowIdx);
                            if (fe) {
                                nr.push('ERROR: ' + fe.motivo);
                            } else if (idxOk.has(rowIdx)) {
                                nr.push('IMPORTADO OK');
                            } else {
                                nr.push('OMITIDO (error previo)');
                            }
                        } else {
                            nr.push('');
                        }
                        return nr;
                    });

                    const wsNew = XLSX.utils.aoa_to_sheet(newData);
                    const totalCols = newData[hRow]?.length ?? 1;

                    // Aplicar estilos fila por fila
                    newData.forEach((row, ri) => {
                        // Encabezado
                        if (ri === hRow) {
                            for (let c = 0; c < totalCols; c++) {
                                const ref = XLSX.utils.encode_cell({
                                    r: ri,
                                    c
                                });
                                if (!wsNew[ref]) wsNew[ref] = {
                                    v: row[c] ?? '',
                                    t: 's'
                                };
                                wsNew[ref].s = estiloHdr;
                            }
                            return;
                        }
                        if (ri < hRow) return;

                        const rowIdx = ri - hRow - 1;
                        const estilo = idxErr.has(rowIdx) ? estiloErr : idxOk.has(rowIdx) ?
                            estiloOk : null;

                        if (estilo) {
                            for (let c = 0; c < totalCols; c++) {
                                const ref = XLSX.utils.encode_cell({
                                    r: ri,
                                    c
                                });
                                if (!wsNew[ref]) wsNew[ref] = {
                                    v: '',
                                    t: 's'
                                };
                                wsNew[ref].s = estilo;
                            }
                        }
                    });

                    // Ajustar ancho de columnas automáticamente
                    wsNew['!cols'] = newData[hRow].map((h, ci) => {
                        const maxLen = newData.reduce((max, row) => {
                            return Math.max(max, String(row[ci] ?? '').length);
                        }, String(h).length);
                        return {
                            wch: Math.min(maxLen + 2, 40)
                        };
                    });

                    const wbNew = XLSX.utils.book_new();
                    XLSX.utils.book_append_sheet(wbNew, wsNew, 'Resultado');

                    // ── Nombre del archivo según resultado ───────────────────────────
                    if (hayErrores) {
                        XLSX.writeFile(wbNew, 'items_ERRORES.xlsx');
                    } else {
                        XLSX.writeFile(wbNew, 'plantilla_verificacion.xlsx');
                    }
                }

                // ── Muestra el resumen final y descarga el Excel ─────────────────────
                function mostrarResumen() {
                    pbar.style.width = '100%';
                    pbar.textContent = '100%';

                    const hayErrores = filasConError.length > 0 || r.duplicados_serie > 0 || r.errores > 0;

                    // Siempre generar Excel de resultado
                    generarExcelResultado(hayErrores);

                    let icon = 'success',
                        title = 'Importación finalizada';
                    if (r.insertados === 0 && r.duplicados_serie > 0) {
                        icon = 'warning';
                        title = 'Series ya existentes';
                    }
                    if (r.errores > 0 && r.insertados === 0) {
                        icon = 'error';
                        title = 'Error en importación';
                    }
                    if (r.insertados > 0 && hayErrores) {
                        icon = 'info';
                        title = 'Importación parcial';
                    }

                    const archivoDescargado = hayErrores ?
                        `<br><small style="color:#c0392b">⬇️ Se descargó <b>items_ERRORES.xlsx</b> con el detalle de los errores</small>` :
                        `<br><small style="color:#27ae60">⬇️ Se descargó <b>plantilla_verificacion.xlsx</b> con todos los items importados</small>`;

                    Swal.fire({
                        icon,
                        title,
                        html: `✅ Insertados: <strong>${r.insertados}</strong> &nbsp;|&nbsp;` +
                            `🏷️ Marcas nuevas: <strong>${r.marcas_nuevas}</strong> &nbsp;|&nbsp;` +
                            `📁 Categorías nuevas: <strong>${r.categorias_nuevas}</strong> &nbsp;|&nbsp;` +
                            `📏 Unidades nuevas: <strong>${r.unidades_nuevas}</strong> &nbsp;|&nbsp;` +
                            `⚠️ Serie duplicada: <strong>${r.duplicados_serie}</strong> &nbsp;|&nbsp;` +
                            `❌ Errores: <strong>${r.errores}</strong>` +
                            archivoDescargado,
                        confirmButtonColor: '#3085d6'
                    }).then(() => {
                        window.location = '{{ route('admin.Item.index') }}';
                    });
                }

                // ── Loop por batches ─────────────────────────────────────────────────
                function next() {
                    if (done >= total) {
                        // Si hubo avisos del servidor, mostrarlos antes del resumen
                        if (avisos.length) {
                            const listaHTML = avisos.map(a =>
                                `• <strong>${esc(a.serie || '—')}</strong>: ${esc(a.msg)}`
                            ).join('<br>');
                            Swal.fire({
                                icon: 'warning',
                                title: `${avisos.length} registro(s) omitido(s) por el servidor`,
                                html: `<div style="text-align:left;font-size:13px;max-height:260px;overflow-y:auto;">${listaHTML}</div>`,
                                confirmButtonColor: '#f39c12'
                            }).then(() => mostrarResumen());
                        } else {
                            mostrarResumen();
                        }
                        return;
                    }

                    const batch = parsedRows.slice(done, done + BATCH);
                    const pct = Math.round((done / total) * 100);
                    pbar.style.width = pct + '%';
                    pbar.textContent = pct + '%';
                    pmsg.textContent =
                        `Procesando ${done + 1}–${Math.min(done + BATCH, total)} de ${total}...`;

                    fetch('{{ route('admin.Item.importar.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                rows: batch
                            })
                        })
                        .then(resp => resp.text())
                        .then(text => {
                            let data;
                            try {
                                data = JSON.parse(text);
                            } catch (e) {
                                return Swal.fire({
                                    icon: 'error',
                                    title: 'Error del servidor',
                                    html: '<pre style="font-size:10px;max-height:250px;overflow:auto;text-align:left">' +
                                        esc(text) + '</pre>'
                                });
                            }

                            r.insertados += data.insertados || 0;
                            r.duplicados_serie += data.duplicados_serie || 0;
                            r.errores += data.errores || 0;
                            r.marcas_nuevas += data.marcas_nuevas || 0;
                            r.categorias_nuevas += data.categorias_nuevas || 0;
                            r.unidades_nuevas += data.unidades_nuevas || 0;

                            if (data.avisos && data.avisos.length) {
                                data.avisos.forEach(a => {
                                    avisos.push(a);
                                    // Registrar como fila con error para el Excel
                                    const fila = parsedRows.find(p => p._idx === a._idx);
                                    if (fila) filasConError.push({
                                        ...fila,
                                        motivo: a.msg
                                    });
                                });
                            }

                            done += BATCH;
                            next();
                        })
                        .catch(err => Swal.fire({
                            icon: 'error',
                            title: 'Error de red',
                            text: err.message
                        }));
                }

                next();
            });
        });

        // ── Descarga plantilla ───────────────────────────────────────────────────────
        document.getElementById('btn-descargar-plantilla').addEventListener('click', function(e) {
            e.preventDefault();
            const ws = XLSX.utils.aoa_to_sheet([
                ['PLANTILLA ITEMS'],
                ['nombre', 'modelo', 'marca', 'serie', 'unidad_de_medida', 'categoria', 'descripcion'],
                ['Laptop Pro 15', 'LP-2024', 'ASUS', 'SN-00001', 'UNIDAD', 'TECNOLOGIA',
                    'Laptop de alto rendimiento'
                ],
                ['Silla Ergonómica', 'SE-200', 'STANLEY', 'N/A', 'UNIDAD', 'MUEBLES', ''],
            ]);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Items');
            XLSX.writeFile(wb, 'plantilla_items.xlsx');
        });

        // ── Helpers ──────────────────────────────────────────────────────────────────
        function norm(s) {
            return String(s ?? '')
                .replace(/[áàâäã]/g, 'a').replace(/[ÁÀÂÄÃ]/g, 'A')
                .replace(/[éèêë]/g, 'e').replace(/[ÉÈÊË]/g, 'E')
                .replace(/[íìîï]/g, 'i').replace(/[ÍÌÎÏ]/g, 'I')
                .replace(/[óòôöõ]/g, 'o').replace(/[ÓÒÔÖÕ]/g, 'O')
                .replace(/[úùûü]/g, 'u').replace(/[ÚÙÛÜ]/g, 'U')
                .replace(/[ñÑ]/g, 'N').replace(/[çÇ]/g, 'C')
                .replace(/[^A-Za-z0-9\s_]/g, '')
                .replace(/\s+/g, ' ').trim().toLowerCase();
        }

        function esc(s) {
            return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }
    </script>
@stop
