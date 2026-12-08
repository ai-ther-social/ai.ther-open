<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\RefundRequestStatus;
use Database\Factories\RefundRequestFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRequest extends Model
{
    /** @use HasFactory<RefundRequestFactory> */
    use HasFactory, HasUuids;

    public const string METHOD_CARD = 'card';

    public const string METHOD_PIX = 'pix';

    public const string METHOD_UNKNOWN = 'unknown';

    /**
     * @var list<string>
     */
    public const array PAYMENT_METHODS = [
        self::METHOD_CARD,
        self::METHOD_PIX,
        self::METHOD_UNKNOWN,
    ];

    public const string SOURCE_BILLING_FORM = 'billing_form';

    public const string SOURCE_PUBLIC_FORM = 'public_form';

    public const string SOURCE_SUPPORT_MCP = 'support_mcp';

    public const string SOURCE_ADMIN = 'admin';

    /**
     * @var list<string>
     */
    public const array SOURCES = [
        self::SOURCE_BILLING_FORM,
        self::SOURCE_PUBLIC_FORM,
        self::SOURCE_SUPPORT_MCP,
        self::SOURCE_ADMIN,
    ];

    /**
     * @var list<string>
     */
    public const array REASONS = [
        'accidental_renewal',
        'duplicate_charge',
        'not_using_service',
        'billing_error',
        'service_issue',
        'withdrawal_7_days',
        'other',
    ];

    protected $fillable = [
        'protocol',
        'account_id',
        'user_id',
        'invoice_id',
        'stripe_invoice_id',
        'stripe_payment_intent_id',
        'stripe_refund_id',
        'amount_cents',
        'currency',
        'payment_method',
        'source',
        'status',
        'reason',
        'details',
        'contact_email',
        'decision_notes',
        'reviewed_by_user_id',
        'reviewed_at',
        'refunded_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'status' => RefundRequestStatus::class,
            'amount_cents' => 'integer',
            'meta' => 'array',
            'reviewed_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public static function generateProtocol(): string
    {
        $date = now()->utc()->format('Ymd');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $protocol = "RF-{$date}-{$suffix}";

            if (! self::query()->where('protocol', $protocol)->exists()) {
                return $protocol;
            }
        }

        return "RF-{$date}-".strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
    }

    public function appendHistory(string $action, ?string $actor, ?string $note = null): void
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $history = is_array($meta['history'] ?? null) ? $meta['history'] : [];

        $entry = [
            'action' => $action,
            'actor' => $actor,
            'at' => now()->utc()->toIso8601String(),
        ];

        if ($note !== null && trim($note) !== '') {
            $entry['note'] = trim($note);
        }

        $history[] = $entry;
        $meta['history'] = $history;

        $this->meta = $meta;
    }

    /**
     * @return list<array{action: string, actor: ?string, note?: string, at: string}>
     */
    public function history(): array
    {
        $history = $this->meta['history'] ?? [];

        return is_array($history) ? array_values($history) : [];
    }
}
