<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SupportMcpTokenFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMcpToken extends Model
{
    /** @use HasFactory<SupportMcpTokenFactory> */
    use HasFactory, HasUuids;

    public const string TOKEN_PREFIX = 'aither_sup_';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'token_hash',
        'token_prefix',
        'created_by_user_id',
        'last_used_at',
        'revoked_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Issue a new Support MCP bearer token, persisting only its SHA-256 hash and safe prefix.
     *
     * @return array{token: self, plainTextToken: string}
     */
    public static function issue(string $name, ?User $creator = null): array
    {
        $plainTextToken = self::TOKEN_PREFIX.bin2hex(random_bytes(24));

        $token = self::query()->create([
            'name' => $name,
            'token_hash' => hash('sha256', $plainTextToken),
            'token_prefix' => substr($plainTextToken, 0, 16),
            'created_by_user_id' => $creator?->id,
        ]);

        return [
            'token' => $token,
            'plainTextToken' => $plainTextToken,
        ];
    }

    public static function findActiveByPlainText(string $plainText): ?self
    {
        $trimmed = trim($plainText);

        if ($trimmed === '') {
            return null;
        }

        return self::query()
            ->active()
            ->where('token_hash', hash('sha256', $trimmed))
            ->first();
    }

    public function revoke(): void
    {
        if ($this->revoked_at === null) {
            $this->forceFill(['revoked_at' => now()])->save();
        }
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function touchLastUsed(): void
    {
        $this->forceFill(['last_used_at' => now()])->saveQuietly();
    }
}
