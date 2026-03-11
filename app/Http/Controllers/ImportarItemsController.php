<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ImportarItemsController extends Controller
{
    /**
     * Valores de serie que se consideran "sin serie" y NO se validan como duplicados de serie.
     */
    private const SERIES_IGNORADAS = [
        'N/A',
        'NA',
        'NINGUNA',
        'NONE',
        'NO APLICA',
        'NO SERIE',
        '-',
        '--',
        '---',
        'S/N',
        'SN',
        'SIN SERIE',
        'NO TIENE',
        'NT'
    ];

    /**
     * Devuelve true si la serie es un valor vacío/nulo que no debe validarse.
     */
    private function serieEsVacia(string $serie): bool
    {
        return empty($serie) || in_array(strtoupper(trim($serie)), self::SERIES_IGNORADAS);
    }

    /**
     * Busca la bodega BODEGA MATRIZ (insensible a mayúsculas/minúsculas).
     * Si no existe, retorna null.
     */
    private function getBodegaMatrizId(): ?int
    {
        $bodega = DB::table('bodegas')
            ->whereRaw("UPPER(TRIM(nombre)) = ?", ['BODEGA MATRIZ'])
            ->first();

        return $bodega ? (int) $bodega->id : null;
    }

    /**
     * Muestra la vista de importación.
     */
    public function index()
    {
        return view('admin.Item.importar');
    }

    /**
     * Procesa el batch de filas enviadas desde el frontend.
     * Responde JSON con contadores y avisos.
     */
    public function store(Request $request)
    {
        $rows = $request->input('rows', []);

        $insertados = 0;
        $duplicados_serie = 0;
        $errores = 0;
        $marcas_nuevas = 0;
        $categorias_nuevas = 0;
        $unidades_nuevas = 0;
        $avisos = [];

        $userId = Auth::id();
        $now = Carbon::now();
        $bodegaId = $this->getBodegaMatrizId() ?? 1;

        foreach ($rows as $row) {
            $idx = $row['_idx'] ?? null;
            $nombre = strtoupper(trim($row['nombre'] ?? ''));
            $modelo = strtoupper(trim($row['modelo'] ?? ''));
            $marca = strtoupper(trim($row['marca'] ?? ''));
            $serie = strtoupper(trim($row['serie'] ?? ''));
            $unidad = strtoupper(trim($row['unidad'] ?? ''));
            $categ = strtoupper(trim($row['categ'] ?? ''));
            $desc = trim($row['desc'] ?? '');

            // ── Validaciones mínimas ──────────────────────────────────────
            // serie vacía no se permite — debe venir N/A, S/N, NINGUNA, etc.
            if (!$nombre || !$modelo || !$marca || !$serie || !$unidad || !$categ) {
                $errores++;
                $avisos[] = [
                    'tipo' => 'error',
                    '_idx' => $idx,
                    'serie' => $serie ?: '(vacía)',
                    'msg' => 'Campos obligatorios incompletos — si el ítem no tiene serie use N/A o S/N'
                ];
                continue;
            }

            // ── Verificar duplicado ───────────────────────────────────────
            if (!$this->serieEsVacia($serie)) {
                // Tiene serie: verificar que no exista esa serie exacta en la BD
                $existe = DB::table('items')
                    ->whereRaw('UPPER(TRIM(serie)) = ?', [$serie])
                    ->exists();

                if ($existe) {
                    $duplicados_serie++;
                    $avisos[] = [
                        'tipo' => 'serie',
                        '_idx' => $idx,
                        'serie' => $serie,
                        'msg' => "La serie '{$serie}' ya existe en el sistema"
                    ];
                    continue;
                }
            } else {
                // Sin serie: verificar por nombre + modelo + marca para evitar duplicados
                $marcaReg = DB::table('marcas')
                    ->whereRaw('UPPER(TRIM(nombre)) = ?', [$marca])
                    ->first();

                if ($marcaReg) {
                    $existe = DB::table('items')
                        ->whereRaw('UPPER(TRIM(nombre)) = ?', [$nombre])
                        ->whereRaw('UPPER(TRIM(modelo)) = ?', [$modelo])
                        ->where('marca_id', $marcaReg->id)
                        ->exists();

                    if ($existe) {
                        $duplicados_serie++;
                        $avisos[] = [
                            'tipo' => 'serie',
                            '_idx' => $idx,
                            'serie' => '(sin serie)',
                            'msg' => "Ya existe un ítem con nombre '{$nombre}', modelo '{$modelo}' y marca '{$marca}'"
                        ];
                        continue;
                    }
                }
            }

            // Normalizar serie a null si está vacía o es ignorada
            $serieNormalizada = $this->serieEsVacia($serie) ? null : $serie;

            try {
                DB::beginTransaction();

                // ── Marca: buscar o crear ─────────────────────────────────
                $marcaReg = DB::table('marcas')
                    ->whereRaw('UPPER(TRIM(nombre)) = ?', [$marca])
                    ->first();

                if (!$marcaReg) {
                    $marcaId = DB::table('marcas')->insertGetId([
                        'nombre' => $marca,
                        'estado' => 1,
                        'id_auditoria' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $marcas_nuevas++;
                } else {
                    $marcaId = $marcaReg->id;
                }

                // ── Categoría: buscar o crear ─────────────────────────────
                $categReg = DB::table('categorias')
                    ->whereRaw('UPPER(TRIM(nombre)) = ?', [$categ])
                    ->first();

                if (!$categReg) {
                    $categId = DB::table('categorias')->insertGetId([
                        'nombre' => $categ,
                        'estado' => 1,
                        'id_auditoria' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $categorias_nuevas++;
                } else {
                    $categId = $categReg->id;
                }

                // ── Unidad de medida: buscar por nombre O abreviatura ─────
                $unidadReg = DB::table('unidad_medida')
                    ->where(function ($q) use ($unidad) {
                        $q->whereRaw('UPPER(TRIM(nombre)) = ?', [$unidad])
                            ->orWhereRaw('UPPER(TRIM(abreviatura)) = ?', [$unidad]);
                    })
                    ->first();

                if (!$unidadReg) {
                    $unidadId = DB::table('unidad_medida')->insertGetId([
                        'nombre' => $unidad,
                        'abreviatura' => substr($unidad, 0, 10),
                        'estado' => 1,
                        'id_auditoria' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $unidades_nuevas++;
                } else {
                    $unidadId = $unidadReg->id;
                }

                // ── Generar código correlativo ────────────────────────────
                $ultimoCodigo = DB::table('items')
                    ->orderByRaw('CAST(codigo AS UNSIGNED) DESC')
                    ->value('codigo');

                $nuevoCodigo = str_pad(((int) $ultimoCodigo) + 1, 4, '0', STR_PAD_LEFT);

                // ── Insertar item asignado a BODEGA MATRIZ ────────────────
                DB::table('items')->insert([
                    'codigo' => $nuevoCodigo,
                    'nombre' => $nombre,
                    'modelo' => $modelo,
                    'marca_id' => $marcaId,
                    'serie' => $serieNormalizada,
                    'descripcion' => $desc ?: null,
                    'precio' => 0.00,
                    'cantidad' => 0,
                    'unidad_medida_id' => $unidadId,
                    'estado' => 1,
                    'categoria_id' => $categId,
                    'devolucion' => 0,
                    'autorizaciones' => 0,
                    'bodegas_id' => $bodegaId,
                    'proveedor_id' => null,
                    'id_auditoria' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::commit();
                $insertados++;

            } catch (\Exception $e) {
                DB::rollBack();
                $errores++;
                $avisos[] = [
                    'tipo' => 'error',
                    '_idx' => $idx,
                    'serie' => $serie,
                    'msg' => 'Error interno: ' . $e->getMessage()
                ];
            }
        }

        return response()->json([
            'insertados' => $insertados,
            'duplicados_serie' => $duplicados_serie,
            'errores' => $errores,
            'marcas_nuevas' => $marcas_nuevas,
            'categorias_nuevas' => $categorias_nuevas,
            'unidades_nuevas' => $unidades_nuevas,
            'avisos' => $avisos,
        ]);
    }
}