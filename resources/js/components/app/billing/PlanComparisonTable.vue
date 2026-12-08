<script setup lang="ts">
import { IconCheck, IconMinus } from '@tabler/icons-vue';
import { computed } from 'vue';

import PlanFeatureInfo from '@/components/app/billing/PlanFeatureInfo.vue';
import {
    formatBrlFromCents,
    monthlyEquivalentCents,
} from '@/components/app/billing/planFormatting';
import type { BillingInterval } from '@/types/app/plan';

export interface PlanComparisonItem {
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

export interface ComparisonQuotaLabels {
    editors: string;
    viewers: string;
    contents: string;
    aiCredits: string;
    xCredits: string;
}

const props = withDefaults(
    defineProps<{
        plans: PlanComparisonItem[];
        interval: BillingInterval;
        selectedSlug?: string | null;
        quotaLabels?: ComparisonQuotaLabels | null;
        locale?: string;
    }>(),
    {
        selectedSlug: null,
        quotaLabels: null,
        locale: undefined,
    },
);

const INCLUDED_ROWS = [
    'networks_all',
    'calendar',
    'ideas',
    'ai',
    'mcp',
    'repurpose',
    'analytics',
    'team',
] as const;

const hasQuotaRows = computed(
    (): boolean =>
        props.quotaLabels !== null &&
        props.plans.length > 0 &&
        props.plans.every(
            (plan) =>
                typeof plan.editor_limit === 'number' &&
                typeof plan.monthly_content_limit === 'number' &&
                typeof plan.monthly_credits_limit === 'number' &&
                typeof plan.monthly_publication_credits_limit === 'number',
        ),
);

const formatNumber = (value: number): string =>
    new Intl.NumberFormat(props.locale ?? 'pt-BR').format(value);

const isHighlighted = (plan: PlanComparisonItem): boolean =>
    plan.is_recommended || plan.slug === props.selectedSlug;
</script>

<template>
    <section
        v-if="plans.length > 0"
        class="overflow-hidden rounded-xl border-2 border-brand-border bg-card shadow-sm"
        data-testid="plan-comparison-table"
    >
        <div
            class="border-b-2 border-brand-border bg-muted px-5 py-3.5 text-start"
        >
            <h2 class="font-heading text-lg font-semibold text-foreground">
                {{ $t('billing.plans.comparison.title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('billing.plans.comparison.description') }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table
                class="w-full min-w-[34rem] border-collapse text-start text-sm"
            >
                <thead>
                    <tr class="border-b-2 border-brand-border">
                        <th
                            scope="col"
                            class="w-2/5 px-5 py-3 text-start font-heading text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ $t('billing.plans.comparison.feature_column') }}
                        </th>
                        <th
                            v-for="plan in plans"
                            :key="plan.slug"
                            scope="col"
                            :class="[
                                'px-4 py-3 text-center align-bottom',
                                isHighlighted(plan)
                                    ? 'bg-primary-selected/70'
                                    : '',
                            ]"
                            :data-testid="`plan-comparison-col-${plan.slug}`"
                        >
                            <div class="flex flex-col items-center gap-1">
                                <span
                                    v-if="plan.is_recommended"
                                    class="inline-flex rounded-full border-2 border-brand-border bg-primary-strong px-2 py-px font-heading text-[10px] font-semibold tracking-wider text-primary-strong-foreground uppercase"
                                >
                                    {{ $t('billing.plans.recommended') }}
                                </span>
                                <span
                                    class="font-heading text-base font-semibold text-foreground"
                                >
                                    {{ plan.name }}
                                </span>
                                <span
                                    v-if="plan.monthly_price_cents > 0"
                                    class="font-heading text-xs font-medium text-muted-foreground tabular-nums"
                                >
                                    {{
                                        formatBrlFromCents(
                                            monthlyEquivalentCents(
                                                plan,
                                                interval,
                                            ),
                                            locale,
                                        )
                                    }}{{ $t('billing.plans.per_month') }}
                                </span>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/20">
                    <tr class="bg-muted/40">
                        <th
                            scope="row"
                            class="px-5 py-3 text-start font-medium text-foreground"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <span>{{
                                    $t('billing.plans.comparison.workspaces')
                                }}</span>
                                <PlanFeatureInfo
                                    :label="
                                        $t('billing.plans.workspaces_tooltip')
                                    "
                                    testid="plan-comparison-workspaces-info"
                                />
                            </span>
                        </th>
                        <td
                            v-for="plan in plans"
                            :key="plan.slug"
                            :class="[
                                'px-4 py-3 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                isHighlighted(plan)
                                    ? 'bg-primary-selected/70'
                                    : '',
                            ]"
                            :data-testid="`plan-comparison-workspaces-${plan.slug}`"
                        >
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
                        </td>
                    </tr>

                    <template v-if="hasQuotaRows && quotaLabels">
                        <tr>
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-start font-normal text-foreground"
                            >
                                {{ quotaLabels.editors }}
                            </th>
                            <td
                                v-for="plan in plans"
                                :key="plan.slug"
                                :class="[
                                    'px-4 py-2.5 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                    isHighlighted(plan)
                                        ? 'bg-primary-selected/70'
                                        : '',
                                ]"
                            >
                                {{ formatNumber(plan.editor_limit ?? 0) }}
                            </td>
                        </tr>
                        <tr>
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-start font-normal text-foreground"
                            >
                                {{ quotaLabels.viewers }}
                            </th>
                            <td
                                v-for="plan in plans"
                                :key="plan.slug"
                                :class="[
                                    'px-4 py-2.5 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                    isHighlighted(plan)
                                        ? 'bg-primary-selected/70'
                                        : '',
                                ]"
                            >
                                {{ formatNumber(plan.viewer_limit ?? 1) }}+
                            </td>
                        </tr>
                        <tr>
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-start font-normal text-foreground"
                            >
                                {{ quotaLabels.contents }}
                            </th>
                            <td
                                v-for="plan in plans"
                                :key="plan.slug"
                                :class="[
                                    'px-4 py-2.5 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                    isHighlighted(plan)
                                        ? 'bg-primary-selected/70'
                                        : '',
                                ]"
                            >
                                {{
                                    formatNumber(
                                        plan.monthly_content_limit ?? 0,
                                    )
                                }}
                            </td>
                        </tr>
                        <tr>
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-start font-normal text-foreground"
                            >
                                {{ quotaLabels.aiCredits }}
                            </th>
                            <td
                                v-for="plan in plans"
                                :key="plan.slug"
                                :class="[
                                    'px-4 py-2.5 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                    isHighlighted(plan)
                                        ? 'bg-primary-selected/70'
                                        : '',
                                ]"
                            >
                                {{
                                    formatNumber(
                                        plan.monthly_credits_limit ?? 0,
                                    )
                                }}
                            </td>
                        </tr>
                        <tr>
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-start font-normal text-foreground"
                            >
                                {{ quotaLabels.xCredits }}
                            </th>
                            <td
                                v-for="plan in plans"
                                :key="plan.slug"
                                :class="[
                                    'px-4 py-2.5 text-center font-heading text-sm font-semibold text-foreground tabular-nums',
                                    isHighlighted(plan)
                                        ? 'bg-primary-selected/70'
                                        : '',
                                ]"
                            >
                                {{
                                    formatNumber(
                                        plan.monthly_publication_credits_limit ??
                                            0,
                                    )
                                }}
                            </td>
                        </tr>
                    </template>

                    <tr v-for="featureKey in INCLUDED_ROWS" :key="featureKey">
                        <th
                            scope="row"
                            class="px-5 py-2.5 text-start font-normal text-foreground"
                        >
                            {{ $t(`billing.plans.features.${featureKey}`) }}
                        </th>
                        <td
                            v-for="plan in plans"
                            :key="plan.slug"
                            :class="[
                                'px-4 py-2.5 text-center',
                                isHighlighted(plan)
                                    ? 'bg-primary-selected/70'
                                    : '',
                            ]"
                        >
                            <span
                                class="inline-flex size-5 items-center justify-center rounded-full border-2 border-brand-border bg-candy-mint text-foreground"
                                :aria-label="
                                    $t('billing.plans.comparison.included')
                                "
                            >
                                <IconCheck class="size-3.5 stroke-[2.5]" />
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th
                            scope="row"
                            class="px-5 py-2.5 text-start font-normal text-foreground"
                        >
                            {{ $t('billing.plans.features.api_webhooks') }}
                        </th>
                        <td
                            v-for="plan in plans"
                            :key="plan.slug"
                            :class="[
                                'px-4 py-2.5 text-center',
                                isHighlighted(plan)
                                    ? 'bg-primary-selected/70'
                                    : '',
                            ]"
                        >
                            <span
                                v-if="
                                    plan.slug === 'querubim' ||
                                    plan.slug === 'serafim' ||
                                    plan.slug === 'workspaces'
                                "
                                class="inline-flex size-5 items-center justify-center rounded-full border-2 border-brand-border bg-candy-mint text-foreground"
                                :aria-label="
                                    $t('billing.plans.comparison.included')
                                "
                            >
                                <IconCheck class="size-3.5 stroke-[2.5]" />
                            </span>
                            <IconMinus
                                v-else
                                class="mx-auto size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
