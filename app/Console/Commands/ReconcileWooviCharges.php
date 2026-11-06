<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AnnualPayment;
use App\Services\Billing\Woovi\WooviClient;
use App\Support\Billing\AnnualCheckout;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Woovi delivers webhooks "at least once", out of order and without idempotency,
 * so one can be lost and a paid charge would never settle. The API is the source
 * of truth; this replays the state machine the webhook would have driven.
 */
class ReconcileWooviCharges extends Command
{
    protected $signature = 'woovi:reconcile
                            {--hours=48 : How far back to look at annual payments}
                            {--dry-run : Report the drift without settling anything}';

    protected $description = 'Settle annual Pix charges whose Woovi webhook never arrived';

    private const EVENT_COMPLETED = 'OPENPIX:CHARGE_COMPLETED';

    private const EVENT_EXPIRED = 'OPENPIX:CHARGE_EXPIRED';

    public function handle(AnnualCheckout $checkout): int
    {
        if ((string) config('woovi.app_id') === '' || (string) config('woovi.base_url') === '') {
            $this->error('Woovi is not configured. Set WOOVI_APP_ID and WOOVI_BASE_URL.');

            return self::FAILURE;
        }

        $client = app(WooviClient::class);
        $dryRun = (bool) $this->option('dry-run');
        $summary = ['settled' => 0, 'expired' => 0, 'unchanged' => 0, 'errors' => 0];

        $this->unsettledPayments()->chunkById(
            100,
            function ($payments) use ($client, $checkout, $dryRun, &$summary): void {
                foreach ($payments as $payment) {
                    try {
                        $outcome = $this->reconcile($client, $checkout, $payment, $dryRun);
                        $summary[$outcome]++;

                        if ($outcome === 'unchanged') {
                            continue;
                        }

                        $this->line("[{$outcome}] annual payment {$payment->id} ({$payment->woovi_correlation_id})");
                        Log::info('Woovi charge reconciled', [
                            'annual_payment_id' => $payment->id,
                            'correlation_id' => $payment->woovi_correlation_id,
                            'outcome' => $outcome,
                            'dry_run' => $dryRun,
                        ]);
                    } catch (Throwable $exception) {
                        $summary['errors']++;
                        $this->warn("[error] annual payment {$payment->id}: {$exception->getMessage()}");
                        Log::warning('Woovi charge reconciliation failed', [
                            'annual_payment_id' => $payment->id,
                            'correlation_id' => $payment->woovi_correlation_id,
                            'exception' => $exception,
                        ]);
                    }
                }
            },
        );

        $this->info(sprintf(
            'Woovi reconciliation: %d settled, %d expired, %d unchanged, %d errors.',
            $summary['settled'],
            $summary['expired'],
            $summary['unchanged'],
            $summary['errors'],
        ));

        return self::SUCCESS;
    }

    /** @return Builder<AnnualPayment> */
    private function unsettledPayments(): Builder
    {
        $since = CarbonImmutable::now()->subHours(max(1, (int) $this->option('hours')));

        return AnnualPayment::query()
            ->paidByWoovi()
            ->whereIn('status', ['pending', 'failed', 'expired'])
            ->where(function (Builder $query) use ($since): void {
                $query->where('created_at', '>=', $since)->orWhere('updated_at', '>=', $since);
            })
            ->orderBy('created_at');
    }

    /** @return string One of settled, expired, unchanged. */
    private function reconcile(
        WooviClient $client,
        AnnualCheckout $checkout,
        AnnualPayment $payment,
        bool $dryRun,
    ): string {
        /** @var array<string, mixed> $charge */
        $charge = $client->retrieveCharge((string) $payment->woovi_correlation_id)['charge'] ?? [];

        $remoteStatus = $charge['status'] ?? null;

        if ($remoteStatus === 'COMPLETED' && in_array($payment->status, ['pending', 'failed', 'expired'], true)) {
            if (! $dryRun) {
                $checkout->fulfillWooviCharge($this->webhookPayload($charge), self::EVENT_COMPLETED);
            }

            return 'settled';
        }

        if ($remoteStatus === 'EXPIRED' && $payment->status === 'pending') {
            if (! $dryRun) {
                $checkout->fulfillWooviCharge($this->webhookPayload($charge), self::EVENT_EXPIRED);
            }

            return 'expired';
        }

        return 'unchanged';
    }

    /**
     * `charge` on the webhook is the same object `GET /charge/{id}` returns.
     * `pix.endToEndId` only exists on the event, so a reconciled payment settles
     * with a null `woovi_end_to_end_id`.
     *
     * @param  array<string, mixed>  $charge
     * @return array<string, mixed>
     */
    private function webhookPayload(array $charge): array
    {
        return ['charge' => $charge, 'pix' => ['endToEndId' => null]];
    }
}
