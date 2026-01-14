<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Item;
use App\Models\SolicitudSuministro;
use App\Models\SolicitudSuministroDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class SolicitudSuministroController extends Controller
{

    public function create()
    {
        // Obtenemos productos filtrando el stock SUMADO SOLO de Bodega Matriz
        $productos = Item::with(['marca', 'unidadMedida'])
            ->where('estado', '1')
            ->withSum([
                'inventarios as stock_matriz' => function ($query) {
                    $query->whereHas('bodega', function ($q) {
                        $q->whereRaw('UPPER(nombre) = ?', ['BODEGA MATRIZ']);
                    });
                }
            ], 'stock')
            ->withCount([
                'inventarios as existe_en_matriz' => function ($query) {
                    $query->whereHas('bodega', function ($q) {
                        $q->whereRaw('UPPER(nombre) = ?', ['BODEGA MATRIZ']);
                    })->whereNotNull('ubicacion_id');
                }
            ])
            ->get();

        $bodegasDestino = Bodega::where('estado', '1')
            ->get();

        $fecha_hoy = date('Y-m-d');

        return view(
            'admin.solicitudes.suministros.create',
            compact('productos', 'bodegasDestino', 'fecha_hoy')
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*' => 'required|exists:items,id',
            'cantidades' => 'required|array|min:1',
            'cantidades.*' => 'required|integer|min:1',
            'bodegas_destino' => 'required|array|min:1',
            'bodegas_destino.*' => 'required|exists:bodegas,id',
            'fecha_solicitud' => 'required|date',
            'descripcion' => 'nullable|string',
            'codigo_operacion' => 'nullable|string|min:4',
        ]);

        // Validación personalizada del formato despues del guion
        if ($request->filled('codigo_operacion')) {
            $partes = explode('-', $request->codigo_operacion);

            if (count($partes) !== 2 || strlen($partes[1]) !== 6) {
                return response()->json([
                    'icon' => 'error',
                    'title' => 'Formato de Código Inválido',
                    'text' => 'El código debe tener un guion y exactamente 6 caracteres después de este (Ej: OP-000001).'
                ], 422);
            }
        }

        try {
            $solicitud = DB::transaction(function () use ($request) {

                foreach ($request->items as $index => $item_id) {
                    $bodega_id = $request->bodegas_destino[$index];
                    $cantidad_pedida = (int) $request->cantidades[$index];

                    $stockActual = DB::table('inventarios')
                        ->where('item_id', $item_id)
                        ->where('bodega_id', $bodega_id)
                        ->value('stock') ?? 0;

                    if ($cantidad_pedida > $stockActual) {
                        $itemNombre = Item::find($item_id)->nombre;
                        throw new \Exception("Stock insuficiente para {$itemNombre} en la bodega seleccionada.");
                    }
                }

                // Determinar estado inicial
                $requiereRevision = Item::whereIn('id', $request->items)
                    ->where('autorizaciones', 1)
                    ->exists();

                $estadoInicial = $requiereRevision ? 'Pendiente' : 'Aprobado';

                $solicitud = SolicitudSuministro::create([
                    'user_id' => auth()->id(),
                    'responsable_id' => null,
                    'fecha_solicitud' => $request->fecha_solicitud,
                    'descripcion' => $request->descripcion,
                    'codigo_operacion' => strtoupper($request->codigo_operacion),
                    'estado' => $estadoInicial,
                ]);

                $codigo = 'REQI-' . str_pad($solicitud->id, 6, '0', STR_PAD_LEFT);
                $solicitud->update(['codigo' => $codigo]);

                foreach ($request->items as $index => $item_id) {
                    SolicitudSuministroDetalle::create([
                        'solicitud_id' => $solicitud->id,
                        'item_id' => $item_id,
                        'bodega_id' => $request->bodegas_destino[$index],
                        'cantidad' => $request->cantidades[$index],
                    ]);
                }

                return $solicitud;
            });

            $solicitud->load(['usuario', 'detalles.item', 'detalles.bodega']);

            $pdf = PDF::loadView('admin.solicitudes.suministros.pdf', [
                'solicitud' => $solicitud,
                'fechaHoy' => date('d/m/Y')
            ])->setPaper('a4', 'portrait');

            $mensajeExtra = ($solicitud->estado == 'Pendiente')
                ? 'Su solicitud requiere revisión del supervisor.'
                : 'Su solicitud ha sido aprobada automáticamente.';

            return response()->json([
                'icon' => 'success',
                'title' => '¡Solicitud Generada!',
                'text' => 'El registro se guardó correctamente. ' . $mensajeExtra,
                'pdf_base64' => base64_encode($pdf->output()),
                'filename' => $solicitud->codigo . '.pdf'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'icon' => 'error',
                'title' => 'Error',
                'text' => $e->getMessage()
            ], 422);
        }
    }

    public function despachar(Request $request)
    {
        try {
            $resultado = DB::transaction(function () use ($request) {
                $solicitud = SolicitudSuministro::with(['detalles.item', 'detalles.bodega'])->findOrFail($request->id);

                if ($solicitud->estado === 'Despachado') {
                    throw new \Exception("Esta solicitud ya fue despachada.");
                }

                $notasAuto = ""; // Para registrar si hubo faltantes automáticamente

                foreach ($solicitud->detalles as $detalle) {
                    $bodegaId = $detalle->bodega_id;
                    $cantidadPedida = $detalle->cantidad;

                    $inventario = DB::table('inventarios')
                        ->where('item_id', $detalle->item_id)
                        ->where('bodega_id', $bodegaId)
                        ->first();

                    // Si no hay registro o el stock es 0, saltamos este producto
                    if (!$inventario || $inventario->stock <= 0) {
                        $notasAuto .= "- {$detalle->item->nombre}: No se despachó (Stock 0).\n";
                        continue;
                    }

                    // Determinamos cuánto podemos despachar realmente
                    $cantidadReal = ($inventario->stock >= $cantidadPedida)
                        ? $cantidadPedida
                        : $inventario->stock;

                    if ($cantidadReal < $cantidadPedida) {
                        $notasAuto .= "- {$detalle->item->nombre}: Solo se despacharon {$cantidadReal} de {$cantidadPedida} (Stock insuficiente).\n";
                    }

                    // Descontamos solo lo que había disponible
                    DB::table('inventarios')
                        ->where('id', $inventario->id)
                        ->update([
                            'stock' => $inventario->stock - $cantidadReal,
                            'id_auditoria' => auth()->id(),
                            'updated_at' => now()
                        ]);
                }

                // Concatenamos la observación del usuario con las notas automáticas del sistema
                $observacionFinal = "OBSERVACIÓN USUARIO: " . ($request->observacion ?? 'Ninguna') . "\n\n" .
                    "NOTAS DE SISTEMA:\n" . ($notasAuto ?: "Todo despachado correctamente.");

                $solicitud->update([
                    'estado' => 'Despachado',
                    'responsable_id' => auth()->id(),
                    'observacion_despacho' => $observacionFinal,
                ]);

                return "Proceso completado. Revise las notas de despacho para ver faltantes.";
            });

            return response()->json(['success' => true, 'message' => $resultado]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function aprobacionSuministros()
    {
        $solicitudes_suministro = SolicitudSuministro::with([
            'detalles.item' => function ($query) {
                $query->withSum('inventarios as stock_total', 'stock');
            },
            'usuario.departamento'
        ])->where('estado', 'Pendiente')
            ->latest()
            ->get();

        return view('admin.solicitudes.suministros.aprobarSuministro', compact('solicitudes_suministro'));
    }

    public function getDetalles($id)
    {
        $solicitud = SolicitudSuministro::with([
            'detalles.item.marca',
            'detalles.item.unidadMedida',
            'detalles.item.inventarios'
        ])->find($id);

        if (!$solicitud) {
            return response()->json(['error' => 'Solicitud no encontrada'], 404);
        }

        return response()->json($solicitud->detalles);
    }

    public function destroyDetalle($id)
    {
        try {
            $detalle = SolicitudSuministroDetalle::findOrFail($id);
            $detalle->delete();

            return response()->json([
                'icon' => 'success',
                'title' => '¡Eliminado!',
                'text' => 'El ítem ha sido removido de la solicitud.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'icon' => 'error',
                'title' => 'Error',
                'text' => 'No se pudo eliminar el ítem.'
            ], 500);
        }
    }

    public function aprobar($id)
    {
        try {
            DB::transaction(function () use ($id) {

                $solicitud = SolicitudSuministro::with('detalles')->findOrFail($id);

                $solicitud->update([
                    'estado' => 'Aprobado',
                ]);
            });

            return redirect()->back()->with(['mensaje' => 'La solicitud ha sido aprobada.', 'icono' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->with(['mensaje' => 'Error: ' . $e->getMessage(), 'icono' => 'error']);
        }
    }
}
