<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SupportMcpToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportMcpToken>
 */
class SupportMcpTokenFactory extends Factory
{
    protected $model = SupportMcpToken::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plainText = SupportMcpToken::TOKEN_PREFIX.bin2hex(random_bytes(24));

        return [
            'name' => fake()->words(3, true),
            'token_hash' => hash('sha256', $plainText),
            'token_prefix' => substr($plainText, 0, 16),
            'created_by_user_id' => null,
            'last_used_at' => null,
            'revoked_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => [
            'revoked_at' => now(),
        ]);
    }
}
