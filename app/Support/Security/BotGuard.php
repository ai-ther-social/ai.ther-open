<?php

declare(strict_types=1);

namespace App\Support\Security;

use App\Rules\HumanSubmission;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Defesa simples contra bots em formulários públicos (cadastro e feedback).
 *
 * Duas checagens sem dependência externa:
 *
 *  1. honeypot — um campo que o humano não vê nem preenche; bot preenche.
 *  2. tempo — o formulário carrega um token assinado com o instante em que a
 *     página foi servida. Envio rápido demais (< 3s) ou velho demais (> 2h)
 *     conta como bot. O token é cifrado com a APP_KEY, então o cliente não
 *     consegue forjar um instante válido.
 *
 * Quando o Cloudflare Turnstile entrar, ele substitui/complementa esta classe
 * (mesmo ponto de validação: a rule HumanSubmission).
 */
final class BotGuard
{
    public const string HoneypotField = 'website';

    public const string TokenField = 'bot_token';

    private const int MinSeconds = 3;

    private const int MaxSeconds = 7200;

    /**
     * Regras de validação do formulário (vazio quando o guard está desligado,
     * como na suíte de testes).
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        if (! config('trypost.security.bot_guard', true)) {
            return [];
        }

        return [
            self::HoneypotField => ['nullable', 'string', 'max:0'],
            self::TokenField => ['required', 'string', new HumanSubmission],
        ];
    }

    public static function token(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    public static function tripped(Request $request): bool
    {
        if (! config('trypost.security.bot_guard', true)) {
            return false;
        }

        if (filled($request->input(self::HoneypotField))) {
            return true;
        }

        $age = self::ageInSeconds($request);

        return $age === null || $age < self::MinSeconds || $age > self::MaxSeconds;
    }

    private static function ageInSeconds(Request $request): ?int
    {
        $token = $request->input(self::TokenField);

        if (! is_string($token) || $token === '') {
            return null;
        }

        try {
            $issuedAt = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return now()->getTimestamp() - $issuedAt;
    }
}
