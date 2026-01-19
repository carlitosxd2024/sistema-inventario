<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Devolucion extends Model
{
    use HasFactory;

    protected $table = 'devoluciones';

    protected $fillable = [
        'codigo',
        'solicitud_suministro_id',
        'user_id',
        'responsable_id',
        'fecha_devolucion',
        'estado',
        'observacion'
    ];

    protected $casts = [
        'fecha_devolucion' => 'date',
    ];

    public function solicitudSuministro()
    {
        return $this->belongsTo(SolicitudSuministro::class, 'solicitud_suministro_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function detalles()
    {
        return $this->hasMany(DevolucionDetalle::class, 'devolucion_id');
    }
}