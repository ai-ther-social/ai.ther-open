<script setup lang="ts">
import { IconBuilding } from '@tabler/icons-vue';
import { computed } from 'vue';

import PlanFeatureInfo from '@/components/app/billing/PlanFeatureInfo.vue';
import PlanFeatureList from '@/components/app/billing/PlanFeatureList.vue';
import {
    annualDiscountPercent,
    annualMonthsFree,
    annualSavingsCents,
    formatBrlFromCents,
    maxAnnualMonthsFree,
    monthlyEquivalentCents,
} from '@/components/app/billing/planFormatting';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    PLAN_CHANGE_LABELS,
    isPricedPlanSlug,
    planChangeAction,
    type PlanOption,
} from '@/types/app/plan';
import type { BillingInterval } from '@/types/billing';

export type { PlanOption };

const props = withDefaults(
    defineProps<{
        plans: PlanOption[];
        interval: BillingInterval;
        currentPlanId?: string | null;
        currentInterval?: BillingInterval | null;
        disabledPlanIds?: string[];
        processing?: boolean;
    }>(),
    {
        currentPlanId: null,
        currentInterval: null,
        disabledPlanIds: () => [],
        processing: false,
    },
);

const emit = defineEmits<{
    (event: 'update:interval', value: BillingInterval): void;
    (event: 'select', planId: string): void;
}>();

const yearlyAvailable = computed(
    (): boolean =>
        props.plans.length > 0 &&
        props.plans.every((plan) => plan.annual_available),
);

const topMonthsFree = computed((): number => maxAnnualMonthsFree(props.plans));

const isCurrentPlan = (plan: PlanOption): boolean =>
    plan.id === props.currentPlanId;

const currentPlan = computed(
    (): PlanOption | null =>
        props.plans.find((plan) => plan.id === props.currentPlanId) ?? null,
);

const isCurrentSelection = (plan: PlanOption): boolean =>
    isCurrentPlan(plan) &&
    props.currentInterval !== null &&
    props.currentInterval === props.interval;

const isOverWorkspaceLimit = (plan: PlanOption): boolean =>
    props.disabledPlanIds.includes(plan.id);

const isDisabled = (plan: PlanOption): boolean =>
    props.processing ||
    isCurrentSelection(plan) ||
    isOverWorkspaceLimit(plan);

const isFeatured = (plan: PlanOption): boolean => plan.is_recommended;

const hasDynamicPrice = (plan: PlanOption): boolean =>
    plan.monthly_price_cents > 0;

const legacyPriceKey = (plan: PlanOption): string | null =>
    isPricedPlanSlug(plan.slug)
        ? `billing.subscribe.prices.${plan.slug}.${props.interval === 'yearly' ? 'yearly_per_month' : 'monthly'}`
        : null;

const legacyYearlyTotalKey = (plan: PlanOption): string | null =>
    isPricedPlanSlug(plan.slug)
        ? `billing.subscribe.prices.${plan.slug}.yearly`
        : null;

const selectLabelKey = (plan: PlanOption): string => {
    if (isCurrentSelection(plan)) {
        return 'billing.plans.current';
    }

    if (isCurrentPlan(plan)) {
        return props.interval === 'yearly'
            ? 'billing.plans.switch_to_yearly'
            : 'billing.plans.switch_to_monthly';
    }

    return PLAN_CHANGE_LABELS[planChangeAction(currentPlan.value, plan)];
};
</script>

<template>
    <div class="@container space-y-6">
        <div
            v-if="yearlyAvailable"
            class="flex flex-wrap items-center justify-center gap-3 overflow-visible pt-3"
        >
            <div
                class="inline-flex gap-1 overflow-visible rounded-xl border-2 border-brand-border bg-card p-1 shadow-xs"
            >
                <button
                    v-for="option in ['monthly', 'yearly'] as const"
                    :key="option"
                    type="button"
                    :aria-pressed="interval === option"
                    :class="[
                        'relative flex h-8 cursor-pointer items-center gap-2 rounded-lg px-3 font-heading text-sm font-medium transition-control focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring',
                        interval === option
                            ? 'bg-primary-strong text-primary-strong-foreground'
                            : 'text-foreground hover:bg-accent',
                    ]"
                    :data-testid="`plan-interval-${option}`"
                    @click="emit('update:interval', option)"
                >
                    <span>{{ $t(`billing.plans.${option}`) }}</span>
                    <span
                        v-if="option === 'yearly' && topMonthsFree > 0"
                        class="pointer-events-none absolute -top-3.5 -right-3 z-10 badge-wiggle rounded-full border-2 border-brand-border bg-candy-butter px-2 py-0.5 text-[0.7rem] leading-tight font-semibold whitespace-nowrap text-foreground shadow-2xs"
                        data-testid="plan-save-two-months"
                    >
                        {{
                            $tChoice('billing.plans.months_free', topMonthsFree, {
                                count: String(topMonthsFree),
                            })
                        }}
                    </span>
                </button>
            </div>
        </div>

        <div class="grid items-stretch gap-4 @2xl:grid-cols-2 @4xl:grid-cols-3">
            <article
                v-for="plan in plans"
                :key="plan.id"
                class="flex flex-col gap-4 rounded-xl border-2 bg-card p-5 text-start"
                :class="
                    isFeatured(plan)
                        ? 'border-primary-strong bg-primary-selected/40 shadow-md'
                        : 'border-brand-border shadow-xs'
                "
                :data-testid="`plan-card-${plan.slug}`"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex w-full items-center justify-between gap-2">
                        <h3
                            class="font-heading text-xl leading-tight font-semibold text-foreground"
                        >
                            {{ plan.name }}
                        </h3>
                        <Badge
                            v-if="isCurrentSelection(plan)"
                            variant="secondary"
                            class="shrink-0"
                        >
                            {{ $t('billing.plans.current') }}
                        </Badge>
                        <span
                            v-else-if="isFeatured(plan)"
                            class="shrink-0 rounded-full border-2 border-brand-border bg-primary-strong px-2.5 py-0.5 font-heading text-xs font-semibold text-primary-strong-foreground"
                            :data-testid="`plan-recommended-${plan.slug}`"
                        >
                            {{ $t('billing.plans.recommended') }}
                        </span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ $t(`billing.plans.${plan.slug}_tagline`) }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="flex items-baseline gap-1.5">
                        <span
                            class="font-heading text-3xl leading-none font-semibold tracking-tight text-foreground tabular-nums [word-spacing:-0.15em]"
                            :data-testid="`plan-price-${plan.slug}`"
                        >
                            <template v-if="hasDynamicPrice(plan)">
                                {{
                                    formatBrlFromCents(
                                        monthlyEquivalentCents(plan, interval),
                                    )
                                }}
                            </template>
                            <template v-else-if="legacyPriceKey(plan)">
                                {{ $t(legacyPriceKey(plan)!) }}
                            </template>
                        </span>
                        <span class="text-sm text-muted-foreground">{{
                            $t('billing.plans.per_month')
                        }}</span>
                    </p>
                    <p
                        class="text-sm text-muted-foreground tabular-nums"
                        :data-testid="`plan-price-note-${plan.slug}`"
                    >
                        <template
                            v-if="
                                interval === 'yearly' &&
                                hasDynamicPrice(plan) &&
                                plan.annual_price_cents
                            "
                        >
                            <s class="me-1">{{
                                formatBrlFromCents(plan.monthly_price_cents)
                            }}</s>
                            {{
                                $t('billing.plans.billed_yearly_price', {
                                    price: formatBrlFromCents(
                                        plan.annual_price_cents,
                                    ),
                                })
                            }}
                        </template>
                        <template
                            v-else-if="
                                interval === 'yearly' &&
                                legacyYearlyTotalKey(plan)
                            "
                        >
                            {{
                                $t('billing.plans.billed_yearly_total', {
                                    price: $t(legacyYearlyTotalKey(plan)!),
                                })
                            }}
                        </template>
                        <template v-else>
                            {{ $t('billing.subscribe.billed_monthly') }}
                        </template>
                    </p>
                    <span
                        v-if="
                            interval === 'yearly' &&
                            hasDynamicPrice(plan) &&
                            annualSavingsCents(plan) > 0
                        "
                        class="inline-flex w-fit items-center gap-1 rounded-full border-2 border-brand-border bg-candy-mint px-2 py-0.5 font-heading text-xs font-semibold text-foreground tabular-nums"
                        :data-testid="`plan-save-${plan.slug}`"
                    >
                        {{
                            $tChoice(
                                'billing.plans.months_free',
                                annualMonthsFree(plan),
                                { count: String(annualMonthsFree(plan)) },
                            )
                        }}
                        · {{ String(annualDiscountPercent(plan)) }}%
                    </span>
                </div>

                <Button
                    type="button"
                    size="lg"
                    :variant="isFeatured(plan) ? 'default' : 'outline'"
                    class="w-full"
                    :disabled="isDisabled(plan)"
                    :data-testid="`plan-select-${plan.slug}`"
                    @click="emit('select', plan.id)"
                >
                    {{ $t(selectLabelKey(plan), { plan: plan.name }) }}
                </Button>

                <p
                    v-if="isOverWorkspaceLimit(plan)"
                    class="text-xs font-medium text-destructive-text"
                    :data-testid="`plan-denied-${plan.slug}`"
                >
                    {{ $t('billing.plans.reduce_workspaces_hint') }}
                </p>

                <div
                    class="flex items-center gap-3 rounded-lg border-2 border-brand-border bg-muted px-3 py-2"
                    :data-testid="`plan-highlight-${plan.slug}`"
                >
                    <span
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border-2 border-brand-border bg-card text-primary-text"
                    >
                        <IconBuilding class="size-4" />
                    </span>
                    <p
                        class="inline-flex items-start gap-1.5 font-heading text-sm leading-5 font-semibold text-foreground"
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
                        />
                    </p>
                </div>

                <PlanFeatureList
                    :scope="plan.slug"
                    :omit="['accounts_unlimited']"
                    :include-api-access="
                        plan.slug === 'querubim' ||
                        plan.slug === 'serafim' ||
                        plan.slug === 'workspaces'
                    "
                    class="flex-1 border-t-2 border-brand-border pt-4"
                />
            </article>
        </div>
    </div>
</template>
