<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniqueBodegaCombination implements ValidationRule
{
    protected $ignoreId;

    // Constructor para aceptar el ID de la bodega a ignorar
    public function __construct($ignoreId = null)
    {
        $this->ignoreId = $ignoreId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $direccion = request('direccion');

        $query = DB::table('bodegas')
            ->where('nombre', $value) // $value es el nombre de la bodega
            ->where('direccion', $direccion);

        // CLAVE: Si se proporciona un ID, excluimos ese registro de la búsqueda.
        if ($this->ignoreId) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail('Ya existe otra bodega con el mismo nombre y la misma dirección.');
        }
    }
}
