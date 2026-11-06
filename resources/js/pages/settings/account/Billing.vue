<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    IconCalendarClock,
    IconCheck,
    IconCreditCard,
    IconDownload,
    IconFileText,
    IconSparkles,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, nextTick, onMounted, ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import date from '@/date';
import AppLayout from '@/layouts/AppLayout.vue';

import { edit as accountEdit } from '@/routes/app/account';
import {
    index as billingIndex,
    cancelPlanChange,
    changePlan,
    portal,
} from '@/routes/app/billing';
import { index as usageIndex } from '@/routes/app/usage';
import { pricing } from '@/routes/marketing';

interface Plan {
    id?: string;
    slug: string;
    name: string;
    monthly_price_cents: number;
    annual_price_cents?: number | null;
    annual_available?: boolean;
    workspace_limit?: number;
    editor_limit?: number;
    monthly_content_limit?: number;
    monthly_credits_limit?: number;
    monthly_publication_credits_limit?: number;
    is_recommended?: boolean;
}

interface PendingPlanChange {
    plan: Plan;
    effectiveAt: string;
}

interface Subscription {
    stripe_status: string;
    ends_at: string | null;
}

interface PaymentMethod {
    brand: string;
    last4: string;
    exp_month: number;
    exp_year: number;
}

interface Invoice {
    id: string;
    date: string;
    total: string;
    status: string;
    invoice_pdf: string;
}

const props = defineProps<{
    hasSubscription: boolean;
    paymentRecoveryRequired: boolean;
    billingInterval: 'monthly' | 'yearly' | null;
    onGracePeriod: boolean;
    onTrial: boolean;
    trialEndsAt: string | null;
    subscription: Subscription | null;
    plan: Plan | null;
    plans: Plan[];
    pendingPlanChange: PendingPlanChange | null;
    workspaceCount: number;
    invoices: ScrollInvoices;
    defaultPaymentMethod: PaymentMethod | null;
    focusedPlanSlug: string | null;
    annualPayment?: {
        method: string;
        amount_cents: number;
        access_ends_at: string;
    } | null;
    lastAnnualPayment?: {
        method: string;
        status: 'paid' | 'refunded';
        amount_cents: number;
        access_ends_at: string;
    } | null;
}>();

const tabs = computed(() => [
    {
        name: 'account',
        label: trans('settings.account.tabs.account'),
        href: accountEdit().url,
    },
    {
        name: 'usage',
        label: trans('settings.account.tabs.usage'),
        href: usageIndex().url,
    },
    {
        name: 'billing',
        label: trans('settings.account.tabs.billing'),
        href: billingIndex().url,
    },
]);

const page = usePage();

const formatPrice = (cents: number): string =>
    new Intl.NumberFormat(page.props.locale as string, {
        style: 'currency',
        currency: 'BRL',
        maximumFractionDigits: 0,
    }).format(cents / 100);

const formatNumber = (value: number): string =>
    new Intl.NumberFormat(page.props.locale as string).format(value);

const annualHistory = computed(() =>
    !props.hasSubscription && !props.annualPayment
        ? props.lastAnnualPayment
        : null,
);

const isYearly = computed(() => props.billingInterval === 'yearly'););
const planPriceCents = computed(() => {
    if (!props.plan || !props.billingInterval) {
        return 0;
    }

    if (isYearly.value && props.plan.annual_price_cents != null) {
        return props.plan.annual_price_cents;
    }

    return props.plan.monthly_price_cents;
});

const planFeatures = (plan: Plan): string[] => [
    trans('billing.plan_change.features.workspaces', {
        count: formatNumber(plan.workspace_limit ?? 0),
    }),
    trans('billing.plan_change.features.editors', {
        count: formatNumber(plan.editor_limit ?? 0),
    }),
    trans('billing.plan_change.features.content', {
        count: formatNumber(plan.monthly_content_limit ?? 0),
    }),
    trans('billing.plan_change.features.credits', {
        count: formatNumber(plan.monthly_credits_limit ?? 0),
    }),
    trans('billing.plan_change.features.publication_credits', {
        count: formatNumber(plan.monthly_publication_credits_limit ?? 0),
    }),
    trans('billing.plan_change.features.viewers'),
];

const cardTone: Record<string, string> = {
    anjo: 'bg-[#f3e3a4]',
    querubim: 'bg-[#bfe3d0]',
    serafim: 'bg-[#c9bfe8]',
};

const changePlanForm = useForm({ plan_id: '', interval: 'monthly' as 'monthly' | 'yearly' });
const cancelPlanForm = useForm({});
const selectedPlan = ref<Plan | null>(null);

const isCurrentPlan = (candidate: Plan): boolean =>
    candidate.slug === props.plan?.slug;
const isPendingPlan = (candidate: Plan): boolean =>
    candidate.slug === props.pendingPlanChange?.plan.slug;
const isUpgrade = (candidate: Plan): boolean =>
    candidate.monthly_price_cents > (props.plan?.monthly_price_cents ?? 0);

const selectedPlanAction = computed(() =>
    selectedPlan.value && isUpgrade(selectedPlan.value)
        ? trans('billing.plan_change.upgrade')
        : trans('billing.plan_change.downgrade'),
);
const selectedPlanConfirmation = computed(() => {
    if (!selectedPlan.value) {
        return '';
    }

    const confirmationKey = isUpgrade(selectedPlan.value)
        ? 'billing.plan_change.confirm_upgrade'
        : 'billing.plan_change.confirm_downgrade';

    return trans(confirmationKey, { plan: selectedPlan.value.name });
});

const openPlanChangeDialog = (candidate: Plan): void => {
    selectedPlan.value = candidate;
};

const setPlanChangeDialogOpen = (open: boolean): void => {
    if (!open) {
        selectedPlan.value = null;
    }
};

const submitPlanChange = (): void => {
    if (!selectedPlan.value) {
        return;
    }

    changePlanForm.plan_id = selectedPlan.value.id ?? '';
    changePlanForm.interval =
        props.billingInterval === 'yearly' ? 'yearly' : 'monthly';
    changePlanForm.post(changePlan.url(), {
        preserveScroll: true,
        onFinish: () => changePlanForm.reset(),
    });
};

const cancelPendingPlanChange = (): void => {
    cancelPlanForm.delete(cancelPlanChange.url(), { preserveScroll: true });
};

onMounted(async () => {
    if (!props.focusedPlanSlug) {
        return;
    }

    await nextTick();
    document
        .getElementById(`plan-${props.focusedPlanSlug}`)
        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
</script>

<template>
    <Head :title="$t('billing.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="billing"
        >
            <section class="space-y-12">
                <div
                    v-if="
                        lastAnnualPayment && !annualPayment && !hasSubscription
                    "
                    class="rounded-xl border-2 border-foreground bg-card p-5 text-sm"
                    data-testid="billing-recovery"
                >
                    <p>
                        {{
                            lastAnnualPayment.status === 'refunded'
                                ? $t('billing.manual_annual.refunded')
                                : $t('billing.manual_annual.expired', {
                                      date: date.formatDate(
                                          lastAnnualPayment.access_ends_at,
                                      ),
                                  })
                        }}
                    </p>
                    <a
                        :href="pricing.url({ query: { interval: 'yearly' } })"
                        class="mt-2 inline-block font-semibold underline"
                        >{{ $t('billing.manual_annual.renew') }}</a
                    >
                </div>
                <div
                    v-else-if="
                        !hasSubscription &&
                        !annualPayment &&
                        subscription &&
                        !paymentRecoveryRequired
                    "
                    class="rounded-xl border-2 border-foreground bg-card p-5 text-sm"
                    data-testid="billing-recovery"
                >
                    <p>{{ $t('billing.recovery.subscription_ended') }}</p>
                    <a
                        :href="pricing.url()"
                        class="mt-2 inline-block font-semibold underline"
                    >
                        {{ $t('billing.recovery.choose_plan') }}
                    </a>
                </div>
                <div class="space-y-6">
                    <HeadingSmall
                        :title="$t('billing.plan.title')"
                        :description="$t('billing.plan.description')"
                    />

                    <div
                        class="rounded-2xl border-2 border-foreground bg-card p-6 shadow-2xs"
                    >
                        <div
                            class="flex items-start justify-between gap-4 sm:gap-6"
                        >
                            <div class="space-y-2">
                                <p
                                    class="text-[11px] font-black tracking-widest text-foreground/60 uppercase"
                                >
                                    {{ $t('billing.plan.label') }}
                                </p>
                                <div class="flex flex-wrap items-center gap-3">
                                    <h3
                                        class="text-3xl leading-tight font-semibold text-foreground"
                                        style="font-family: var(--font-display)"
                                    >
                                        {{ plan?.name ?? '—' }}
                                    </h3>
                                    <Badge
                                        v-if="onGracePeriod"
                                        variant="secondary"
                                        >{{
                                            $t('billing.plan.cancelling')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-else-if="annualPayment"
                                        variant="success"
                                        >{{
                                            $t('billing.manual_annual.badge')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-else-if="
                                            annualHistory?.status === 'refunded'
                                        "
                                        variant="destructive"
                                        >{{
                                            $t(
                                                'billing.manual_annual.refunded_badge',
                                            )
                                        }}</Badge
                                    >
                                    <Badge
                                        v-else-if="onTrial"
                                        variant="secondary"
                                        >{{ $t('billing.plan.trial') }}</Badge
                                    >
                                    <Badge
                                        v-else-if="
                                            subscription?.stripe_status ===
                                            'active'
                                        "
                                        variant="success"
                                        >{{ $t('billing.plan.active') }}</Badge
                                    >
                                    <Badge
                                        v-else-if="
                                            ['past_due', 'unpaid'].includes(
                                                subscription?.stripe_status ??
                                                    '',
                                            )
                                        "
                                        variant="destructive"
                                        >{{
                                            $t('billing.plan.past_due')
                                        }}</Badge
                                    >
                                </div>
                                <p
                                    v-if="annualPayment"
                                    class="text-sm font-semibold text-foreground/70"
                                >
                                    {{
                                        $t('billing.manual_annual.access', {
                                            method:
                                                annualPayment.method === 'pix'
                                                    ? 'Pix'
                                                    : 'boleto',
                                            date: date.formatDate(
                                                annualPayment.access_ends_at,
                                            ),
                                        })
                                    }}
                                </p>
                                <p
                                    v-if="annualHistory"
                                    class="text-base text-foreground/70"
                                >
                                    {{
                                        $t(
                                            'billing.manual_annual.last_payment',
                                            {
                                                method:
                                                    annualHistory.method ===
                                                    'pix'
                                                        ? 'Pix'
                                                        : 'boleto',
                                            },
                                        )
                                    }}
                                    <span
                                        class="font-bold text-foreground tabular-nums"
                                        >{{
                                            formatPrice(
                                                annualHistory.amount_cents,
                                            )
                                        }}</span
                                    >
                                </p>
                                <p
                                    v-else-if="annualPayment"
                                    class="text-base text-foreground/70"
                                >
                                    <span
                                        class="text-2xl font-bold text-foreground tabular-nums"
                                        >{{
                                            formatPrice(
                                                annualPayment.amount_cents,
                                            )
                                        }}</span
                                    >
                                    <span class="ml-1"
                                        >/ {{ $t('auth.register.year') }}</span
                                    >
                                </p>
                                <p
                                    v-else-if="
                                        plan &&
                                        hasSubscription &&
                                        billingInterval
                                    "
                                    class="text-base text-foreground/70"
                                >
                                    <span class="mr-2 text-xs font-medium"
                                        >{{
                                            $t('billing.plan.list_price')
                                        }}:</span
                                    >
                                    <span
                                        class="text-2xl font-bold text-foreground tabular-nums"
                                        >{{ formatPrice(planPriceCents) }}</span
                                    >
                                    <span class="ml-1"
                                        >/{{
                                            isYearly
                                                ? $t('auth.register.year')
                                                : $t('billing.plan.month')
                                        }}</span
                                    >
                                </p>
                                <p
                                    class="text-xs font-medium text-foreground/60"
                                >
                                    {{
                                        $t('billing.plan.workspace_usage', {
                                            count: workspaceCount.toString(),
                                        })
                                    }}
                                    ·
                                    {{
                                        $t(
                                            annualPayment
                                                ? 'billing.manual_annual.no_renewal'
                                                : !hasSubscription ||
                                                    !billingInterval
                                                  ? 'billing.manual_annual.no_active_billing'
                                                  : isYearly
                                                    ? 'billing.subscribe.billed_yearly'
                                                    : 'billing.subscribe.billed_monthly',
                                        )
                                    }}
                                </p>
                                <p
                                    v-if="
                                        onGracePeriod && subscription?.ends_at
                                    "
                                    class="text-sm font-semibold text-foreground/70"
                                >
                                    {{ $t('billing.plan.cancelling') }}:
                                    <span class="text-foreground">{{
                                        date.formatDate(subscription.ends_at)
                                    }}</span>
                                </p>
                                <p
                                    v-else-if="onTrial && trialEndsAt"
                                    class="text-sm font-semibold text-foreground/70"
                                >
                                    {{ $t('billing.plan.trial_ends') }}:
                                    <span class="text-foreground">{{
                                        date.formatDate(trialEndsAt)
                                    }}</span>
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-4">
                                <span
                                    class="inline-flex size-12 -rotate-3 items-center justify-center rounded-2xl border-2 border-foreground bg-amber-200 shadow-2xs sm:size-14"
                                >
                                    <IconSparkles
                                        class="size-6 text-foreground sm:size-7"
                                        stroke-width="2"
                                    />
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    v-if="annualUpsellSavings !== null"
                    class="flex flex-col gap-4 rounded-2xl border-2 border-foreground bg-[#bfe3d0] p-5 shadow-2xs sm:flex-row sm:items-center"
                    data-testid="annual-upsell"
                >
                    <span
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border-2 border-foreground bg-card shadow-2xs"
                    >
                        <IconRosetteDiscountCheck
                            class="size-5"
                            stroke-width="2"
                        />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-foreground">
                            {{ $t('billing.annual_banner.title') }}
                        </p>
                        <p
                            class="mt-1 text-sm font-semibold text-foreground"
                            data-testid="annual-upsell-saving"
                        >
                            {{
                                $t('billing.annual_banner.savings', {
                                    amount: formatPrice(annualUpsellSavings),
                                })
                            }}
                        </p>
                        <p
                            class="mt-1 text-sm leading-relaxed text-foreground/70"
                        >
                            {{ $t('billing.annual_banner.prorated') }}
                        </p>
                    </div>
                    <Button
                        class="w-full shrink-0 sm:w-auto"
                        data-testid="annual-upsell-cta"
                        :disabled="swapToYearlyForm.processing"
                        @click="openSwapToYearlyDialog"
                    >
                        {{ $t('billing.annual_banner.cta') }}
                    </Button>
                </div>

                <p
                    v-if="swapToYearlyForm.errors.plan"
                    role="alert"
                    class="rounded-xl border-2 border-destructive bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive"
                    data-testid="annual-upsell-error"
                >
                    {{ swapToYearlyForm.errors.plan }}
                </p>

                <div
                    v-if="pendingPlanChange"
                    class="flex flex-col gap-4 rounded-2xl border-2 border-foreground bg-[#bfe3d0] p-5 shadow-2xs sm:flex-row sm:items-center"
                    data-testid="pending-plan-change"
                >
                    <span
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border-2 border-foreground bg-card shadow-2xs"
                    >
                        <IconCalendarClock class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-foreground">
                            {{
                                $t('billing.plan_change.scheduled_title', {
                                    plan: pendingPlanChange.plan.name,
                                })
                            }}
                        </p>
                        <p
                            class="mt-1 text-sm leading-relaxed text-foreground/70"
                        >
                            {{
                                $t(
                                    'billing.plan_change.scheduled_description',
                                    {
                                        date: date.formatDate(
                                            pendingPlanChange.effectiveAt,
                                        ),
                                    },
                                )
                            }}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        class="w-full shrink-0 bg-card sm:w-auto"
                        :disabled="cancelPlanForm.processing"
                        @click="cancelPendingPlanChange"
                    >
                        {{ $t('billing.plan_change.cancel') }}
                    </Button>
                </div>

                <div
                    v-if="hasSubscription && !annualPayment && plans.length"
                    class="space-y-6"
                >
                    <HeadingSmall
                        :title="$t('billing.plan_change.title')"
                        :description="$t('billing.plan_change.description')"
                    />

                    <p
                        v-if="changePlanForm.errors.plan"
                        role="alert"
                        class="rounded-xl border-2 border-destructive bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive"
                    >
                        {{ changePlanForm.errors.plan }}
                    </p>

                    <div class="grid gap-5 lg:grid-cols-3">
                        <article
                            v-for="candidate in plans"
                            :key="candidate.slug"
                            :id="`plan-${candidate.slug}`"
                            :class="[
                                'flex min-w-0 flex-col rounded-2xl border-2 border-foreground p-5 shadow-[4px_4px_0_0_var(--foreground)]',
                                cardTone[candidate.slug] ?? 'bg-card',
                                focusedPlanSlug === candidate.slug
                                    ? 'ring-4 ring-primary ring-offset-4 ring-offset-background'
                                    : '',
                            ]"
                            :data-testid="`billing-plan-${candidate.slug}`"
                        >
                            <div
                                class="flex min-h-7 flex-wrap items-center gap-2"
                            >
                                <Badge
                                    v-if="isCurrentPlan(candidate)"
                                    variant="outline"
                                    class="bg-card"
                                >
                                    {{ $t('billing.plan_change.current') }}
                                </Badge>
                                <Badge
                                    v-else-if="isPendingPlan(candidate)"
                                    variant="outline"
                                    class="bg-card"
                                >
                                    {{ $t('billing.plan_change.pending') }}
                                </Badge>
                                <Badge
                                    v-if="candidate.is_recommended"
                                    class="bg-foreground text-background"
                                >
                                    {{ $t('billing.plan_change.recommended') }}
                                </Badge>
                            </div>

                            <h3
                                class="mt-4 font-display text-2xl font-semibold text-foreground"
                            >
                                {{ candidate.name }}
                            </h3>
                            <p
                                class="mt-1 text-2xl font-black text-foreground tabular-nums"
                            >
                                {{ formatPrice(candidate.monthly_price_cents) }}
                                <span
                                    class="text-sm font-medium text-foreground/65"
                                    >/{{ $t('billing.plan.month') }}</span
                                >
                            </p>

                            <ul
                                class="my-5 space-y-2 text-sm leading-snug text-foreground/75"
                            >
                                <li
                                    v-for="feature in planFeatures(candidate)"
                                    :key="feature"
                                    class="flex items-start gap-2"
                                >
                                    <IconCheck
                                        class="mt-0.5 size-4 shrink-0"
                                        stroke-width="2.5"
                                    />
                                    <span>{{ feature }}</span>
                                </li>
                            </ul>

                            <Button
                                class="mt-auto w-full"
                                :variant="
                                    isCurrentPlan(candidate) ||
                                    isPendingPlan(candidate)
                                        ? 'outline'
                                        : 'default'
                                "
                                :disabled="
                                    isCurrentPlan(candidate) ||
                                    isPendingPlan(candidate) ||
                                    changePlanForm.processing
                                "
                                @click="openPlanChangeDialog(candidate)"
                            >
                                <template v-if="isCurrentPlan(candidate)">{{
                                    $t('billing.plan_change.current')
                                }}</template>
                                <template
                                    v-else-if="isPendingPlan(candidate)"
                                    >{{
                                        $t('billing.plan_change.pending')
                                    }}</template
                                >
                                <template v-else-if="isUpgrade(candidate)">{{
                                    $t('billing.plan_change.upgrade')
                                }}</template>
                                <template v-else>{{
                                    $t('billing.plan_change.downgrade')
                                }}</template>
                            </Button>
                        </article>
                    </div>
                </div>

                <div
                    v-if="
                        (hasSubscription || paymentRecoveryRequired) &&
                        !annualPayment
                    "
                    class="space-y-6"
                >
                    <HeadingSmall
                        :title="$t('billing.subscription.title')"
                        :description="$t('billing.subscription.description')"
                    />

                    <div
                        class="flex flex-wrap items-center gap-4 rounded-2xl border-2 border-foreground bg-card p-4 shadow-2xs"
                    >
                        <span
                            class="inline-flex size-12 rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-200 shadow-2xs"
                        >
                            <IconCreditCard
                                class="size-6 text-foreground"
                                stroke-width="2"
                            />
                        </span>
                        <div v-if="defaultPaymentMethod" class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-black tracking-widest text-foreground/60 uppercase"
                            >
                                {{ $t('billing.subscription.payment_method') }}
                            </p>
                            <p
                                class="text-base font-bold text-foreground capitalize"
                            >
                                {{ defaultPaymentMethod.brand }} ••••
                                {{ defaultPaymentMethod.last4 }}
                            </p>
                            <p class="text-xs font-medium text-foreground/60">
                                {{
                                    $t('billing.subscription.expires_on', {
                                        month: defaultPaymentMethod.exp_month
                                            .toString()
                                            .padStart(2, '0'),
                                        year: defaultPaymentMethod.exp_year.toString(),
                                    })
                                }}
                            </p>
                        </div>
                        <div v-else class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-black tracking-widest text-foreground/60 uppercase"
                            >
                                {{ $t('billing.subscription.payment_method') }}
                            </p>
                            <p class="text-sm font-semibold text-foreground/70">
                                {{
                                    $t('billing.subscription.no_payment_method')
                                }}
                            </p>
                        </div>
                        <Button
                            as="a"
                            :href="portal.url()"
                            class="w-full shrink-0 sm:w-auto"
                        >
                            {{ $t('billing.subscription.manage_stripe') }}
                        </Button>
                    </div>
                </div>

                <div v-if="invoices.data.length > 0" class="space-y-6">
                    <HeadingSmall
                        :title="$t('billing.invoices.title')"
                        :description="$t('billing.invoices.description')"
                    />

                    <div class="space-y-3">
                        <div
                            v-for="invoice in invoices.data"
                            :key="invoice.id"
                            class="flex flex-wrap items-center gap-4 rounded-xl border-2 border-foreground bg-card p-4 shadow-2xs"
                        >
                            <span
                                class="inline-flex size-10 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-100 shadow-2xs"
                            >
                                <IconFileText
                                    class="size-5 text-foreground"
                                    stroke-width="2"
                                />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-foreground">
                                    {{ date.formatDate(invoice.date) }}
                                </p>
                                <p
                                    class="text-xs font-medium text-foreground/60 tabular-nums"
                                >
                                    {{ invoice.total }}
                                </p>
                            </div>
                            <Badge
                                :variant="
                                    invoice.status === 'paid'
                                        ? 'success'
                                        : 'outline'
                                "
                            >
                                {{
                                    invoice.status === 'paid'
                                        ? $t('billing.invoices.paid')
                                        : invoice.status
                                }}
                            </Badge>
                            <Button
                                variant="outline"
                                size="icon"
                                as="a"
                                :href="invoice.invoice_pdf"
                                target="_blank"
                            >
                                <IconDownload class="size-4" />
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            <AlertDialog
                :open="selectedPlan !== null"
                @update:open="setPlanChangeDialogOpen"
            >
                <AlertDialogContent class="sm:max-w-md">
                    <AlertDialogHeader class="items-start text-left">
                        <div class="flex items-start gap-3">
                            <div
                                class="inline-flex size-12 shrink-0 -rotate-3 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-200 shadow-2xs"
                            >
                                <IconCalendarClock
                                    class="size-6"
                                    stroke-width="2.25"
                                />
                            </div>
                            <div class="space-y-1">
                                <AlertDialogTitle>
                                    {{ selectedPlanAction }}
                                </AlertDialogTitle>
                                <AlertDialogDescription>
                                    {{ selectedPlanConfirmation }}
                                </AlertDialogDescription>
                            </div>
                        </div>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>
                            {{ $t('common.cancel') }}
                        </AlertDialogCancel>
                        <AlertDialogAction
                            data-testid="confirm-plan-change"
                            :disabled="changePlanForm.processing"
                            @click="submitPlanChange"
                        >
                            {{ selectedPlanAction }}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </SettingsPageShell>
    </AppLayout>
</template>
