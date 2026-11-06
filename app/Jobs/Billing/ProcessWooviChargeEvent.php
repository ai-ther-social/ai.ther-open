<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Models\AnnualPayment;
use App\Support\Billing\AnnualCheckout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Woovi sends no delivery id and delivers at least once without ordering, so the
 * idempotency key is the event name plus the charge correlation id and status.
 * The state transition itself belongs to AnnualCheckout.
 */
class ProcessWooviChargeEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @param array<string, mixed> $payload */
    public function __construct(
        public array $payload,
        public string $event,
    ) {}

    public function handle(AnnualCheckout $checkout): void
    {
        $correlationId = data_get($this->payload, 'charge.correlationID');
        $status = (string) data_get($this->payload, 'charge.status');

        if (! is_string($correlationId) || $correlationId === '') {
            Log::info('Woovi charge event without a correlation id', ['event' => $this->event]);

            return;
        }

        if ($this->alreadyProcessed($correlationId, $status)) {
            return;
        }

        try {
            DB::transaction(function () use ($checkout, $correlationId, $status): void {
                $payment = AnnualPayment::query()
                    ->where('provider', AnnualPayment::PROVIDER_WOOVI)
                    ->where('woovi_correlation_id', $correlationId)
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    // Release the claim so a redelivery can still match the payment.
                    Cache::forget($this->dedupeKey($correlationId, $status));

                    Log::info('Woovi charge event for an unknown annual payment', [
                        'event' => $this->event,
                        'correlation_id' => $correlationId,
                    ]);

                    return;
                }

                $checkout->fulfillWooviCharge($this->payload, $this->event);
            });
        } catch (Throwable $e) {
            Cache::forget($this->dedupeKey($correlationId, $status));

            throw $e;
        }
    }

    private function alreadyProcessed(string $correlationId, string $status): bool
    {
        // Woovi redelivers for about 45 minutes (10s doubling to 1280s, 8 tries),
        // so one hour absorbs every retry while still self-healing: if this
        // process dies between claiming and committing, the claim expires and
        // the payment settles on a later delivery instead of being stuck.
        return ! Cache::add($this->dedupeKey($correlationId, $status), true, now()->addHour());
    }

    private function dedupeKey(string $correlationId, string $status): string
    {
        return "woovi_webhook_event:{$this->event}:{$correlationId}:{$status}";
    }
}
