<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class Transferencia extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo_transferencia',
        'id_auditoria',
        'item_id',
        'cantidad',
        'bodega_origen_id',
        'ubicacion_origen_id',
        'subdivision_percha_origen_id',
        'fila_origen_id',
        'cajon_origen_id',
        'subdivision_origen',
        'bodega_destino_id',
        'ubicacion_destino_id',
        'subdivision_percha_destino_id',
        'fila_destino_id',
        'cajon_destino_id',
        'subdivision_destino',
        'fecha_transferencia',
        'estado',
    ];

    protected $casts = [
        'fecha_transferencia' => 'datetime',
        'estado' => 'boolean',
    ];

    /**
     * Generar código único de transferencia
     */
    public static function generarCodigo()
    {
        $fecha = date('Ymd');
        $ultimo = self::where('codigo_transferencia', 'like', "TRF-{$fecha}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($ultimo) {
            $numero = intval(substr($ultimo->codigo_transferencia, -4)) + 1;
        } else {
            $numero = 1;
        }

        return "TRF-{$fecha}-" . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * RELACIONES
     */
    public function usuarioAuditoria()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function bodegaOrigen()
    {
        return $this->belongsTo(Bodega::class, 'bodega_origen_id');
    }

    public function bodegaDestino()
    {
        return $this->belongsTo(Bodega::class, 'bodega_destino_id');
    }

    public function ubicacionOrigen()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_origen_id');
    }

    public function ubicacionDestino()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_destino_id');
    }

    public function subdivisionPerchaOrigen()
    {
        return $this->belongsTo(PerchaFila::class, 'subdivision_percha_origen_id');
    }

    public function subdivisionPerchaDestino()
    {
        return $this->belongsTo(PerchaFila::class, 'subdivision_percha_destino_id');
    }

    public function cajonOrigen()
    {
        return $this->belongsTo(PerchaCajon::class, 'cajon_origen_id');
    }

    public function cajonDestino()
    {
        return $this->belongsTo(PerchaCajon::class, 'cajon_destino_id');
    }

    /**
     * SCOPES
     */
    public function scopeActivas($query)
    {
        return $query->where('estado', true);
    }

    public function scopeInactivas($query)
    {
        return $query->where('estado', false);
    }

    /**
     * MÉTODOS DE NEGOCIO
     */

    /**
     * Verificar si hay stock suficiente en origen
     */
    public function verificarStockDisponible()
    {
        $inventario = Inventario::where('item_id', $this->item_id)
            ->where('bodega_id', $this->bodega_origen_id)
            ->where('ubicacion_id', $this->ubicacion_origen_id)
            ->where('estado', 1)
            ->first();

        return $inventario && $inventario->stock >= $this->cantidad;
    }

    /**
     * Ejecutar transferencia (movimiento físico)
     */

    /**
     * Ejecutar transferencia (movimiento físico)
     * PERMITE transferir hasta TODO el stock (dejándolo en 0)
     * NO PERMITE stock negativo
     */
    public function ejecutar()
    {
        DB::beginTransaction();
        try {
            // 1. Obtener inventario origen
            $inventarioOrigen = Inventario::where('item_id', $this->item_id)
                ->where('bodega_id', $this->bodega_origen_id)
                ->where('ubicacion_id', $this->ubicacion_origen_id)
                ->where('estado', 1)
                ->first();

            if (!$inventarioOrigen) {
                throw new \Exception('No se encontró inventario en origen');
            }

            // ✅ VALIDACIÓN: No permitir transferir más de lo disponible
            if ($this->cantidad > $inventarioOrigen->stock) {
                throw new \Exception("Stock insuficiente. Disponible: {$inventarioOrigen->stock}, Solicitado: {$this->cantidad}");
            }

            // ✅ Registrar en log la operación
            \Log::info("📦 Ejecutando transferencia", [
                'codigo' => $this->codigo_transferencia,
                'item_id' => $this->item_id,
                'cantidad_transferir' => $this->cantidad,
                'stock_actual_origen' => $inventarioOrigen->stock,
                'stock_resultante_origen' => $inventarioOrigen->stock - $this->cantidad
            ]);

            // ✅ Restar el stock en origen (puede quedar en 0, pero NO negativo)
            $inventarioOrigen->stock -= $this->cantidad;
            $inventarioOrigen->save();

            \Log::info("✅ Stock origen actualizado", [
                'inventario_id' => $inventarioOrigen->id,
                'item_id' => $this->item_id,
                'stock_nuevo' => $inventarioOrigen->stock
            ]);

            // 2. Incrementar stock en destino (o crear registro)
            $inventarioDestino = Inventario::where('item_id', $this->item_id)
                ->where('bodega_id', $this->bodega_destino_id)
                ->where('ubicacion_id', $this->ubicacion_destino_id)
                ->where(function ($query) {
                    if ($this->subdivision_percha_destino_id) {
                        $query->where('subdivision_percha_id', $this->subdivision_percha_destino_id);
                    } else {
                        $query->whereNull('subdivision_percha_id');
                    }
                })
                ->where(function ($query) {
                    if ($this->fila_destino_id) {
                        $query->where('fila_id', $this->fila_destino_id);
                    } else {
                        $query->whereNull('fila_id');
                    }
                })
                ->where(function ($query) {
                    if ($this->cajon_destino_id) {
                        $query->where('cajon_id', $this->cajon_destino_id);
                    } else {
                        $query->whereNull('cajon_id');
                    }
                })
                ->where(function ($query) {
                    if ($this->subdivision_destino) {
                        $query->where('subdivision', $this->subdivision_destino);
                    } else {
                        $query->whereNull('subdivision');
                    }
                })
                ->where('estado', 1)
                ->first();

            if ($inventarioDestino) {
                // Ya existe, solo incrementar
                $inventarioDestino->increment('stock', $this->cantidad);

                \Log::info("✅ Stock destino incrementado", [
                    'inventario_id' => $inventarioDestino->id,
                    'stock_nuevo' => $inventarioDestino->stock
                ]);
            } else {
                // No existe, crear nuevo registro
                $nuevoInventario = Inventario::create([
                    'item_id' => $this->item_id,
                    'bodega_id' => $this->bodega_destino_id,
                    'ubicacion_id' => $this->ubicacion_destino_id,
                    'subdivision_percha_id' => $this->subdivision_percha_destino_id,
                    'fila_id' => $this->fila_destino_id,
                    'cajon_id' => $this->cajon_destino_id,
                    'subdivision' => $this->subdivision_destino,
                    'stock' => $this->cantidad,
                    'id_auditoria' => $this->id_auditoria,
                    'estado' => 1,
                ]);

                \Log::info("✅ Nuevo inventario destino creado", [
                    'inventario_id' => $nuevoInventario->id,
                    'stock' => $this->cantidad
                ]);
            }

            // 3. Registrar movimiento
            Movimiento::create([
                'inventario_id' => $inventarioOrigen->id,
                'item_id' => $this->item_id,
                'usuario_id' => $this->id_auditoria,
                'bodega_origen_id' => $this->bodega_origen_id,
                'ubicacion_origen_id' => $this->ubicacion_origen_id,
                'subdivision_percha_origen_id' => $this->subdivision_percha_origen_id,
                'fila_origen_id' => $this->fila_origen_id,
                'cajon_origen_id' => $this->cajon_origen_id,
                'subdivision_origen' => $this->subdivision_origen,
                'bodega_destino_id' => $this->bodega_destino_id,
                'ubicacion_destino_id' => $this->ubicacion_destino_id,
                'subdivision_percha_destino_id' => $this->subdivision_percha_destino_id,
                'fila_destino_id' => $this->fila_destino_id,
                'cajon_destino_id' => $this->cajon_destino_id,
                'subdivision_destino' => $this->subdivision_destino,
                'cantidad' => $this->cantidad,
                'observaciones' => 'Transferencia: ' . $this->codigo_transferencia,
            ]);

            // 4. Actualizar estado de transferencia a true (completada)
            $this->update([
                'estado' => true,
                'fecha_transferencia' => now(),
            ]);

            DB::commit();

            \Log::info("✅ Transferencia ejecutada exitosamente", [
                'codigo' => $this->codigo_transferencia,
                'item' => $this->item->codigo ?? $this->item_id,
                'cantidad' => $this->cantidad,
                'origen' => $this->getUbicacionOrigenCompleta(),
                'destino' => $this->getUbicacionDestinoCompleta()
            ]);

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('❌ Error al ejecutar transferencia: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }

  
    /**
     * Obtener badge de estado
     */
    public function getBadgeEstado()
    {
        if (is_null($this->estado)) {
            return '<span class="badge badge-secondary">Sin ejecutar</span>';
        }

        return $this->estado
            ? '<span class="badge badge-success">Completada</span>'
            : '<span class="badge badge-danger">Cancelada</span>';
    }

    /**
     * Obtener ubicación completa de origen
     */
    public function getUbicacionOrigenCompleta()
    {
        $ubicacion = $this->bodegaOrigen->nombre ?? '';

        if ($this->ubicacionOrigen) {
            $ubicacion .= ' > ' . $this->ubicacionOrigen->nombre_principal;
        }
        if ($this->subdivisionPerchaOrigen) {
            $ubicacion .= ' > ' . $this->subdivisionPerchaOrigen->nombre;
        }
        if ($this->fila_origen_id) {
            $ubicacion .= ' > Fila ' . $this->fila_origen_id;
        }
        if ($this->cajonOrigen) {
            $ubicacion .= ' > ' . $this->cajonOrigen->nombre_cajon;
        }
        if ($this->subdivision_origen) {
            $ubicacion .= ' > Subdiv. ' . $this->subdivision_origen;
        }

        return $ubicacion;
    }

    /**
     * Obtener ubicación completa de destino
     */
    public function getUbicacionDestinoCompleta()
    {
        $ubicacion = $this->bodegaDestino->nombre ?? '';

        if ($this->ubicacionDestino) {
            $ubicacion .= ' > ' . $this->ubicacionDestino->nombre_principal;
        }
        if ($this->subdivisionPerchaDestino) {
            $ubicacion .= ' > ' . $this->subdivisionPerchaDestino->nombre;
        }
        if ($this->fila_destino_id) {
            $ubicacion .= ' > Fila ' . $this->fila_destino_id;
        }
        if ($this->cajonDestino) {
            $ubicacion .= ' > ' . $this->cajonDestino->nombre_cajon;
        }
        if ($this->subdivision_destino) {
            $ubicacion .= ' > Subdiv. ' . $this->subdivision_destino;
        }

        return $ubicacion;
    }
}