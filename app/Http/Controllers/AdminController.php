<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Devolucion;
use App\Models\Inventario;
use App\Models\Item;
use App\Models\SolicitudCompra;
use App\Models\SolicitudSuministro;
use App\Models\SolicitudTemporal;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $user_id = auth()->id();

        $total_items = Item::where('estado', '1')->count();
        $total_bodegas = Bodega::where('estado', '1')->count();
        $total_devoluciones = Devolucion::count();

        $compras_aprobadas = SolicitudCompra::where('estado', 'Aprobado')->count();
        $compras_pendientes = SolicitudCompra::where('estado', 'Pendiente')->count();
        $suministros_pendientes = SolicitudSuministro::where('estado', 'Pendiente')->count();

        // --- VARIABLES PARA PERSONAL (Propias del usuario) ---
        $mis_compras = SolicitudCompra::where('user_id', $user_id)->count();
        $mis_suministros = SolicitudSuministro::where('user_id', $user_id)->count();
        $mis_devoluciones = Devolucion::where('user_id', $user_id)->count();
        $mis_temporales = SolicitudTemporal::where('user_id', $user_id)->count();

        // --- DATOS PARA GRÁFICOS DE PERSONAL ---
        $estadosCompraPersonal = ['Pendiente', 'Aprobado', 'Rechazado', 'Recibido'];
        $countsCompraPersonal = [];
        foreach ($estadosCompraPersonal as $estado) {
            $countsCompraPersonal[] = SolicitudCompra::where('user_id', $user_id)
                ->where('estado', $estado)->count();
        }

        // Conteos de Suministros del Usuario
        $estadosSuministroPersonal = ['Pendiente', 'Aprobado', 'Despachado'];
        $countsSuministroPersonal = [];
        foreach ($estadosSuministroPersonal as $estado) {
            $countsSuministroPersonal[] = SolicitudSuministro::where('user_id', $user_id)
                ->where('estado', $estado)->count();
        }

        // Gráfico 1: Items por Bodega
        $dataGrafico = Inventario::where('estado', 1)
            ->whereNotNull('ubicacion_id')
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
            'compras_aprobadas',
            'compras_pendientes',
            'total_devoluciones',
            'suministros_pendientes',
            'mis_compras',
            'mis_suministros',
            'mis_devoluciones',
            'mis_temporales',
            'estadosCompraPersonal',
            'countsCompraPersonal',
            'estadosSuministroPersonal',
            'countsSuministroPersonal',
            'labels',
            'counts',
            'estadosCompra',
            'countsCompra',
            'estadosSuministro',
            'countsSuministro'
        ));
    }
}
