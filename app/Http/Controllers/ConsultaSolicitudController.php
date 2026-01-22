<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Inventario;
use App\Models\SolicitudCompra;
use App\Models\SolicitudTemporal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SolicitudesExport;
use App\Models\SolicitudSuministro;

class ConsultaSolicitudController extends Controller
{
    public function index()
    {
        $esBodega = auth()->user()->hasRole('BODEGA');
        return view('admin.consultaSolicitud.buscar', compact('esBodega'));
    }

    public function buscar(Request $request)
    {
        $codigo = strtoupper($request->codigo);
        $userAuth = auth()->user();
        $esBodeguero = $userAuth->hasRole('BODEGA');
        $miDepartamentoId = (int) $userAuth->departamentos_id;

        $colores = [
            'Pendiente' => 'bg-secondary',
            'Aprobado' => 'bg-success',
            'Rechazado' => 'bg-danger',
            'Recibido' => 'bg-info',
            'Despachado' => 'bg-primary',
            'Entregado' => 'bg-success',
        ];

        // CASO 1: REQUERIMIENTO DE COMPRA (REQC-)
        if (str_starts_with($codigo, 'REQC-')) {
            // IMPORTANTE: Cargamos 'detalles.item' en lugar de solo 'item'
            $solicitud = SolicitudCompra::with(['usuario.departamento', 'detalles.item'])
                ->where('codigo', $codigo)
                ->first();

            if (!$solicitud)
                return response()->json(['success' => false, 'message' => 'Requerimiento no encontrado.']);

            $propietarioDeptoId = (int) $solicitud->usuario->departamentos_id;

            if (!$esBodeguero && $propietarioDeptoId !== $miDepartamentoId) {
                return response()->json([
                    'success' => false,
                    'restricted' => true,
                    'message' => 'Acceso Denegado: Esta solicitud pertenece a otro Departamento'
                ]);
            }

            // Mapeamos los detalles para enviarlos como un array limpio
            $listaProductos = $solicitud->detalles->map(function ($detalle) use ($esBodeguero) {

                $ubicacionTexto = null;

                if ($esBodeguero) {
                    // Buscamos el inventario específicamente en la BODEGA MATRIZ
                    $inv = Inventario::with(['ubicacion', 'subdivisionPercha', 'fila', 'cajon'])
                        ->where('item_id', $detalle->item_id)
                        ->whereHas('bodega', function ($q) {
                            $q->whereRaw('UPPER(nombre) = ?', ['BODEGA MATRIZ']);
                        })
                        ->first();

                    if ($inv) {
                        $partes = [];
                        if ($inv->ubicacion)
                            $partes[] = $inv->ubicacion->nombre_principal;
                        if ($inv->subdivisionPercha)
                            $partes[] = "Sub-Percha: " . $inv->subdivisionPercha->nombre;
                        if ($inv->fila_id)
                            $partes[] = "Fila: " . $inv->fila_id; // O $inv->fila->nombre si es relación
                        if ($inv->cajon)
                            $partes[] = "Cajón: " . $inv->cajon->nombre_cajon;
                        if ($inv->subdivision)
                            $partes[] = "Sub: " . $inv->subdivision;

                        $ubicacionTexto = !empty($partes) ? implode(' | ', $partes) : 'Sin ubicación definida';
                    } else {
                        $ubicacionTexto = 'No registrado en Matriz';
                    }
                }

                return [
                    'nombre' => $detalle->item->nombre,
                    'cantidad' => $detalle->cantidad,
                    'cantidad_comprada' => $detalle->cantidad_comprada,
                    'codigo_item' => $detalle->item->codigo,
                    'marca' => $detalle->item->marca,
                    'modelo' => $detalle->item->modelo,
                    'unidad' => $detalle->item->unidadMedida,
                    'ubicacion' => $ubicacionTexto
                ];
            });

            $tieneCotizacion = $solicitud->cotizaciones()->exists();

            return response()->json([
                'success' => true,
                'tipo' => 'COMPRA',
                'data' => [
                    'id' => $solicitud->id,
                    'codigo' => $solicitud->codigo,
                    'usuario' => $solicitud->usuario->name,
                    'departamento' => $solicitud->usuario->departamento->nombre ?? 'N/A',
                    'productos' => $listaProductos,
                    'tiene_cotizacion' => $tieneCotizacion,
                    'fecha' => date('d/m/Y', strtotime($solicitud->fecha_solicitud)),
                    'descripcion' => $solicitud->descripcion,
                    'observacion' => $solicitud->observacion_revision,
                    'estado' => $solicitud->estado,
                    'estado_impresion' => $solicitud->estado_impresion,
                    'color' => $colores[$solicitud->estado] ?? 'bg-dark',
                    'puede_procesar' => $esBodeguero
                ]
            ]);
        }

        // --- CASO 2: REQUERIMIENTO DE ITEMS / SUMINISTROS (REQI-) ---
        if (str_starts_with($codigo, 'REQI-')) {
            $solicitud = SolicitudSuministro::with(['usuario.departamento', 'detalles.item', 'detalles.bodega'])
                ->where('codigo', $codigo)
                ->first();

            if (!$solicitud)
                return response()->json(['success' => false, 'message' => 'Requerimiento de Suministro no encontrado.']);

            $propietarioDeptoId = (int) $solicitud->usuario->departamentos_id;

            // Validación de Departamento
            if (!$esBodeguero && $propietarioDeptoId !== $miDepartamentoId) {
                return response()->json(['success' => false, 'restricted' => true, 'message' => 'Acceso Denegado: Esta solicitud pertenece a otro Departamento']);
            }

            $listaProductos = $solicitud->detalles->map(function ($detalle) use ($esBodeguero) {
                $ubicacionTexto = null;

                // Solo consultamos y armamos la ubicación si el usuario es Bodeguero
                if ($esBodeguero) {
                    $inv = Inventario::with(['ubicacion', 'subdivisionPercha', 'fila', 'cajon'])
                        ->where('item_id', $detalle->item_id)
                        ->where('bodega_id', $detalle->bodega_id)
                        ->first();

                    if ($inv) {
                        $partes = [];
                        if ($inv->ubicacion)
                            $partes[] = $inv->ubicacion->nombre_principal;
                        if ($inv->subdivisionPercha)
                            $partes[] = "Sub-Percha: " . $inv->subdivisionPercha->nombre;
                        if ($inv->fila_id)
                            $partes[] = "Fila: " . $inv->fila_id;
                        if ($inv->cajon)
                            $partes[] = "Cajón: " . $inv->cajon->nombre_cajon;
                        if ($inv->subdivision)
                            $partes[] = "Sub: " . $inv->subdivision;

                        $ubicacionTexto = implode(' | ', $partes);
                    } else {
                        $ubicacionTexto = 'No asignada';
                    }
                }

                $stockActual = DB::table('inventarios')
                    ->where('item_id', $detalle->item_id)
                    ->where('bodega_id', $detalle->bodega_id)
                    ->value('stock') ?? 0;

                return [
                    'nombre' => $detalle->item->nombre,
                    'cantidad' => $detalle->cantidad,
                    'codigo_item' => $detalle->item->codigo,
                    'marca' => $detalle->item->marca ?? 'N/A',
                    'modelo' => $detalle->item->modelo ?? 'N/A',
                    'unidad' => $detalle->item->unidadMedida ?? 'N/A',
                    'bodega' => $detalle->bodega->nombre ?? 'N/A',
                    'stock_v' => $stockActual,
                    'devolucion' => (bool) $detalle->item->devolucion,
                    'ubicacion' => $ubicacionTexto // Si no es bodeguero, viaja como null
                ];
            });

            return response()->json([
                'success' => true,
                'tipo' => 'SUMINISTRO',
                'data' => [
                    'id' => $solicitud->id,
                    'codigo' => $solicitud->codigo,
                    'usuario' => $solicitud->usuario->name,
                    'departamento' => $solicitud->usuario->departamento->nombre ?? 'N/A',
                    'productos' => $listaProductos,
                    'fecha' => date('d/m/Y', strtotime($solicitud->fecha_solicitud)),
                    'descripcion' => $solicitud->descripcion,
                    'codigo_operacion' => $solicitud->codigo_operacion,
                    'observacion' => $solicitud->observacion_despacho,
                    'estado' => $solicitud->estado,
                    'color' => $colores[$solicitud->estado] ?? 'bg-dark',
                    'puede_procesar' => $esBodeguero
                ]
            ]);
        }

        // CASO 3: SOLICITUD TEMPORAL (TEMP-)
        if (str_starts_with($codigo, 'TEMP-')) {
            $solicitud = SolicitudTemporal::with(['user.departamento', 'bodega'])
                ->where('codigo', $codigo)
                ->first();

            if (!$solicitud)
                return response()->json(['success' => false, 'message' => 'Solicitud temporal no encontrada.']);

            $propietarioDeptoId = (int) $solicitud->user->departamentos_id;

            // VALIDACIÓN BLINDADA
            if (!$esBodeguero && $propietarioDeptoId !== $miDepartamentoId) {
                return response()->json([
                    'success' => false,
                    'restricted' => true,
                    'message' => 'Lo sentimos, solo puedes consultar solicitudes de tu propio departamento.'
                ]);
            }

            return response()->json([
                'success' => true,
                'tipo' => 'TEMPORAL',
                'data' => [
                    'id' => $solicitud->id,
                    'codigo' => $solicitud->codigo,
                    'usuario' => $solicitud->user->name,
                    'departamento' => $solicitud->user->departamento->nombre ?? 'N/A',
                    'bodega' => $solicitud->bodega->nombre,
                    'fecha' => date('d/m/Y', strtotime($solicitud->fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($solicitud->fecha_fin)),
                    'descripcion' => $solicitud->descripcion,
                    'estado' => $solicitud->estado,
                    'color' => $colores[$solicitud->estado] ?? 'bg-dark',
                    'puede_procesar' => $esBodeguero
                ]
            ]);
        }

        return response()->json(['success' => false, 'message' => 'El formato de código no es reconocido (Use REQ(C/I)- o TEMP-).']);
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

    public function recibirCompra(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $solicitud = SolicitudCompra::with('detalles')->findOrFail($id);

            if ($solicitud->estado !== 'Aprobado') {
                return response()->json(['success' => false, 'message' => 'Solo se pueden recibir compras aprobadas.']);
            }

            $bodegaMatriz = Bodega::whereRaw('UPPER(nombre) = ?', ['BODEGA MATRIZ'])->first();

            if (!$bodegaMatriz) {
                return response()->json(['success' => false, 'message' => 'No se encontró la BODEGA MATRIZ en el sistema.']);
            }

            foreach ($solicitud->detalles as $detalle) {

                $inventario = Inventario::where('item_id', $detalle->item_id)
                    ->where('bodega_id', $bodegaMatriz->id)
                    ->first();

                if ($inventario) {
                    // Si existe, sumamos el stock
                    $inventario->increment('stock', $detalle->cantidad_comprada);
                }

            }

            $solicitud->update([
                'estado' => 'Recibido'
            ]);

            DB::table('solicitud_compra_historial')->insert([
                'solicitud_id' => $id,
                'estado' => 'Recibido',
                'observacion' => 'Mercancía ingresada al inventario de Bodega Matriz correctamente.',
                'responsable_id' => auth()->id(),
                'created_at' => now()
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Mercancía ingresada a ' . $bodegaMatriz->nombre . ' correctamente.',
                'nuevo_estado' => 'Recibido'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function exportarExcel()
    {
        if (!auth()->user()->hasRole('BODEGA')) {
            abort(403, 'No tienes permiso para descargar este reporte.');
        }

        $fecha = now()->format('d-m-Y_H-i');
        $nombreArchivo = "Reporte_Solicitudes_{$fecha}.xlsx";

        return Excel::download(new SolicitudesExport, $nombreArchivo);
    }
}
