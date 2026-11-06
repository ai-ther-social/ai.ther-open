<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidBrazilianTaxId implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = is_string($value) ? preg_replace('/\D/', '', $value) : null;

        if ($digits === null || ! in_array(strlen($digits), [11, 14], true)
            || preg_match('/^(\d)\1+$/', $digits)
            || ! $this->hasValidDigits($digits)) {
            $fail('Informe um CPF ou CNPJ válido.');
        }
    }

    private function hasValidDigits(string $digits): bool
    {
        $baseLength = strlen($digits) - 2;

        for ($position = $baseLength; $position < strlen($digits); $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $weight = strlen($digits) === 11
                    ? $position + 1 - $index
                    : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2][$index + (13 - $position)];
                $sum += (int) $digits[$index] * $weight;
            }

            $remainder = $sum % 11;
            $expected = strlen($digits) === 11
                ? ($sum * 10) % 11 % 10
                : ($remainder < 2 ? 0 : 11 - $remainder);

            if ((int) $digits[$position] !== $expected) {
                return false;
            }
        }

        return true;
    }
}
