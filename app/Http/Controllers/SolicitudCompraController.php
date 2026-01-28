<?php

namespace App\Http\Controllers;

use App\Models\Compania;
use App\Models\CompraCotizacion;
use App\Models\Item;
use App\Models\Proveedor;
use App\Models\SolicitudCompra;
use App\Models\SolicitudCompraDetalle;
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
        $productos = Item::with(['marca', 'unidadMedida'])
            ->where('estado', '1')
            ->withSum('inventarios as stock_total', 'stock')
            // Contamos si existe registro en Bodega Matriz
            ->withCount([
                'inventarios as existe_en_matriz' => function ($query) {
                    $query->whereHas('bodega', function ($q) {
                        $q->whereRaw('UPPER(nombre) = ?', ['BODEGA MATRIZ']);
                    })->whereNotNull('ubicacion_id');
                }
            ])
            ->get();

        $fecha_hoy = date('Y-m-d');

        return view('admin.solicitudes.compra.create', compact('productos', 'fecha_hoy'));
    }

    /**
     * Store a newly created resource in storage.
     */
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
                // 1. Crear Cabecera
                $solicitud = SolicitudCompra::create([
                    'user_id' => auth()->id(),
                    'fecha_solicitud' => $request->fecha_solicitud,
                    'descripcion' => $request->descripcion,
                    'estado' => 'Pendiente',
                ]);

                $codigo = 'REQC-' . str_pad($solicitud->id, 6, '0', STR_PAD_LEFT);
                $solicitud->update(['codigo' => $codigo]);

                // 2. Crear Detalles (Múltiples productos)
                foreach ($request->items as $index => $item_id) {
                    SolicitudCompraDetalle::create([
                        'solicitud_id' => $solicitud->id,
                        'item_id' => $item_id,
                        'cantidad' => $request->cantidades[$index],
                    ]);
                }

                // 3. Registrar Histórico
                DB::table('solicitud_compra_historial')->insert([
                    'solicitud_id' => $solicitud->id,
                    'estado' => 'Pendiente',
                    'observacion' => 'Solicitud creada por el usuario.',
                    'responsable_id' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $solicitud;
            });

            // Para el PDF, asegúrate de cargar la relación 'detalles.item'
            $solicitud->load(['usuario', 'detalles.item', 'cotizaciones']);

            $pdf = PDF::loadView('admin.solicitudes.compra.pdf', [
                'solicitud' => $solicitud,
                'fechaHoy' => date('d/m/Y')
            ])->setPaper('a4', 'portrait');

            return response()->json([
                'icon' => 'success',
                'title' => '¡Solicitud Generada!',
                'text' => 'El registro se guardó correctamente.',
                'pdf_base64' => base64_encode($pdf->output()),
                'filename' => $solicitud->codigo . '.pdf'
            ]);

        } catch (\Exception $e) {
            return redirect()->back()->with('mensaje', 'Error: ' . $e->getMessage())->with('icono', 'error')->withInput();
        }
    }

    public function aprobacionItems()
    {

        $solicitudes_compra = SolicitudCompra::with([
            'detalles.item' => function ($query) {
                $query->withSum('inventarios as stock_total', 'stock');
            },
            'usuario.departamento'
        ])->latest()->get();

        return view('admin.solicitudes.compra.aprobarItem', compact('solicitudes_compra'));
    }

    public function aprobar($id)
    {
        try {
            DB::transaction(function () use ($id) {

                $solicitud = SolicitudCompra::with('detalles')->findOrFail($id);

                $solicitud->update([
                    'estado' => 'Aprobado',
                ]);

                DB::table('solicitud_compra_historial')->insert([
                    'solicitud_id' => $id,
                    'estado' => 'Aprobado',
                    'observacion' => 'Aprobación confirmada desde el panel de control.',
                    'responsable_id' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return redirect()->back()->with(['mensaje' => 'La solicitud ha sido aprobada.', 'icono' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->with(['mensaje' => 'Error: ' . $e->getMessage(), 'icono' => 'error']);
        }
    }

    public function rechazar(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $solicitud = SolicitudCompra::findOrFail($id);

            // Actualizar tabla principal
            $solicitud->update([
                'estado' => 'Rechazado',
                'observacion_revision' => $request->observacion_revision
            ]);

            // Registrar en histórico
            DB::table('solicitud_compra_historial')->insert([
                'solicitud_id' => $id,
                'estado' => 'Rechazado',
                'observacion' => $request->observacion_revision,
                'responsable_id' => auth()->id(),
                'created_at' => now()
            ]);
        });

        return redirect()->back()->with(['mensaje' => 'Solicitud rechazada', 'icono' => 'info']);
    }

    public function verHistorial($id)
    {
        // Obtenemos el historial con el nombre del responsable
        $historial = DB::table('solicitud_compra_historial')
            ->join('users', 'solicitud_compra_historial.responsable_id', '=', 'users.id')
            ->where('solicitud_id', $id)
            ->select('solicitud_compra_historial.*', 'users.name as responsable')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($historial);
    }

    public function comprasAprobadas()
    {
        $solicitudes_compra = SolicitudCompra::with(['usuario.departamento', 'detalles.item', 'cotizaciones'])
            ->whereIn('estado', ['Aprobado', 'Recibido'])
            ->latest()
            ->get();

        $companias = Compania::where('estado', 1)->get();
        $proveedores = Proveedor::where('estado', '1')->orderBy('nombre', 'asc')->get();

        return view('admin.solicitudes.compra.aprobadas', compact('solicitudes_compra', 'companias', 'proveedores'));
    }

    public function verPdf($id)
    {
        $solicitud = SolicitudCompra::with([
            'usuario.departamento',
            'detalles.item.unidadMedida'
        ])->findOrFail($id);

        $solicitud->update(['estado_impresion' => 1]);

        $data = [
            'solicitud' => $solicitud,
            'fechaHoy' => date('d/m/Y')
        ];

        $pdf = Pdf::loadView('admin.solicitudes.compra.pdf', $data)
            ->setPaper('a4', 'portrait');

        // stream() abre el PDF en el navegador en lugar de descargarlo
        return $pdf->stream('Solicitud_' . $solicitud->codigo . '.pdf');
    }

    public function getDetalles($id)
    {
        $solicitud = SolicitudCompra::with([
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
            $detalle = SolicitudCompraDetalle::findOrFail($id);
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

    public function generarPdfConCompania($solicitud_id, $compania_id)
    {
        $solicitud = SolicitudCompra::with([
            'usuario.departamento',
            'detalles.item.unidadMedida'
        ])->findOrFail($solicitud_id);

        $compania = Compania::findOrFail($compania_id);

        $solicitud->update([
            'compania_id' => $compania_id
        ]);

        $data = [
            'solicitud' => $solicitud,
            'compania' => $compania,
            'fechaHoy' => date('d/m/Y')
        ];

        $pdf = Pdf::loadView('admin.solicitudes.compra.pdfCompra', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Orden_Compra_' . $solicitud->codigo . '.pdf');
    }

    public function guardarCotizacion(Request $request)
    {
        $request->validate([
            'solicitud_id' => 'required|exists:solicitud_compras,id',
            'detalles' => 'required|array'
        ]);

        try {

            DB::beginTransaction();

            CompraCotizacion::where('solicitud_id', $request->solicitud_id)->delete();

            foreach ($request->detalles as $det) {
                $cantidad = intval($det['cantidad']);
                $precioUnitario = floatval($det['precio']);
                $proveedorId = !empty($det['proveedor_id']) ? $det['proveedor_id'] : null;

                CompraCotizacion::create([
                    'solicitud_id' => $request->solicitud_id,
                    'item_id' => $det['item_id'],
                    'proveedor_id' => $proveedorId,
                    'cantidad_comprada' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'valor_total' => $det['total'],
                    'auditoria_id' => auth()->id(),
                ]);

                SolicitudCompraDetalle::where('solicitud_id', $request->solicitud_id)
                    ->where('item_id', $det['item_id'])
                    ->update(['cantidad_comprada' => $cantidad]);

                if ($cantidad > 0) {
                    Item::where('id', $det['item_id'])->update([
                        'proveedor_id' => $proveedorId,
                        'precio' => $precioUnitario,
                        'id_auditoria' => auth()->id()
                    ]);
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Trazabilidad y cotización guardadas con éxito.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
