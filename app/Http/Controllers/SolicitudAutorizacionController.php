<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SolicitudAutorizacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SolicitudAutorizacionController extends Controller
{
    public function aprobar($id)
    {
        try {
            // LOG 1: Ver qué ID llega
            Log::info('=== INICIO APROBACIÓN ===', [
                'id_recibido' => $id,
                'tipo_id' => gettype($id),
                'user_id' => Auth::id(),
                'user_email' => Auth::user()->email ?? 'N/A'
            ]);

            // Buscar la solicitud
            $solicitud = SolicitudAutorizacion::find($id);

            // LOG 2: Ver si se encontró
            Log::info('Búsqueda de solicitud', [
                'encontrada' => $solicitud ? 'SI' : 'NO',
                'todas_las_solicitudes' => SolicitudAutorizacion::pluck('id')->toArray()
            ]);

            // Validar que existe
            if (!$solicitud) {
                Log::warning('Solicitud no encontrada', [
                    'id_buscado' => $id,
                    'ids_existentes' => SolicitudAutorizacion::pluck('id')->toArray()
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Solicitud no encontrada. ID: ' . $id
                ], 404);
            }

            // LOG 3: Datos de la solicitud encontrada
            Log::info('Solicitud encontrada', [
                'solicitud_id' => $solicitud->id,
                'estado_actual' => $solicitud->estado,
                'item_id' => $solicitud->item_id,
                'user_id' => $solicitud->user_id
            ]);

            // Validar permisos
            if (!Auth::user()->hasRole('GERENCIA')) {
                Log::warning('Usuario sin permisos', [
                    'user_id' => Auth::id(),
                    'roles' => Auth::user()->roles->pluck('name')->toArray()
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'No tienes permisos para aprobar solicitudes'
                ], 403);
            }

            // Validar estado
            if ($solicitud->estado !== 'PENDIENTE') {
                Log::warning('Solicitud ya procesada', [
                    'solicitud_id' => $solicitud->id,
                    'estado_actual' => $solicitud->estado
                ]);

                return response()->json([
                    'success' => false,
                    'error' => "Esta solicitud ya fue procesada. Estado: {$solicitud->estado}"
                ], 400);
            }

            DB::beginTransaction();

            // Actualizar solicitud
            $solicitud->estado = 'APROBADO';
            $solicitud->aprobado_por = Auth::id();
            $solicitud->fecha_aprobacion = now();
            $solicitud->save();

            // LOG 4: Confirmar actualización
            Log::info('Solicitud actualizada', [
                'solicitud_id' => $solicitud->id,
                'nuevo_estado' => $solicitud->estado,
                'aprobado_por' => $solicitud->aprobado_por
            ]);

            // Marcar notificaciones como leídas
            Auth::user()
                ->unreadNotifications
                ->where('data.solicitud_id', $solicitud->id)
                ->each(function ($notification) {
                    $notification->markAsRead();
                });

            DB::commit();

            Log::info('=== APROBACIÓN EXITOSA ===', [
                'solicitud_id' => $solicitud->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Solicitud aprobada correctamente',
                'data' => [
                    'solicitud_id' => $solicitud->id,
                    'estado' => $solicitud->estado
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('=== ERROR EN APROBACIÓN ===', [
                'id' => $id ?? 'N/A',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Error del servidor: ' . $e->getMessage()
            ], 500);
        }
    }
}