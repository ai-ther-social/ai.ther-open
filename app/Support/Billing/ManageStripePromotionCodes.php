<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;
use Throwable;

class ManageStripePromotionCodes
{
    public function __construct(
        private readonly StripeClientFactory $stripeFactory,
        private readonly CreateStripeCoupon $createStripeCoupon,
    ) {}

    /**
     * List Stripe promotion codes with their backing coupon details.
     *
     * @return array{
     *     items: list<array{
     *         id: string,
     *         code: string,
     *         active: bool,
     *         times_redeemed: int,
     *         max_redemptions: int|null,
     *         expires_at: string|null,
     *         first_time_transaction: bool,
     *         coupon: array{
     *             id: string,
     *             name: string|null,
     *             percent_off: float|null,
     *             amount_off: int|null,
     *             currency: string|null,
     *             duration: string|null,
     *             duration_in_months: int|null,
     *         }|null,
     *     }>,
     *     error: string|null,
     * }
     */
    public function list(int $limit = 50): array
    {
        if (! $this->stripeFactory->isConfigured()) {
            return [
                'items' => [],
                'error' => null,
            ];
        }

        try {
            $stripe = $this->stripeFactory->make();
            $collection = $stripe->promotionCodes->all([
                'limit' => $limit,
                'expand' => ['data.coupon'],
            ]);

            $items = [];

            foreach (($collection->data ?? []) as $promotionCode) {
                $items[] = $this->mapPromotionCode($promotionCode);
            }

            return [
                'items' => $items,
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'items' => [],
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * Create a Stripe promotion code, optionally creating its backing coupon first.
     *
     * @param  array{
     *     code: string,
     *     coupon_mode: 'existing'|'create',
     *     stripe_coupon_id?: string|null,
     *     coupon_discount_type?: 'percent'|'amount'|null,
     *     coupon_percent_off?: float|int|null,
     *     coupon_amount_off_cents?: int|null,
     *     coupon_duration?: 'once'|'repeating'|'forever'|null,
     *     coupon_duration_in_months?: int|null,
     *     coupon_name?: string|null,
     *     max_redemptions?: int|null,
     *     expires_at?: string|null,
     *     first_time_transaction?: bool,
     * }  $payload
     * @return array{
     *     id: string,
     *     code: string,
     *     active: bool,
     *     times_redeemed: int,
     *     max_redemptions: int|null,
     *     expires_at: string|null,
     *     first_time_transaction: bool,
     *     coupon: array{
     *         id: string,
     *         name: string|null,
     *         percent_off: float|null,
     *         amount_off: int|null,
     *         currency: string|null,
     *         duration: string|null,
     *         duration_in_months: int|null,
     *     }|null,
     * }
     */
    public function create(array $payload): array
    {
        $stripe = $this->stripeFactory->make();
        $couponMode = (string) ($payload['coupon_mode'] ?? 'create');

        if ($couponMode === 'create') {
            $couponId = $this->createStripeCoupon->create([
                'discount_type' => (string) $payload['coupon_discount_type'],
                'percent_off' => $payload['coupon_percent_off'] ?? null,
                'amount_off_cents' => isset($payload['coupon_amount_off_cents'])
                    ? (int) $payload['coupon_amount_off_cents']
                    : null,
                'duration' => (string) $payload['coupon_duration'],
                'duration_in_months' => isset($payload['coupon_duration_in_months'])
                    ? (int) $payload['coupon_duration_in_months']
                    : null,
                'name' => $payload['coupon_name'] ?? null,
            ]);
        } else {
            $couponId = trim((string) ($payload['stripe_coupon_id'] ?? ''));
        }

        $params = [
            'coupon' => $couponId,
            'code' => strtoupper(trim((string) $payload['code'])),
        ];

        if (filled($payload['max_redemptions'] ?? null)) {
            $params['max_redemptions'] = (int) $payload['max_redemptions'];
        }

        if (filled($payload['expires_at'] ?? null)) {
            $params['expires_at'] = CarbonImmutable::parse((string) $payload['expires_at'])->getTimestamp();
        }

        if ((bool) ($payload['first_time_transaction'] ?? false)) {
            $params['restrictions'] = [
                'first_time_transaction' => true,
            ];
        }

        $promotionCode = $stripe->promotionCodes->create($params);

        return $this->mapPromotionCode($promotionCode);
    }

    public function deactivate(string $promotionCodeId): void
    {
        $stripe = $this->stripeFactory->make();

        $stripe->promotionCodes->update(trim($promotionCodeId), [
            'active' => false,
        ]);
    }

    /**
     * @return array{
     *     id: string,
     *     code: string,
     *     active: bool,
     *     times_redeemed: int,
     *     max_redemptions: int|null,
     *     expires_at: string|null,
     *     first_time_transaction: bool,
     *     coupon: array{
     *         id: string,
     *         name: string|null,
     *         percent_off: float|null,
     *         amount_off: int|null,
     *         currency: string|null,
     *         duration: string|null,
     *         duration_in_months: int|null,
     *     }|null,
     * }
     */
    private function mapPromotionCode(object $promotionCode): array
    {
        $expiresAt = isset($promotionCode->expires_at)
            ? CarbonImmutable::createFromTimestamp((int) $promotionCode->expires_at)->toIso8601String()
            : null;

        $firstTimeTransaction = false;
        if (isset($promotionCode->restrictions) && is_object($promotionCode->restrictions)) {
            $firstTimeTransaction = (bool) ($promotionCode->restrictions->first_time_transaction ?? false);
        }

        return [
            'id' => (string) $promotionCode->id,
            'code' => (string) $promotionCode->code,
            'active' => (bool) ($promotionCode->active ?? false),
            'times_redeemed' => (int) ($promotionCode->times_redeemed ?? 0),
            'max_redemptions' => isset($promotionCode->max_redemptions) ? (int) $promotionCode->max_redemptions : null,
            'expires_at' => $expiresAt,
            'first_time_transaction' => $firstTimeTransaction,
            'coupon' => $this->mapCoupon($promotionCode->coupon ?? null),
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     name: string|null,
     *     percent_off: float|null,
     *     amount_off: int|null,
     *     currency: string|null,
     *     duration: string|null,
     *     duration_in_months: int|null,
     * }|null
     */
    private function mapCoupon(mixed $coupon): ?array
    {
        if (is_string($coupon) && $coupon !== '') {
            return [
                'id' => $coupon,
                'name' => null,
                'percent_off' => null,
                'amount_off' => null,
                'currency' => null,
                'duration' => null,
                'duration_in_months' => null,
            ];
        }

        if (! is_object($coupon)) {
            return null;
        }

        return [
            'id' => (string) ($coupon->id ?? ''),
            'name' => isset($coupon->name) ? (string) $coupon->name : null,
            'percent_off' => isset($coupon->percent_off) ? (float) $coupon->percent_off : null,
            'amount_off' => isset($coupon->amount_off) ? (int) $coupon->amount_off : null,
            'currency' => isset($coupon->currency) ? strtoupper((string) $coupon->currency) : null,
            'duration' => isset($coupon->duration) ? (string) $coupon->duration : null,
            'duration_in_months' => isset($coupon->duration_in_months) ? (int) $coupon->duration_in_months : null,
        ];
    }
}
