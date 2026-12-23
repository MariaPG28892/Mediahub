<?php

namespace App\Rules;

use App\Models\PalabraProhibida;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rechaza un texto que contenga alguna de las palabras prohibidas que mantiene el administrador. */
class SinPalabrasProhibidas implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && PalabraProhibida::encontradas($value)) {
            $fail('Tu reseña contiene palabras que no están permitidas en MediaHub. Revísala y vuelve a enviarla.');
        }
    }
}
