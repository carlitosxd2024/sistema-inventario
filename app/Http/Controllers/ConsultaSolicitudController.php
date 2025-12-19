<?php

namespace App\Http\Controllers;

use App\Models\SolicitudTemporal;
use Illuminate\Http\Request;

class ConsultaSolicitudController extends Controller
{
    public function index()
    {
        return view('admin.consultaSolicitud.buscar');
    }
    public function buscar(Request $request)
    {
        $codigo = $request->codigo;

        $solicitud = SolicitudTemporal::with(['user', 'bodega'])
            ->where('codigo', $codigo)
            ->first();

        if ($solicitud) {

            $colores = [
                'Pendiente' => 'bg-secondary', // Gris
                'Recibido' => 'bg-info',      // Celeste
                'Entregado' => 'bg-success'    // Verde
            ];

            return response()->json([
                'success' => true,
                'tipo' => 'TEMPORAL',
                'data' => [
                    'id' => $solicitud->id,
                    'codigo' => $solicitud->codigo,
                    'usuario' => $solicitud->user->name,
                    'departamento' => $solicitud->user->departamento->nombre ?? 'N/A',
                    'bodega' => $solicitud->bodega->nombre,
                    'fecha_inicio' => date('d/m/Y', strtotime($solicitud->fecha_inicio)),
                    'fecha_fin' => date('d/m/Y', strtotime($solicitud->fecha_fin)),
                    'descripcion' => $solicitud->descripcion,
                    'estado' => $solicitud->estado,
                    'color' => $colores[$solicitud->estado] ?? 'bg-dark',
                    'puede_procesar' => auth()->user()->hasRole('BODEGA')
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se encontró ninguna solicitud con el código: ' . $codigo
        ]);
    }

    public function procesar(Request $request)
    {
        $solicitud = SolicitudTemporal::findOrFail($request->id);
        $nuevoEstado = '';
        $mensaje = '';

        // Lógica de progresión de estados
        if ($solicitud->estado == 'Pendiente') {
            $nuevoEstado = 'Recibido';
            $mensaje = 'La mercadería ha sido recibida en bodega.';
        } elseif ($solicitud->estado == 'Recibido') {
            $nuevoEstado = 'Entregado';
            $mensaje = 'La mercadería ha sido entregada al solicitante.';
        } else {
            return response()->json(['success' => false, 'message' => 'Esta solicitud ya ha finalizado su ciclo (Entregada).']);
        }

        $solicitud->estado = $nuevoEstado;
        $solicitud->id_auditoria = auth()->id();
        $solicitud->save();

        return response()->json([
            'success' => true,
            'message' => $mensaje,
            'nuevo_estado' => $nuevoEstado
        ]);
    }
}
