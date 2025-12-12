<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CedulaEcuatoriana implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!preg_match('/^\d{10}$/', $value)) {
            $fail('La cédula debe tener exactamente 10 dígitos.');
            return;
        }

        $provincia = intval(substr($value, 0, 2));
        if ($provincia < 1 || $provincia > 24) {
            $fail('La cédula ingresada no es válida (provincia incorrecta).');
            return;
        }

        $digitoVerificador = intval($value[9]);
        $suma = 0;

        for ($i = 0; $i < 9; $i++) {
            $digito = intval($value[$i]);
            if ($i % 2 === 0) {
                $digito *= 2;
                if ($digito > 9) {
                    $digito -= 9;
                }
            }
            $suma += $digito;
        }

        $resultado = 10 - ($suma % 10);
        $digitoCalculado = $resultado === 10 ? 0 : $resultado;

        if ($digitoCalculado !== $digitoVerificador) {
            $fail('La cédula ingresada no es válida.');
        }
    }
}
