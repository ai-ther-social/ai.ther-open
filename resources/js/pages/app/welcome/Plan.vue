<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    IconArrowRight,
    IconLock,
    IconRefresh,
    IconShieldCheck,
} from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import PlanComparisonTable from '@/components/app/billing/PlanComparisonTable.vue';
import PlanFeatureList from '@/components/app/billing/PlanFeatureList.vue';
import { maxAnnualMonthsFree } from '@/components/app/billing/planFormatting';
import PlanTierCards from '@/components/app/billing/PlanTierCards.vue';
import WelcomeContinueButton from '@/components/app/welcome/WelcomeContinueButton.vue';
import WelcomeOfferBanner from '@/components/app/welcome/WelcomeOfferBanner.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import WelcomeLayout from '@/layouts/WelcomeLayout.vue';
import { store } from '@/routes/app/welcome/plan';
import type { Offer } from '@/types/app/offer';
import type { BillingInterval, PlanOption } from '@/types/app/plan';

interface TrialSummary {
    days: number;
    requires_card: boolean;
}

const props = withDefaults(
    defineProps<{
        plans: PlanOption[];
        offer: Offer | null;
        trial?: TrialSummary | null;
        selectedPlan?: string | null;
        selectedInterval?: BillingInterval | null;
    }>(),
    {
        trial: null,
        selectedPlan: null,
        selectedInterval: null,
    },
);

const yearlyAvailable = computed(
    (): boolean =>
        props.plans.length > 0 &&
        props.plans.every((plan) => plan.annual_available),
);

const initialPlan =
    props.plans.find((plan) => plan.slug === props.selectedPlan) ??
    props.plans.find((plan) => plan.is_recommended) ??
    props.plans[0];

const selectedSlug = ref<string>(initialPlan?.slug ?? '');
const interval = ref<BillingInterval>(
    yearlyAvailable.value && props.selectedInterval === 'yearly'
        ? 'yearly'
        : 'monthly',
);
const submittingSlug = ref<string | null>(null);

const selectedPlanOption = computed((): PlanOption | undefined =>
    props.plans.find((plan) => plan.slug === selectedSlug.value),
);

const topMonthsFree = computed((): number => maxAnnualMonthsFree(props.plans));

const form = useForm({});

const submitForPlan = (slug: string): void => {
    if (form.processing) {
        return;
    }

    selectedSlug.value = slug;
    submittingSlug.value = slug;

    form.transform(() => ({
        plan: slug,
        interval: yearlyAvailable.value ? interval.value : 'monthly',
    })).submit(store(), {
        onFinish: () => {
            submittingSlug.value = null;
        },
    });
};

const submit = (): void => {
    if (!selectedPlanOption.value) {
        return;
    }

    submitForPlan(selectedPlanOption.value.slug);
};
</script>

<template>
    <Head :title="$t('welcome.plan_title')" />

    <WelcomeLayout
        :title="$t('welcome.plan_title')"
        :description="$t('welcome.plan_description')"
        step="plan"
        size="5xl"
    >
        <div class="flex flex-col gap-6">
            <WelcomeOfferBanner
                v-if="offer?.has_banner"
                :offer-key="offer.key"
            />

            <div
                v-if="trial && trial.days > 0"
                class="flex flex-wrap items-center justify-center gap-2 rounded-xl border-2 border-brand-border bg-candy-butter px-4 py-2.5 text-center text-sm font-medium text-foreground shadow-xs"
                data-testid="welcome-plan-trial-banner"
            >
                <IconShieldCheck class="size-4 shrink-0 text-foreground" />
                <span>
                    {{
                        trial.requires_card
                            ? $t('billing.plans.trial.with_card', {
                                  days: String(trial.days),
                              })
                            : $t('billing.plans.trial.without_card', {
                                  days: String(trial.days),
                              })
                    }}
                </span>
            </div>

            <div
                v-if="yearlyAvailable"
                class="flex flex-col items-center gap-2.5 px-4 pt-4"
            >
                <div
                    class="inline-flex gap-1 rounded-xl border-2 border-brand-border bg-card p-1 shadow-xs"
                >
                    <button
                        v-for="option in ['monthly', 'yearly'] as const"
                        :key="option"
                        type="button"
                        :aria-pressed="interval === option"
                        :class="[
                            'relative flex min-h-11 cursor-pointer items-center gap-2 rounded-lg px-5 font-heading text-sm font-medium transition-control focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring',
                            interval === option
                                ? 'bg-primary-strong text-primary-strong-foreground'
                                : 'text-foreground hover:bg-accent',
                        ]"
                        :data-testid="`welcome-plan-interval-${option}`"
                        @click="interval = option"
                    >
                        <span>{{ $t(`billing.plans.${option}`) }}</span>
                        <span
                            v-if="option === 'yearly' && topMonthsFree > 0"
                            class="pointer-events-none absolute -top-3.5 -right-3 z-10 badge-wiggle rounded-full border-2 border-brand-border bg-candy-butter px-2 py-0.5 text-[0.7rem] leading-tight font-semibold whitespace-nowrap text-foreground shadow-2xs"
                            data-testid="welcome-plan-save"
                        >
                            {{
                                $tChoice(
                                    'billing.plans.months_free',
                                    topMonthsFree,
                                    { count: String(topMonthsFree) },
                                )
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <PlanTierCards
                :plans="plans"
                :interval="interval"
                selectable
                :selected-slug="selectedSlug"
                @select="selectedSlug = $event"
            >
                <template #footer="{ plan, selected }">
                    <Button
                        type="button"
                        :variant="
                            selected || plan.is_recommended
                                ? 'default'
                                : 'outline'
                        "
                        size="lg"
                        class="min-h-11 w-full whitespace-nowrap"
                        :disabled="form.processing"
                        :data-testid="`plan-card-cta-${plan.slug}`"
                        @click="submitForPlan(plan.slug)"
                    >
                        <span>
                            {{
                                offer?.has_checkout_copy
                                    ? $t(`offers.${offer.key}.checkout_button`)
                                    : $t('welcome.plan_subscribe_plan', {
                                          plan: plan.name,
                                      })
                            }}
                        </span>
                        <Spinner
                            v-if="
                                form.processing && submittingSlug === plan.slug
                            "
                        />
                        <IconArrowRight
                            v-else
                            class="size-4 rtl:rotate-180"
                            aria-hidden="true"
                        />
                    </Button>
                </template>
            </PlanTierCards>

            <PlanComparisonTable
                :plans="plans"
                :interval="interval"
                :selected-slug="selectedSlug"
            />

            <PlanFeatureList
                scope="all"
                :omit="['accounts_unlimited']"
                class="rounded-xl border-2 border-brand-border bg-card p-5 text-start shadow-sm"
            />

            <div
                class="grid gap-3 rounded-xl border-2 border-brand-border bg-card p-4 text-start text-sm text-muted-foreground shadow-xs sm:grid-cols-3"
                data-testid="welcome-plan-trust"
            >
                <div class="flex items-start gap-2.5">
                    <IconRefresh
                        class="mt-0.5 size-4 shrink-0 text-primary-text"
                    />
                    <span>{{ $t('billing.plans.trust.switch_anytime') }}</span>
                </div>
                <div class="flex items-start gap-2.5">
                    <IconShieldCheck
                        class="mt-0.5 size-4 shrink-0 text-success-text"
                    />
                    <span>{{ $t('billing.plans.trust.cancel_anytime') }}</span>
                </div>
                <div class="flex items-start gap-2.5">
                    <IconLock class="mt-0.5 size-4 shrink-0 text-foreground" />
                    <span>{{ $t('billing.plans.trust.stripe_secure') }}</span>
                </div>
            </div>
        </div>

        <template #actions>
            <WelcomeContinueButton
                :processing="form.processing"
                :disabled="form.processing || !selectedPlanOption"
                :label="
                    offer?.has_checkout_copy
                        ? $t(`offers.${offer.key}.checkout_button`)
                        : $t('welcome.plan_checkout_button')
                "
                testid="welcome-plan-continue"
                @continue="submit"
            />
            <p
                class="text-center text-sm text-muted-foreground"
                data-testid="welcome-plan-terms"
            >
                <template v-if="offer?.has_terms">
                    {{ $t(`offers.${offer.key}.terms`) }}
                </template>
                <template v-else-if="trial && !trial.requires_card">
                    {{ $t('billing.plans.trial.no_card_short') }}
                </template>
                <template v-else>
                    {{ $t('welcome.plan_cancel_anytime') }}
                </template>
            </p>
        </template>
    </WelcomeLayout>
</template>
