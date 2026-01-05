<?php

namespace App\Http\Controllers;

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
        // Obtenemos productos con stock para que el usuario sepa qué hay disponible
        $productos = Item::with(['marca', 'unidadMedida'])
            ->where('estado', '1')
            ->withSum('inventarios as stock_total', 'stock')
            ->get();

        $fecha_hoy = date('Y-m-d');

        return view('admin.solicitudes.suministros.create', compact('productos', 'fecha_hoy'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*' => 'required|exists:items,id',
            'cantidades' => 'required|array|min:1',
            'cantidades.*' => 'required|integer|min:1',
            'fecha_solicitud' => 'required|date',
            'descripcion' => 'nullable|string',
        ]);

        try {
            $solicitud = DB::transaction(function () use ($request) {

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
                        'cantidad' => $request->cantidades[$index],
                    ]);
                }

                return $solicitud;
            });

            $solicitud->load(['usuario', 'detalles.item']);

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
                'text' => 'Ocurrió un error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SolicitudSuministro $solicitudSuministro)
    {
        //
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
