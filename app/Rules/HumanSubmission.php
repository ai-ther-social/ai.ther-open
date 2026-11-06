<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Security\BotGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejeita envios que parecem de bot (honeypot preenchido ou tempo de
 * preenchimento implausível). Veja App\Support\Security\BotGuard.
 */
final class HumanSubmission implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (BotGuard::tripped(request())) {
            $fail('validation.human_submission')->translate();
        }
    }
}
