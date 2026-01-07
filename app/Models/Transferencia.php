<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Transferencia extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo_transferencia',
        'usuario_solicitante_id',
        'usuario_autoriza_id',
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
        'estado',
        'observaciones',
        'motivo_rechazo',
        'fecha_solicitud',
        'fecha_autorizacion',
        'fecha_completada',
        'estado_activo',
    ];

    protected $casts = [
        'fecha_solicitud' => 'datetime',
        'fecha_autorizacion' => 'datetime',
        'fecha_completada' => 'datetime',
        'estado_activo' => 'boolean',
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
    public function usuarioSolicitante()
    {
        return $this->belongsTo(User::class, 'usuario_solicitante_id');
    }

    public function usuarioAutoriza()
    {
        return $this->belongsTo(User::class, 'usuario_autoriza_id');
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
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente')->where('estado_activo', true);
    }

    public function scopeAprobadas($query)
    {
        return $query->where('estado', 'aprobada')->where('estado_activo', true);
    }

    public function scopeCompletadas($query)
    {
        return $query->where('estado', 'completada')->where('estado_activo', true);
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
     * Aprobar transferencia
     */
    public function aprobar($usuarioId, $observaciones = null)
    {
        DB::beginTransaction();
        try {
            if (!$this->verificarStockDisponible()) {
                throw new \Exception('Stock insuficiente en la ubicación de origen');
            }

            $this->update([
                'estado' => 'aprobada',
                'usuario_autoriza_id' => $usuarioId,
                'fecha_autorizacion' => now(),
                'observaciones' => $observaciones ?? $this->observaciones,
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rechazar transferencia
     */
    public function rechazar($usuarioId, $motivo)
    {
        $this->update([
            'estado' => 'rechazada',
            'usuario_autoriza_id' => $usuarioId,
            'fecha_autorizacion' => now(),
            'motivo_rechazo' => $motivo,
        ]);
    }

    /**
     * Completar transferencia (ejecutar el movimiento físico)
     */
    public function completar()
    {
        DB::beginTransaction();
        try {
            // Verificar stock nuevamente
            if (!$this->verificarStockDisponible()) {
                throw new \Exception('Stock insuficiente para completar la transferencia');
            }

            // 1. Reducir stock en origen
            $inventarioOrigen = Inventario::where('item_id', $this->item_id)
                ->where('bodega_id', $this->bodega_origen_id)
                ->where('ubicacion_id', $this->ubicacion_origen_id)
                ->where('estado', 1)
                ->first();

            if (!$inventarioOrigen) {
                throw new \Exception('No se encontró inventario en origen');
            }

            $inventarioOrigen->stock -= $this->cantidad;
            $inventarioOrigen->save();

            // Si el stock llega a 0, marcar como inactivo
            if ($inventarioOrigen->stock <= 0) {
                $inventarioOrigen->update(['estado' => 0]);
            }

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
                ->where('estado', 1)
                ->first();

            if ($inventarioDestino) {
                $inventarioDestino->increment('stock', $this->cantidad);
            } else {
                Inventario::create([
                    'item_id' => $this->item_id,
                    'bodega_id' => $this->bodega_destino_id,
                    'ubicacion_id' => $this->ubicacion_destino_id,
                    'subdivision_percha_id' => $this->subdivision_percha_destino_id,
                    'fila_id' => $this->fila_destino_id,
                    'cajon_id' => $this->cajon_destino_id,
                    'subdivision' => $this->subdivision_destino,
                    'stock' => $this->cantidad,
                    'id_auditoria' => $this->usuario_autoriza_id,
                    'estado' => true,
                ]);
            }

            // 3. Registrar movimiento
            Movimiento::create([
                'inventario_id' => $inventarioOrigen->id,
                'item_id' => $this->item_id,
                'usuario_id' => $this->usuario_autoriza_id,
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
                'tipo_movimiento' => 'transferencia',
            ]);

            // 4. Actualizar estado de transferencia
            $this->update([
                'estado' => 'completada',
                'fecha_completada' => now(),
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Obtener badge de estado
     */
    public function getBadgeEstado()
    {
        $badges = [
            'pendiente' => '<span class="badge badge-warning">Pendiente</span>',
            'aprobada' => '<span class="badge badge-info">Aprobada</span>',
            'rechazada' => '<span class="badge badge-danger">Rechazada</span>',
            'completada' => '<span class="badge badge-success">Completada</span>',
            'cancelada' => '<span class="badge badge-secondary">Cancelada</span>',
        ];

        return $badges[$this->estado] ?? '<span class="badge badge-secondary">Desconocido</span>';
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