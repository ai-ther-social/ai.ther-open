<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AnnualPaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualPayment extends Model
{
    /** @use HasFactory<AnnualPaymentFactory> */
    use HasFactory, HasUuids;

    /** Provedor que criou a cobrança. `stripe` é o legado; `woovi` o novo caminho de Pix. */
    public const PROVIDER_STRIPE = 'stripe';

    public const PROVIDER_WOOVI = 'woovi';

    protected $fillable = [
        'account_id', 'plan_id', 'stripe_checkout_session_id',
        'stripe_payment_intent_id', 'amount_cents', 'method', 'status',
        'provider', 'woovi_correlation_id', 'woovi_identifier',
        'woovi_end_to_end_id', 'paid_at', 'access_ends_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'access_ends_at' => 'datetime'];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopePaidByWoovi(Builder $query): Builder
    {
        return $query->where('provider', 'woovi')->whereNotNull('woovi_correlation_id');
    }

    /** O identificador externo da cobrança, seja ela do Stripe ou da Woovi. */
    public function externalReference(): ?string
    {
        return $this->provider === 'woovi'
            ? $this->woovi_correlation_id
            : $this->stripe_checkout_session_id;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
