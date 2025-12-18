<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unidad_medida extends Model
{
    use HasFactory;
    protected $table = 'unidad_medida';

    protected $fillable = [
        'nombre',
        'abreviatura',
        'estado'
    ];
    public function Item()
    {
        return $this->hasMany(Item::class);
    }
    
}
