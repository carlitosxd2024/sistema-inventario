<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SolicitudAutorizacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SolicitudAutorizacionController extends Controller
{
    public function ver(SolicitudAutorizacion $solicitud)
    {


        return view('admin.solicitudes.modal', compact('solicitud'));
    }

    public function aprobar(SolicitudAutorizacion $solicitud)
    {

        // Seguridad
        if (!Auth::user()->hasRole('SUPERVISOR')) {
            abort(403);
        }

        $solicitud->refresh();

        if ($solicitud->estado === 'APROBADO') {
            return redirect()
                ->back()
                ->with('mensaje', 'Esta solicitud ya fue aprobada anteriormente')
                ->with('icono', 'warning');
        }
        DB::transaction(function () use ($solicitud) {
            $solicitud->estado = 'APROBADO';
            $solicitud->aprobado_por = Auth::id();
            $solicitud->fecha_aprobacion = now();
            $solicitud->save();

            //  Cerrar TODAS las demás solicitudes pendientes del mismo item
            SolicitudAutorizacion::where('item_id', $solicitud->item_id)
                ->where('id', '!=', $solicitud->id)
                ->where('estado', 'PENDIENTE')
                ->update([
                    'estado' => 'APROBADO',
                    'aprobado_por' => Auth::id(),
                    'fecha_aprobacion' => now(),
                ]);
            auth()->user()
                ->unreadNotifications()
                ->whereIn(
                    'data->solicitud_id',
                    SolicitudAutorizacion::where('item_id', $solicitud->item_id)
                        ->pluck('id')
                )
                ->update(['read_at' => now()]);
        });

        return redirect()
            ->back()
            ->with('mensaje', 'Solicitud aprobada correctamente')
            ->with('icono', 'success');
    }

}

