<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'slug',
        'name',
        'stripe_monthly_price_id',
        'stripe_yearly_price_id',
        'monthly_price_cents',
        'annual_price_cents',
        'annual_discount_percent',
        'workspace_limit',
        'is_recommended',
        'sort',
        'is_archived',
    ];

    protected $appends = ['annual_available'];

    protected function casts(): array
    {
        return [
            'slug' => Slug::class,
            'is_archived' => 'boolean',
            'is_recommended' => 'boolean',
            'monthly_price_cents' => 'integer',
            'annual_price_cents' => 'integer',
            'annual_discount_percent' => 'decimal:2',
            'workspace_limit' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * Annual price in whole free months, so it stays a round number.
     */
    public static function annualPriceCentsFor(int $monthlyPriceCents, float $discountPercent): int
    {
        $monthsFree = (int) round($discountPercent / 100 * 12);

        return $monthlyPriceCents * (12 - $monthsFree);
    }

    public function getAnnualAvailableAttribute(): bool
    {
        return is_string($this->stripe_yearly_price_id) && $this->stripe_yearly_price_id !== '';
    }

    public function allowsApiKeys(): bool
    {
        return $this->slug->includesDeveloperIntegrations();
    }

    public function allowsWebhooks(): bool
    {
        return $this->slug->includesDeveloperIntegrations();
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    /**
     * @param  array<int, string>  $priceIds
     */
    public function scopeForStripePrices(Builder $query, array $priceIds): Builder
    {
        return $query->where(function (Builder $query) use ($priceIds): void {
            $query->whereIn('stripe_monthly_price_id', $priceIds)
                ->orWhereIn('stripe_yearly_price_id', $priceIds);
        });
    }

    public static function intervalForStripePrice(?string $stripePriceId): ?Interval
    {
        if (blank($stripePriceId)) {
            return null;
        }

        return transform(
            self::forStripePrices([$stripePriceId])->first(),
            fn (Plan $plan): Interval => Interval::forPrice($plan, $stripePriceId),
        );
    }
}
