<?php

namespace App\Http\Controllers;

use App\Models\Devolucion;
use App\Models\DevolucionDetalle;
use App\Models\SolicitudSuministro;
use App\Models\Bodega;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class DevolucionController extends Controller
{
    /**
     * Mostrar listado de devoluciones
     */
    public function index()
    {
        $devoluciones = Devolucion::with([
            'solicitudSuministro',
            'usuario.departamento',
            'responsable',
            'detalles.item'
        ])
            ->latest()
            ->get();

        return view('admin.devoluciones.index', compact('devoluciones'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        // Obtener solo solicitudes despachadas
        $solicitudes = SolicitudSuministro::with(['detalles.item', 'detalles.bodega'])
            ->where('estado', 'Despachado')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $fecha_hoy = date('Y-m-d');

        return view('admin.devoluciones.create', compact('solicitudes', 'fecha_hoy'));
    }

    /**
     * Obtener detalles de una solicitud (AJAX)
     */
    public function getDetallesSolicitud($id)
    {
        try {
            $solicitud = SolicitudSuministro::with([
                'detalles.item.marca',
                'detalles.item.unidadMedida',
                'detalles.bodega'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'detalles' => $solicitud->detalles->map(function ($detalle) {
                    return [
                        'id' => $detalle->id,
                        'item_id' => $detalle->item_id,
                        'item_nombre' => $detalle->item->nombre,
                        'item_codigo' => $detalle->item->codigo,
                        'marca' => $detalle->item->marca->nombre ?? 'N/A',
                        'unidad' => $detalle->item->unidadMedida->nombre ?? 'N/A',
                        'bodega_id' => $detalle->bodega_id,
                        'bodega_nombre' => $detalle->bodega->nombre,
                        'cantidad_solicitada' => $detalle->cantidad,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los detalles: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guardar nueva devolución
     */
    /**
     * Guardar nueva devolución
     */
    public function store(Request $request)
    {
        $request->validate([
            'solicitud_suministro_id' => 'required|exists:solicitud_suministros,id',
            'fecha_devolucion' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*' => 'required|exists:items,id',
            'cantidades_devueltas' => 'required|array|min:1',
            'cantidades_devueltas.*' => 'required|integer|min:1',
            'cantidades_solicitadas' => 'required|array|min:1',
            'motivos' => 'required|array|min:1',
            'motivos.*' => 'required|string|min:10|max:500',
            'bodegas_origen' => 'required|array|min:1',
        ], [
            'items.required' => 'Debe seleccionar al menos un ítem para devolver',
            'motivos.*.min' => 'El motivo debe tener al menos 10 caracteres',
            'cantidades_devueltas.*.min' => 'La cantidad debe ser mayor a 0',
        ]);

        try {
            $devolucion = DB::transaction(function () use ($request) {

                // Validar cantidades
                foreach ($request->items as $index => $item_id) {
                    $cantidadDevuelta = (int) $request->cantidades_devueltas[$index];
                    $cantidadSolicitada = (int) $request->cantidades_solicitadas[$index];

                    if ($cantidadDevuelta > $cantidadSolicitada) {
                        throw new \Exception("La cantidad a devolver no puede ser mayor a la cantidad solicitada originalmente.");
                    }
                }

                // Validar que los ítems no tengan devoluciones ya procesadas o en revisión
                foreach ($request->items as $item_id) {

                    $existeDevolucion = DevolucionDetalle::where('item_id', $item_id)
                        ->whereHas('devolucion', function ($query) {
                            $query->whereNotNull('estado');
                        })
                        ->exists();

                    if ($existeDevolucion) {
                        throw new \Exception(
                            'Uno de los ítems seleccionados ya tiene una devolución registrada y no puede volver a devolverse.'
                        );
                    }
                }


                // Crear devolución con estado "En Revisión"
                $devolucion = Devolucion::create([
                    'solicitud_suministro_id' => $request->solicitud_suministro_id,
                    'user_id' => Auth::id(),
                    'fecha_devolucion' => $request->fecha_devolucion,
                    'estado' => 'En Revisión',

                ]);

                // Generar código
                $codigo = 'DEV-' . str_pad($devolucion->id, 6, '0', STR_PAD_LEFT);
                $devolucion->update(['codigo' => $codigo]);

                // Crear detalles
                foreach ($request->items as $index => $item_id) {
                    DevolucionDetalle::create([
                        'devolucion_id' => $devolucion->id,
                        'item_id' => $item_id,
                        'bodega_origen_id' => $request->bodegas_origen[$index],
                        'cantidad_solicitada' => $request->cantidades_solicitadas[$index],
                        'cantidad_devuelta' => $request->cantidades_devueltas[$index],
                        'motivo' => $request->motivos[$index],
                    ]);
                }

                return $devolucion;
            });

            // Cargar relaciones para el PDF
            $devolucion->load([
                'usuario.departamento',
                'solicitudSuministro',
                'detalles.item.marca',
                'detalles.item.unidadMedida',
                'detalles.bodegaOrigen'
            ]);

            // Generar PDF
            $pdf = PDF::loadView('admin.devoluciones.pdf', [
                'devolucion' => $devolucion,
                'fechaHoy' => date('d/m/Y')
            ])->setPaper('a4', 'portrait');

            Log::info('Devolución creada', [
                'user_id' => Auth::id(),
                'devolucion_id' => $devolucion->id,
                'codigo' => $devolucion->codigo,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Devolución registrada correctamente',
                'pdf_base64' => base64_encode($pdf->output()),
                'filename' => $devolucion->codigo . '.pdf'
            ]);

        } catch (\Exception $e) {
            Log::error('Error al crear devolución', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Ver detalle de devolución (para bodegueros)
     */
    public function revisar($id)
    {
        $devolucion = Devolucion::with([
            'usuario.departamento',
            'responsable',
            'solicitudSuministro',
            'detalles.item.marca',
            'detalles.item.unidadMedida',
            'detalles.bodegaOrigen'
        ])->findOrFail($id);

        // Solo bodegueros pueden revisar
        if (!auth()->user()->hasRole('BODEGA')) {
            abort(403, 'No tiene permisos para acceder a esta página');
        }

        if ($devolucion->estado !== 'En Revisión') {
            return redirect()
                ->route('admin.devoluciones.index')
                ->with('mensaje', 'Esta devolución ya fue procesada.')
                ->with('icono', 'warning');
        }

        return view('admin.devoluciones.revisar', compact('devolucion'));
    }

    /**
     * Procesar devolución (mantiene items en bodega origen)
     */
    public function procesar(Request $request, $id)
    {
        $request->validate([
            'observacion' => 'nullable|string|max:1000',
        ]);

        try {
            $devolucion = Devolucion::findOrFail($id);

            if ($devolucion->estado !== 'En Revisión') {
                throw new \Exception('Esta devolución ya fue procesada.');
            }

            $devolucion->update([
                'estado' => 'Procesado',
                'observacion' => $request->observacion,
                'responsable_id' => Auth::id(),
            ]);

            Log::info('Devolución procesada', [
                'user_id' => Auth::id(),
                'devolucion_id' => $devolucion->id,
            ]);

            return redirect()
                ->route('admin.devoluciones.index')
                ->with('mensaje', 'Devolución procesada correctamente.')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('mensaje', 'Error: ' . $e->getMessage())
                ->with('icono', 'error');
        }
    }

    /**
     * No procesar devolución (mueve items a bodega de devoluciones)
     */
    public function noProcesar(Request $request, $id)
    {
        $request->validate([
            'observacion' => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $devolucion = Devolucion::with('detalles')->findOrFail($id);

                if ($devolucion->estado !== 'En Revisión') {
                    throw new \Exception('Esta devolución ya fue procesada.');
                }

                // Buscar o crear bodega de devoluciones
                $bodegaDevolucion = Bodega::firstOrCreate(
                    ['nombre' => 'BODEGA DEVOLUCIONES'],
                    [
                        'estado' => 1,
                        'id_auditoria' => Auth::id()
                    ]
                );

                // Mover items a bodega de devoluciones
                foreach ($devolucion->detalles as $detalle) {
                    // Restar del inventario origen
                    DB::table('inventarios')
                        ->where('item_id', $detalle->item_id)
                        ->where('bodega_id', $detalle->bodega_origen_id)
                        ->decrement('stock', $detalle->cantidad_devuelta);

                    // Sumar a bodega de devoluciones
                    $inventarioDevolucion = DB::table('inventarios')
                        ->where('item_id', $detalle->item_id)
                        ->where('bodega_id', $bodegaDevolucion->id)
                        ->first();

                    if ($inventarioDevolucion) {
                        DB::table('inventarios')
                            ->where('id', $inventarioDevolucion->id)
                            ->increment('stock', $detalle->cantidad_devuelta);
                    } else {
                        DB::table('inventarios')->insert([
                            'bodega_id' => $bodegaDevolucion->id,
                            'item_id' => $detalle->item_id,
                            'stock' => $detalle->cantidad_devuelta,
                            'id_auditoria' => Auth::id(),
                            'estado' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $devolucion->update([
                    'estado' => 'No Procesado',
                    'observacion' => $request->observacion,
                    'responsable_id' => Auth::id(),
                ]);
            });

            return redirect()
                ->route('admin.devoluciones.index')
                ->with('mensaje', 'Devolución no procesada. Los ítems se movieron a BODEGA DEVOLUCIONES.')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            Log::error('Error al no procesar devolución', [
                'devolucion_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('mensaje', 'Error: ' . $e->getMessage())
                ->with('icono', 'error');
        }
    }
    /**
     * Ver detalle de devolución
     */
    public function show($id)
    {
        $devolucion = Devolucion::with([
            'usuario.departamento',
            'responsable',
            'solicitudSuministro',
            'detalles.item.marca',
            'detalles.item.unidadMedida',
            'detalles.bodegaOrigen'
        ])->findOrFail($id);

        return view('admin.devoluciones.show', compact('devolucion'));
    }


    /**
     * Generar PDF de devolución
     */
    public function generarPDF($id)
    {
        $devolucion = Devolucion::with([
            'usuario.departamento',
            'responsable',
            'solicitudSuministro',
            'detalles.item.marca',
            'detalles.item.unidadMedida',
            'detalles.bodegaOrigen'
        ])->findOrFail($id);

        $pdf = PDF::loadView('admin.devoluciones.pdf', [
            'devolucion' => $devolucion,
            'fechaHoy' => date('d/m/Y')
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($devolucion->codigo . '.pdf');
    }
}