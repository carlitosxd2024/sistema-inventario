<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\SolicitudCompra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class SolicitudCompraController extends Controller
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
        $productos = Item::where('estado', '1')->get();
        $fecha_hoy = date('Y-m-d');

        return view('admin.solicitudes.compra.create', compact('productos', 'fecha_hoy'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->validate([
            'item_id' => 'required|exists:items,id',
            'cantidad' => 'required|integer|min:1',
            'fecha_solicitud' => 'required|date',
            'descripcion' => 'nullable|string',
        ]);

        try {

            $solicitud = DB::transaction(function () use ($request) {

                $solicitud = SolicitudCompra::create([
                    'user_id' => auth()->id(),
                    'item_id' => $request->item_id,
                    'cantidad' => $request->cantidad,
                    'fecha_solicitud' => $request->fecha_solicitud,
                    'descripcion' => $request->descripcion,
                    'estado' => 'Pendiente',
                ]);

                $codigoGenerado = 'REQ-' . str_pad($solicitud->id, 6, '0', STR_PAD_LEFT);
                $solicitud->update(['codigo' => $codigoGenerado]);

                return $solicitud;
            });

            // Carga de relaciones necesarias para el PDF (Usuario e Ítem)
            $solicitud->load(['usuario', 'item']);

            // Preparación y generación del PDF
            $data = [
                'solicitud' => $solicitud,
                'fechaHoy' => date('d/m/Y')
            ];

            $pdf = PDF::loadView('admin.solicitudes.compra.pdf', $data)
                ->setPaper('a4', 'portrait');

            return $pdf->download($solicitud->codigo . '.pdf');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('mensaje', 'Error al procesar la solicitud de compra: ' . $e->getMessage())
                ->with('icono', 'error')
                ->withInput(); // Mantiene los datos que el usuario ya escribió
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SolicitudCompra $solicitudCompra)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SolicitudCompra $solicitudCompra)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SolicitudCompra $solicitudCompra)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SolicitudCompra $solicitudCompra)
    {
        //
    }
}
