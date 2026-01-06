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
        ]);

        try {
            $solicitud = DB::transaction(function () use ($request) {

                foreach ($request->items as $index => $item_id) {
                    $bodega_id = $request->bodegas_destino[$index];
                    $cantidad_pedida = $request->cantidades[$index];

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

                $solicitud = SolicitudSuministro::with('detalles.item')->findOrFail($request->id);

                if ($solicitud->estado === 'Despachado') {
                    throw new \Exception("Esta solicitud ya fue despachada anteriormente.");
                }

                // 2. Recorrer los productos para descontar stock
                foreach ($solicitud->detalles as $detalle) {
                    $producto = $detalle->item;
                    $cantidadADespachar = $detalle->cantidad;

                    // Verificar stock nuevamente por seguridad (concurrencia)
                    if ($producto->stock_total < $cantidadADespachar) {
                        throw new \Exception("Stock insuficiente para el producto: {$producto->nombre}. Disponible: {$producto->stock_total}");
                    }

                    // 3. Descontar el stock (Ajusta 'stock_total' al nombre de tu columna en la tabla items)
                    $producto->decrement('stock_total', $cantidadADespachar);
                }

                $solicitud->update([
                    'estado' => 'Despachado',
                    'responsable_id' => auth()->id(),
                    'observacion_despacho' => $request->observacion,
                ]);

                return "Solicitud {$solicitud->codigo} despachada con éxito.";
            });

            return response()->json([
                'success' => true,
                'message' => $resultado
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al despachar: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SolicitudSuministro $solicitudSuministro)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SolicitudSuministro $solicitudSuministro)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SolicitudSuministro $solicitudSuministro)
    {
        //
    }
}
