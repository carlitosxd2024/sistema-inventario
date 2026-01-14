<?php

namespace App\Traits;

use App\Models\ReporteMovimientoItem;
use Illuminate\Support\Facades\Log;

trait RegistraMovimientosItems
{
    /**
     * Registra un movimiento de item en el sistema de reportería
     */
    protected function registrarMovimiento(array $data)
    {
        try {
            ReporteMovimientoItem::create([
                'item_id' => $data['item_id'],
                'tipo_movimiento' => $data['tipo_movimiento'], // ENTRADA, SALIDA, TRANSFERENCIA, AJUSTE
                'documento_referencia' => $data['documento_referencia'] ?? null,
                'bodega_origen_id' => $data['bodega_origen_id'] ?? null,
                'bodega_destino_id' => $data['bodega_destino_id'] ?? null,
                'cantidad' => $data['cantidad'],
                'stock_anterior' => $data['stock_anterior'],
                'stock_nuevo' => $data['stock_nuevo'],
                'user_id' => auth()->id(),
                'observaciones' => $data['observaciones'] ?? null,
                'fecha_movimiento' => now()
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error registrando movimiento de item', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            return false;
        }
    }

    /**
     * Registra entrada de items (compra, devolución, ajuste positivo)
     */
    protected function registrarEntrada($itemId, $bodegaId, $cantidad, $stockAnterior, $documento = null, $observaciones = null)
    {
        return $this->registrarMovimiento([
            'item_id' => $itemId,
            'tipo_movimiento' => 'ENTRADA',
            'documento_referencia' => $documento,
            'bodega_destino_id' => $bodegaId,
            'cantidad' => $cantidad,
            'stock_anterior' => $stockAnterior,
            'stock_nuevo' => $stockAnterior + $cantidad,
            'observaciones' => $observaciones
        ]);
    }

    /**
     * Registra salida de items (despacho, venta, ajuste negativo)
     */
    protected function registrarSalida($itemId, $bodegaId, $cantidad, $stockAnterior, $documento = null, $observaciones = null)
    {
        return $this->registrarMovimiento([
            'item_id' => $itemId,
            'tipo_movimiento' => 'SALIDA',
            'documento_referencia' => $documento,
            'bodega_origen_id' => $bodegaId,
            'cantidad' => $cantidad,
            'stock_anterior' => $stockAnterior,
            'stock_nuevo' => $stockAnterior - $cantidad,
            'observaciones' => $observaciones
        ]);
    }

    /**
     * Registra transferencia entre bodegas
     */
    protected function registrarTransferencia($itemId, $bodegaOrigenId, $bodegaDestinoId, $cantidad, $stockAnteriorOrigen, $documento = null, $observaciones = null)
    {
        return $this->registrarMovimiento([
            'item_id' => $itemId,
            'tipo_movimiento' => 'TRANSFERENCIA',
            'documento_referencia' => $documento,
            'bodega_origen_id' => $bodegaOrigenId,
            'bodega_destino_id' => $bodegaDestinoId,
            'cantidad' => $cantidad,
            'stock_anterior' => $stockAnteriorOrigen,
            'stock_nuevo' => $stockAnteriorOrigen - $cantidad,
            'observaciones' => $observaciones
        ]);
    }

    /**
     * Registra ajuste de inventario
     */
    protected function registrarAjuste($itemId, $bodegaId, $cantidadAjuste, $stockAnterior, $tipoAjuste, $observaciones = null)
    {
        $nuevoStock = $tipoAjuste === 'POSITIVO'
            ? $stockAnterior + abs($cantidadAjuste)
            : $stockAnterior - abs($cantidadAjuste);

        return $this->registrarMovimiento([
            'item_id' => $itemId,
            'tipo_movimiento' => 'AJUSTE',
            'documento_referencia' => 'AJUSTE-' . date('YmdHis'),
            'bodega_origen_id' => $tipoAjuste === 'NEGATIVO' ? $bodegaId : null,
            'bodega_destino_id' => $tipoAjuste === 'POSITIVO' ? $bodegaId : null,
            'cantidad' => abs($cantidadAjuste),
            'stock_anterior' => $stockAnterior,
            'stock_nuevo' => $nuevoStock,
            'observaciones' => $observaciones
        ]);
    }
}