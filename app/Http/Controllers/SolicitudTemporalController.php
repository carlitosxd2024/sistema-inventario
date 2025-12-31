<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\SolicitudTemporal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class SolicitudTemporalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $bodegas = Bodega::where('estado', '1')->get();
        $fecha_hoy = date('Y-m-d');

        return view('admin.solicitudes.temporal.create', compact('bodegas', 'fecha_hoy'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $fecha_actual = date('Y-m-d');

        $request->validate([
            'bodega_id' => 'required|exists:bodegas,id',
            'fecha_inicio' => 'required|date|after_or_equal:' . $fecha_actual,
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'descripcion' => 'required|string|min:10',
        ]);

        try {
            //Ejecutamos la transacción solo para la base de datos
            $solicitud = DB::transaction(function () use ($request) {
                $solicitud = SolicitudTemporal::create([
                    'user_id' => auth()->id(),
                    'bodega_id' => $request->bodega_id,
                    'fecha_inicio' => $request->fecha_inicio,
                    'fecha_fin' => $request->fecha_fin,
                    'descripcion' => $request->descripcion,
                    'estado' => 'Pendiente',
                    'id_auditoria' => auth()->id()
                ]);

                $codigoGenerado = 'TEMP-' . str_pad($solicitud->id, 6, '0', STR_PAD_LEFT);
                $solicitud->update(['codigo' => $codigoGenerado]);

                return $solicitud;
            });

            // Ahora que los datos están seguros en la base, preparamos el PDF
            $data = [
                'solicitud' => $solicitud,
                'fechaHoy' => date('d/m/Y')
            ];

            $pdf = PDF::loadView('admin.solicitudes.temporal.pdf', $data)
                ->setPaper('a4', 'portrait');

            return response()->json([
                'icon' => 'success',
                'title' => '¡Registro Exitoso!',
                'text' => 'La solicitud temporal se ha guardado correctamente.',
                'pdf_base64' => base64_encode($pdf->output()),
                'filename' => $solicitud->codigo . '.pdf'
            ]);

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('mensaje', 'Error al procesar la solicitud: ' . $e->getMessage())
                ->with('icono', 'error');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SolicitudTemporal $solicitudTemporal)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SolicitudTemporal $solicitudTemporal)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SolicitudTemporal $solicitudTemporal)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SolicitudTemporal $solicitudTemporal)
    {
        //
    }
}
