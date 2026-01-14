<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MovimientoItem extends Model
{
    use HasFactory;

    protected $table = 'movimientos_items';

    protected $fillable = [
        'item_id',
        'bodega_id',
        'usuario_id',
        'tipo_documento',
        'numero_documento',
        'documento_id',
        'tipo_movimiento',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'stock_anterior',
        'stock_actual',
        'departamento',
        'categoria',
        'marca',
        'observaciones',
        'fecha_movimiento',
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'stock_anterior' => 'decimal:2',
        'stock_actual' => 'decimal:2',
        'fecha_movimiento' => 'datetime',
    ];

    // Relaciones
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function bodega()
    {
        return $this->belongsTo(Bodega::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Accesorios para obtener el documento origen
    public function getDocumentoOrigenAttribute()
    {
        switch ($this->tipo_documento) {
            case 'REQC':
                return SolicitudCompra::find($this->documento_id);
            case 'REQI':
                return SolicitudSuministro::find($this->documento_id);
            case 'TEMP':
                return SolicitudTemporal::find($this->documento_id);
            default:
                return null;
        }
    }

    // Scope para filtrar por tipo de documento
    public function scopeTipoDocumento($query, $tipo)
    {
        return $query->where('tipo_documento', $tipo);
    }

    // Scope para filtrar por tipo de movimiento
    public function scopeTipoMovimiento($query, $tipo)
    {
        return $query->where('tipo_movimiento', $tipo);
    }

    // Scope para filtrar por rango de fechas
    public function scopeEntreFechas($query, $desde, $hasta)
    {
        return $query->whereBetween('fecha_movimiento', [$desde, $hasta]);
    }

    // Método para obtener el nombre descriptivo del tipo de documento
    public function getTipoDocumentoNombreAttribute()
    {
        $tipos = [
            'REQC' => 'Solicitud de Compra',
            'REQI' => 'Solicitud de Suministro',
            'TEMP' => 'Solicitud Temporal'
        ];

        return $tipos[$this->tipo_documento] ?? $this->tipo_documento;
    }

    // Método para obtener el badge de tipo de movimiento
    public function getTipoMovimientoBadgeAttribute()
    {
        $badges = [
            'ENTRADA' => '<span class="badge badge-success">ENTRADA</span>',
            'SALIDA' => '<span class="badge badge-danger">SALIDA</span>',
            'TRANSFERENCIA_INTERNA' => '<span class="badge badge-info">TRANSF. INTERNA</span>',
            'TRANSFERENCIA_BODEGA' => '<span class="badge badge-warning">TRANSF. BODEGA</span>'
        ];

        return $badges[$this->tipo_movimiento] ?? '<span class="badge badge-secondary">' . $this->tipo_movimiento . '</span>';
    }

    // Método para obtener el badge de tipo de documento
    public function getTipoDocumentoBadgeAttribute()
    {
        $badges = [
            'REQC' => '<span class="badge badge-primary">REQC</span>',
            'REQI' => '<span class="badge badge-info">REQI</span>',
            'TEMP' => '<span class="badge badge-warning">TEMP</span>'
        ];

        return $badges[$this->tipo_documento] ?? '<span class="badge badge-secondary">' . $this->tipo_documento . '</span>';
    }
}