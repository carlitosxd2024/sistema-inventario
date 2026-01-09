<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Inventario;
use App\Models\Item;
use App\Models\SolicitudCompra;
use App\Models\SolicitudSuministro;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $total_items = Item::where('estado', '1')->count();
        $total_bodegas = Bodega::where('estado', '1')->count();

        $compras_pendientes = SolicitudCompra::where('estado', 'Pendiente')->count();
        $suministros_pendientes = SolicitudSuministro::where('estado', 'Pendiente')->count();

        // Gráfico 1: Items por Bodega
        $dataGrafico = Inventario::where('estado', 1)
            ->with('bodega')
            ->get()
            ->groupBy(function ($inv) {
                return $inv->bodega->nombre ?? 'Sin Bodega';
            })
            ->map(function ($items) {
                return $items->count(); // Contamos cuántos registros/items hay
            });

        $labels = $dataGrafico->keys();
        $counts = $dataGrafico->values();

        // Gráfico 2: Solicitudes de Compra por Estado
        $estadosCompra = ['Pendiente', 'Aprobado', 'Rechazado', 'Recibido'];
        $countsCompra = [];

        foreach ($estadosCompra as $estado) {
            $countsCompra[] = SolicitudCompra::where('estado', $estado)->count();
        }

        // Gráfico 3: Suministros por Estado (Radar)
        $estadosSuministro = ['Pendiente', 'Aprobado', 'Despachado'];
        $countsSuministro = [];

        foreach ($estadosSuministro as $estado) {
            $countsSuministro[] = SolicitudSuministro::where('estado', $estado)->count();
        }

        return view('admin.index', compact(
            'total_items',
            'total_bodegas',
            'compras_pendientes',
            'suministros_pendientes',
            'labels',
            'counts',
            'estadosCompra',
            'countsCompra',
            'estadosSuministro',
            'countsSuministro'
        ));
    }
}
