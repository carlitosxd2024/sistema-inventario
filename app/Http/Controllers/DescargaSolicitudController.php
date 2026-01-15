<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class DescargaSolicitudController extends Controller
{
    /**
     * Muestra la interfaz de filtros para descargas
     */
    public function index()
    {
        $departamentos = Departamento::orderBy('nombre', 'asc')->get();
        $tipos_solicitudes = [
            'compras' => 'Solicitud de Compras',
            'suministros' => 'Solicitud de Suministros',
            'temporales' => 'Solicitud Temporales',
        ];

        return view('admin.descargas.index', compact(
            'departamentos',
            'tipos_solicitudes'
        ));
    }

    public function consultar(Request $request)
    {
        $tipo = $request->tipo;
        $dep_id = $request->departamento_id;
        $desde = $request->fecha_desde;
        $hasta = $request->fecha_hasta;

        // Array de modelos a consultar
        $consultas = [];

        if (!$tipo || $tipo == 'compras') {
            $consultas['compras'] = \App\Models\SolicitudCompra::query();
        }
        if (!$tipo || $tipo == 'suministros') {
            $consultas['suministros'] = \App\Models\SolicitudSuministro::query();
        }
        if (!$tipo || $tipo == 'temporales') {
            $consultas['temporales'] = \App\Models\SolicitudTemporal::query();
        }

        $resultadosFinales = collect();

        foreach ($consultas as $nombreTipo => $query) {

            $relacionUser = ($nombreTipo == 'temporales') ? 'user' : 'usuario';

            $query->with([$relacionUser . '.departamento']);

            if ($desde && $hasta) {
                $query->whereBetween('created_at', [$desde . " 00:00:00", $hasta . " 23:59:59"]);
            }

            if ($request->filled('departamento_id')) {
                $query->whereHas($relacionUser, function ($q) use ($dep_id) {
                    $q->where('departamentos_id', $dep_id);
                });
            }

            $items = $query->get()->map(function ($item) use ($nombreTipo, $relacionUser) {
                // Accedemos dinámicamente al objeto de relación (usuario o user)
                $rel = $item->{$relacionUser};

                return [
                    'id' => $item->id,
                    'codigo' => $item->codigo,
                    'user_name' => $rel->name ?? 'N/A',
                    'dep_nom' => $rel->departamento->nombre ?? 'N/A',
                    'fecha' => $item->created_at->format('d/m/Y'),
                    'estado' => $item->estado ?? 'COMPLETADO',
                    'tipo' => $nombreTipo
                ];
            });

            $resultadosFinales = $resultadosFinales->concat($items);
        }

        return response()->json($resultadosFinales);
    }

    public function generarPdf($tipo, $id)
    {
        $solicitud = null;
        $vista = '';
        $data = ['fechaHoy' => date('d/m/Y')];

        switch ($tipo) {
            case 'compras':
                $solicitud = \App\Models\SolicitudCompra::with([
                    'usuario.departamento',
                    'detalles.item'
                ])->findOrFail($id);

                $vista = 'admin.solicitudes.compra.pdf';
                break;

            case 'suministros':
                $solicitud = \App\Models\SolicitudSuministro::with([
                    'usuario.departamento',
                    'detalles.item',
                    'detalles.bodega'
                ])->findOrFail($id);

                $vista = 'admin.solicitudes.suministros.pdf';
                break;

            case 'temporales':
                $solicitud = \App\Models\SolicitudTemporal::with([
                    'user.departamento'
                ])->findOrFail($id);

                $vista = 'admin.solicitudes.temporal.pdf';
                break;

            default:
                abort(404, "Tipo de solicitud no soportado");
        }

        // Unimos la solicitud a la data
        $data['solicitud'] = $solicitud;

        $pdf = Pdf::loadView($vista, $data)
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Solicitud_' . ($solicitud->codigo ?? $id) . '.pdf');
    }
}
