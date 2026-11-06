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
        'editor_limit',
        'viewer_limit',
        'monthly_content_limit',
        'monthly_credits_limit',
        'monthly_publication_credits_limit',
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
            'editor_limit' => 'integer',
            'viewer_limit' => 'integer',
            'monthly_content_limit' => 'integer',
            'monthly_credits_limit' => 'integer',
            'monthly_publication_credits_limit' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * Calcula o preço anual arredondando o desconto para meses grátis
     * inteiros, para que o preço anual permaneça um número redondo.
     */
    public static function annualPriceCentsFor(int $monthlyPriceCents, float $discountPercent): int
    {
        $monthsFree = (int) round($discountPercent / 100 * 12);

        return $monthlyPriceCents * (12 - $monthsFree);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function priceIdFor(Interval $interval): ?string
    {
        return $interval === Interval::Yearly
            ? $this->stripe_yearly_price_id
            : $this->stripe_monthly_price_id;
    }

    public function intervalFor(?string $priceId): Interval
    {
        return $priceId !== null && $priceId === $this->stripe_yearly_price_id
            ? Interval::Yearly
            : Interval::Monthly;
    }

    public function annualAvailable(): bool
    {
        return is_string($this->stripe_yearly_price_id) && $this->stripe_yearly_price_id !== '';
    }

    public function getAnnualAvailableAttribute(): bool
    {
        return $this->annualAvailable();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_archived', false)
            ->whereIn('slug', array_map(
                fn (Slug $slug): string => $slug->value,
                array_filter(Slug::cases(), fn (Slug $slug): bool => $slug->isLaunchTier()),
            ));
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
}
