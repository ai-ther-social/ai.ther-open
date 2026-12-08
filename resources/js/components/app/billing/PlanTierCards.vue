<script setup lang="ts">
import { IconBuilding, IconCheck } from '@tabler/icons-vue';

import PlanFeatureInfo from '@/components/app/billing/PlanFeatureInfo.vue';
import {
    annualDiscountPercent,
    annualMonthsFree,
    annualSavingsCents,
    formatBrlFromCents,
    monthlyEquivalentCents,
} from '@/components/app/billing/planFormatting';
import type { BillingInterval } from '@/types/app/plan';

export interface PlanTierCardItem {
    id?: string;
    slug: string;
    name: string;
    workspace_limit: number | null;
    monthly_price_cents: number;
    annual_price_cents: number | null;
    annual_discount_percent?: number;
    annual_available: boolean;
    is_recommended: boolean;
    editor_limit?: number;
    viewer_limit?: number | null;
    monthly_content_limit?: number;
    monthly_credits_limit?: number;
    monthly_publication_credits_limit?: number;
}

export interface PlanQuotaMetricLabels {
    contents: string;
    credits: string;
    publicationCredits: string;
    editors: string;
}

const props = withDefaults(
    defineProps<{
        plans: PlanTierCardItem[];
        interval: BillingInterval;
        selectable?: boolean;
        selectedSlug?: string | null;
        cardTestIdPrefix?: string;
        quotaMetricLabels?: PlanQuotaMetricLabels | null;
        locale?: string;
    }>(),
    {
        selectable: false,
        selectedSlug: null,
        cardTestIdPrefix: 'plan-card',
        quotaMetricLabels: null,
        locale: undefined,
    },
);

const emit = defineEmits<{
    select: [slug: string];
}>();

const CARD_HIGHLIGHTS = ['networks_all', 'ai', 'mcp', 'calendar'] as const;
const TIER_SLUGS = ['anjo', 'querubim', 'serafim'] as const;
type TierSlug = (typeof TIER_SLUGS)[number];
const TIER_BULLET_KEYS: Record<TierSlug, readonly string[]> = {
    anjo: ['b1', 'b2', 'b3', 'b4'],
    querubim: ['b1', 'b2', 'b3', 'b4', 'b5'],
    serafim: ['b1', 'b2', 'b3', 'b4', 'b5'],
};

const isTierSlug = (slug: string): slug is TierSlug =>
    (TIER_SLUGS as readonly string[]).includes(slug);

const isYearlyFor = (plan: PlanTierCardItem): boolean =>
    props.interval === 'yearly' &&
    plan.annual_available === true &&
    typeof plan.annual_price_cents === 'number' &&
    plan.annual_price_cents > 0;

const formatNumber = (value: number): string =>
    new Intl.NumberFormat(props.locale ?? 'pt-BR').format(value);

const isSelected = (plan: PlanTierCardItem): boolean =>
    props.selectable && plan.slug === props.selectedSlug;

const cardClasses = (plan: PlanTierCardItem): string => {
    if (props.selectable) {
        if (isSelected(plan)) {
            return 'cursor-pointer border-primary-strong bg-primary-selected shadow-md';
        }

        if (plan.is_recommended) {
            return 'cursor-pointer border-primary-strong bg-card shadow-sm hover:bg-primary-selected/40';
        }

        return 'cursor-pointer border-brand-border bg-card shadow-xs hover:bg-accent';
    }

    if (plan.is_recommended) {
        return 'border-primary-strong bg-primary-selected/70 shadow-md';
    }

    return 'border-brand-border bg-card shadow-sm';
};

const handleCardClick = (plan: PlanTierCardItem): void => {
    if (props.selectable) {
        emit('select', plan.slug);
    }
};
</script>

<template>
    <div
        class="grid items-stretch gap-5 text-start md:grid-cols-3 md:pt-3"
        :data-testid="
            cardTestIdPrefix === 'pricing-card'
                ? 'pricing-plans-grid'
                : 'plan-tier-cards'
        "
    >
        <article
            v-for="plan in plans"
            :key="plan.slug"
            :class="[
                'relative flex h-full flex-col gap-4 rounded-xl border-2 p-5 text-start transition-control',
                plan.is_recommended && 'md:-translate-y-2.5',
                cardClasses(plan),
            ]"
            :data-testid="`${cardTestIdPrefix}-${plan.slug}`"
            :data-selected="isSelected(plan) ? 'true' : undefined"
            @click="handleCardClick(plan)"
        >
            <div class="flex items-start justify-between gap-2">
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="font-heading text-2xl leading-tight font-semibold text-foreground"
                        >
                            {{ plan.name }}
                        </h3>
                        <span
                            v-if="plan.is_recommended"
                            class="shrink-0 rounded-full border-2 border-brand-border-strong bg-primary-strong px-2.5 py-0.5 font-heading text-xs font-semibold text-primary-strong-foreground"
                            :data-testid="`plan-recommended-${plan.slug}`"
                        >
                            {{ $t('billing.plans.recommended') }}
                        </span>
                        <slot
                            name="badge"
                            :plan="plan"
                        />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ $t(`billing.plans.${plan.slug}_tagline`) }}
                    </p>
                </div>

                <span
                    v-if="selectable"
                    :class="[
                        'mt-1 inline-flex size-5 shrink-0 items-center justify-center rounded-full border-2 transition-control',
                        isSelected(plan)
                            ? 'border-primary-strong bg-primary-strong text-primary-strong-foreground'
                            : 'border-brand-border bg-card',
                    ]"
                    aria-hidden="true"
                >
                    <IconCheck
                        v-if="isSelected(plan)"
                        class="size-3.5 stroke-[3]"
                    />
                </span>
            </div>

            <div class="flex flex-col gap-1.5">
                <template v-if="isYearlyFor(plan)">
                    <p class="flex items-baseline gap-1 whitespace-nowrap">
                        <span
                            class="font-heading text-4xl leading-none font-semibold tracking-tight text-foreground tabular-nums"
                            :data-testid="
                                cardTestIdPrefix === 'pricing-card'
                                    ? `pricing-annual-price-${plan.slug}`
                                    : `plan-price-${plan.slug}`
                            "
                            >{{
                                formatBrlFromCents(
                                    monthlyEquivalentCents(plan, interval),
                                    locale,
                                )
                            }}</span
                        >
                        <span
                            class="text-sm font-medium text-muted-foreground"
                            >{{ $t('billing.plans.per_month') }}</span
                        >
                    </p>
                    <p
                        class="text-sm text-muted-foreground tabular-nums"
                        :data-testid="
                            cardTestIdPrefix === 'pricing-card'
                                ? `pricing-annual-total-${plan.slug}`
                                : `plan-price-note-${plan.slug}`
                        "
                    >
                        <s class="me-1.5">{{
                            formatBrlFromCents(plan.monthly_price_cents, locale)
                        }}</s>
                        {{
                            $t('billing.plans.billed_yearly_price', {
                                price: formatBrlFromCents(
                                    plan.annual_price_cents ?? 0,
                                    locale,
                                ),
                            })
                        }}
                    </p>
                    <div
                        v-if="annualSavingsCents(plan) > 0"
                        class="flex flex-wrap items-center gap-1.5 pt-0.5"
                        :data-testid="
                            cardTestIdPrefix === 'pricing-card'
                                ? `pricing-annual-${plan.slug}`
                                : undefined
                        "
                    >
                        <span
                            class="inline-flex w-fit items-center gap-1 rounded-full border-2 border-brand-border bg-candy-mint px-2.5 py-0.5 font-heading text-xs font-semibold text-foreground tabular-nums"
                            :data-testid="`plan-save-${plan.slug}`"
                        >
                            {{
                                $tChoice(
                                    'billing.plans.months_free',
                                    annualMonthsFree(plan),
                                    {
                                        count: String(annualMonthsFree(plan)),
                                    },
                                )
                            }}
                            ·
                            {{ String(annualDiscountPercent(plan)) }}%
                        </span>
                        <span
                            class="text-xs font-medium text-success-text tabular-nums"
                        >
                            {{
                                $t('billing.plans.save_amount_year', {
                                    amount: formatBrlFromCents(
                                        annualSavingsCents(plan),
                                        locale,
                                    ),
                                })
                            }}
                        </span>
                    </div>
                </template>

                <template v-else>
                    <p class="flex items-baseline gap-1 whitespace-nowrap">
                        <span
                            class="font-heading text-4xl leading-none font-semibold tracking-tight text-foreground tabular-nums"
                            :data-testid="`plan-price-${plan.slug}`"
                            >{{
                                formatBrlFromCents(
                                    plan.monthly_price_cents,
                                    locale,
                                )
                            }}</span
                        >
                        <span
                            class="text-sm font-medium text-muted-foreground"
                            >{{ $t('billing.plans.per_month') }}</span
                        >
                    </p>
                    <p
                        class="text-sm text-muted-foreground tabular-nums"
                        :data-testid="`plan-price-note-${plan.slug}`"
                    >
                        {{ $t('billing.subscribe.billed_monthly') }}
                    </p>
                </template>
            </div>

            <div
                class="flex items-center gap-2.5 rounded-lg border-2 border-brand-border bg-muted px-3 py-2.5 shadow-2xs"
                :data-testid="`plan-workspaces-${plan.slug}`"
            >
                <span
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border-2 border-brand-border bg-card text-primary-text"
                >
                    <IconBuilding class="size-4" />
                </span>
                <span
                    class="inline-flex flex-1 items-center gap-1.5 font-heading text-sm font-semibold text-foreground"
                >
                    <span>
                        <template v-if="plan.workspace_limit === null">
                            {{ $t('billing.plans.workspaces_unlimited') }}
                        </template>
                        <template v-else>
                            {{
                                $tChoice(
                                    'billing.plans.limits.workspaces',
                                    plan.workspace_limit,
                                    {
                                        count: String(plan.workspace_limit),
                                    },
                                )
                            }}
                        </template>
                    </span>
                    <PlanFeatureInfo
                        :label="$t('billing.plans.workspaces_tooltip')"
                        :testid="`plan-workspaces-info-${plan.slug}`"
                        @click.stop
                    />
                </span>
            </div>

            <div
                v-if="
                    quotaMetricLabels &&
                    typeof plan.monthly_content_limit === 'number' &&
                    typeof plan.monthly_credits_limit === 'number' &&
                    typeof plan.monthly_publication_credits_limit === 'number'
                "
                class="grid grid-cols-3 gap-2"
            >
                <div
                    class="rounded-lg border-2 border-brand-border bg-card px-2.5 py-2 shadow-2xs"
                >
                    <span
                        class="block font-heading text-base leading-tight font-semibold text-foreground tabular-nums"
                    >
                        {{ formatNumber(plan.monthly_content_limit) }}
                    </span>
                    <span
                        class="block text-[11px] leading-snug text-muted-foreground"
                    >
                        {{ quotaMetricLabels.contents }}
                    </span>
                </div>
                <div
                    class="rounded-lg border-2 border-brand-border bg-card px-2.5 py-2 shadow-2xs"
                >
                    <span
                        class="block font-heading text-base leading-tight font-semibold text-foreground tabular-nums"
                    >
                        {{ formatNumber(plan.monthly_credits_limit) }}
                    </span>
                    <span
                        class="block text-[11px] leading-snug text-muted-foreground"
                    >
                        {{ quotaMetricLabels.credits }}
                    </span>
                </div>
                <div
                    class="rounded-lg border-2 border-brand-border bg-card px-2.5 py-2 shadow-2xs"
                    :data-testid="`pricing-x-credits-${plan.slug}`"
                >
                    <span
                        class="block font-heading text-base leading-tight font-semibold text-foreground tabular-nums"
                    >
                        {{
                            formatNumber(plan.monthly_publication_credits_limit)
                        }}
                    </span>
                    <span
                        class="block text-[11px] leading-snug text-muted-foreground"
                    >
                        {{ quotaMetricLabels.publicationCredits }}
                    </span>
                </div>
            </div>

            <div
                class="flex flex-1 flex-col gap-2.5 border-t-2 border-brand-border pt-3.5 text-sm text-foreground"
            >
                <template v-if="isTierSlug(plan.slug)">
                    <p
                        v-if="plan.slug !== 'anjo'"
                        class="font-heading text-xs font-semibold text-muted-foreground"
                    >
                        {{ $t(`billing.plans.tiers.${plan.slug}.heading`) }}
                    </p>
                    <ul class="flex flex-col gap-2">
                        <li
                            v-for="bulletKey in TIER_BULLET_KEYS[plan.slug]"
                            :key="bulletKey"
                            class="flex items-start gap-2"
                        >
                            <IconCheck
                                class="mt-0.5 size-4 shrink-0 stroke-[2.5] text-success-text"
                                aria-hidden="true"
                            />
                            <span>{{
                                $t(
                                    `billing.plans.tiers.${plan.slug}.${bulletKey}`,
                                )
                            }}</span>
                        </li>
                    </ul>
                </template>
                <ul v-else class="flex flex-col gap-2">
                    <li
                        v-for="featureKey in CARD_HIGHLIGHTS"
                        :key="featureKey"
                        class="flex items-start gap-2"
                    >
                        <IconCheck
                            class="mt-0.5 size-4 shrink-0 stroke-[2.5] text-success-text"
                            aria-hidden="true"
                        />
                        <span>{{
                            $t(`billing.plans.features.${featureKey}`)
                        }}</span>
                    </li>
                    <li
                        v-if="
                            quotaMetricLabels &&
                            typeof plan.editor_limit === 'number'
                        "
                        class="flex items-start gap-2"
                    >
                        <IconCheck
                            class="mt-0.5 size-4 shrink-0 stroke-[2.5] text-success-text"
                            aria-hidden="true"
                        />
                        <span>
                            {{ formatNumber(plan.editor_limit) }}
                            {{ quotaMetricLabels.editors }}
                        </span>
                    </li>
                </ul>
            </div>

            <div v-if="$slots.footer" class="mt-auto pt-2" @click.stop>
                <slot
                    name="footer"
                    :plan="plan"
                    :selected="isSelected(plan)"
                    :is-yearly="isYearlyFor(plan)"
                />
            </div>
        </article>
    </div>
</template>
