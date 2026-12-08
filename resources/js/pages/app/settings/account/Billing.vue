<script setup lang="ts">
import { Head, InfiniteScroll, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    IconBuilding,
    IconClockHour4,
    IconCreditCard,
    IconDiscount,
    IconDownload,
    IconFileText,
    IconReceiptRefund,
} from '@tabler/icons-vue';
import { computed, onMounted, ref } from 'vue';

import { formatBrlFromCents } from '@/components/app/billing/planFormatting';
import PlanPicker from '@/components/app/billing/PlanPicker.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageTabs from '@/components/PageTabs.vue';
import SettingsSection from '@/components/settings/SettingsSection.vue';
import { Badge, type BadgeVariants } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableLoadMore,
    TableRow,
} from '@/components/ui/table';
import { TabsContent } from '@/components/ui/tabs';
import date from '@/date';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { cardBrand } from '@/lib/cardBrands';
import {
    changePlan as changePlanRoute,
    checkout as checkoutRoute,
    portal,
} from '@/routes/app/billing';
import { index as refundsIndex } from '@/routes/app/settings/account/billing/refunds';
import type { AuthPlan, SharedData } from '@/types';
import {
    deniedPlanIdsFor,
    isPricedPlanSlug,
    type PlanOption,
} from '@/types/app/plan';
import { DEFAULT_BILLING_INTERVAL, type BillingInterval } from '@/types/billing';
import type {
    Invoice,
    PaymentMethod,
    Subscription,
    SubscriptionDiscount,
} from '@/types/billing';

interface ScrollInvoices {
    data: Invoice[];
}

type BillingTab = 'plan' | 'invoices';

const BILLING_TABS: BillingTab[] = ['plan', 'invoices'];

type SubscriptionStatus = 'trial' | 'past_due' | 'cancelling' | 'active';

const STATUS_BADGES: Record<SubscriptionStatus, BadgeVariants['variant']> = {
    active: 'success',
    trial: 'info',
    cancelling: 'warning',
    past_due: 'destructive-subtle',
};

const props = defineProps<{
    hasSubscription: boolean;
    onTrial: boolean;
    trialEndsAt: string | null;
    subscription: Subscription | null;
    plan: PlanOption | null;
    workspaceCount: number;
    invoices: ScrollInvoices;
    paymentMethods: PaymentMethod[];
    discount: SubscriptionDiscount | null;
    tab: string;
}>();

const discountKey = computed((): string => {
    if (props.discount?.duration === 'once') {
        return 'billing.current_plan.discount_once';
    }

    return props.discount?.ends_at
        ? 'billing.current_plan.discount_until'
        : 'billing.current_plan.discount_forever';
});

const page = usePage<SharedData>();
const plans = computed((): PlanOption[] => page.props.plans ?? []);
const authPlan = computed((): AuthPlan | null => page.props.auth.plan);
const currentInterval = computed(
    (): BillingInterval => authPlan.value?.interval ?? DEFAULT_BILLING_INTERVAL,
);

const subscriptionStatus = computed((): SubscriptionStatus | null => {
    if (props.subscription?.stripe_status === 'past_due') {
        return 'past_due';
    }

    if (props.subscription?.ends_at) {
        return 'cancelling';
    }

    if (props.onTrial) {
        return 'trial';
    }

    if (props.subscription?.stripe_status === 'active') {
        return 'active';
    }

    return null;
});

const deniedPlanIds = computed((): string[] =>
    deniedPlanIdsFor(plans.value, props.workspaceCount),
);

const selectedInterval = ref<BillingInterval>(currentInterval.value);
const isPlanDialogOpen = ref(false);

const dynamicPlanPrice = computed((): string | null => {
    if (!props.plan || props.plan.monthly_price_cents <= 0) {
        return null;
    }

    const cents =
        currentInterval.value === 'yearly' &&
        props.plan.annual_price_cents !== null
            ? props.plan.annual_price_cents
            : props.plan.monthly_price_cents;

    return formatBrlFromCents(cents);
});

const priceKey = computed((): string | null => {
    if (
        dynamicPlanPrice.value !== null ||
        !props.plan ||
        !isPricedPlanSlug(props.plan.slug)
    ) {
        return null;
    }

    return `billing.subscribe.prices.${props.plan.slug}.${currentInterval.value === 'yearly' ? 'yearly' : 'monthly'}`;
});

const priceSuffixKey = computed((): string =>
    currentInterval.value === 'yearly'
        ? 'billing.plans.per_year'
        : 'billing.plans.per_month',
);


const planForm = useForm<{
    plan_id: string | null;
    interval: BillingInterval;
}>({
    plan_id: null,
    interval: DEFAULT_BILLING_INTERVAL,
});

const openPlanDialog = (): void => {
    selectedInterval.value = currentInterval.value;
    isPlanDialogOpen.value = true;
};

const closePlanDialog = (): void => {
    isPlanDialogOpen.value = false;
};

onMounted(() => {
    if (typeof window === 'undefined') {
        return;
    }

    const params = new URLSearchParams(window.location.search);
    const shouldOpenPlans =
        params.get('upgrade') === '1' || params.get('plans') === '1';

    if (!shouldOpenPlans) {
        return;
    }

    if (props.hasSubscription) {
        openPlanDialog();
    }

    params.delete('upgrade');
    params.delete('plans');
    const nextSearch = params.toString();
    const nextUrl = `${window.location.pathname}${nextSearch ? `?${nextSearch}` : ''}${window.location.hash}`;
    window.history.replaceState(window.history.state, '', nextUrl);
});

const checkoutForm = useForm({});

const subscribe = (): void => {
    checkoutForm.post(checkoutRoute.url());
};

const selectPlan = (planId: string): void => {
    if (planForm.processing) {
        return;
    }

    planForm.plan_id = planId;
    planForm.interval = selectedInterval.value;
    planForm.post(changePlanRoute.url(), {
        preserveScroll: true,
        onSuccess: closePlanDialog,
    });
};
</script>

<template>
    <Head :title="$t('billing.title')" />

    <SettingsLayout :title="$t('billing.title')">
        <PageTabs
            :model-value="tab"
            :tabs="BILLING_TABS"
            test-id-prefix="billing-tab"
            class="flex flex-col gap-8"
            keeps-tab-in-url
        >
            <template #label="{ tab }">{{ $t(`billing.tabs.${tab}`) }}</template>

            <TabsContent value="plan" class="flex flex-col gap-10">
                <SettingsSection
                    v-if="hasSubscription || onTrial"
                    :title="$t('billing.plans.current')"
                >
                    <div
                        class="overflow-hidden rounded-xl border-2 border-brand-border bg-card shadow-sm"
                        data-testid="billing-current-plan"
                    >
                        <div class="flex flex-col gap-5 p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex min-w-0 flex-col gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p
                                            class="font-heading text-xl leading-tight font-semibold text-foreground"
                                            data-testid="billing-current-plan-name"
                                        >
                                            {{ plan?.name }}
                                        </p>
                                        <Badge
                                            v-if="subscriptionStatus"
                                            :variant="STATUS_BADGES[subscriptionStatus]"
                                            data-testid="billing-current-plan-badge"
                                        >
                                            {{
                                                $t(
                                                    `billing.current_plan.statuses.${subscriptionStatus}`,
                                                )
                                            }}
                                        </Badge>
                                    </div>
                                    <p
                                        v-if="dynamicPlanPrice || priceKey"
                                        class="flex items-baseline gap-1 tabular-nums"
                                        data-testid="billing-current-plan-price"
                                    >
                                        <span
                                            class="font-heading text-3xl leading-none font-semibold tracking-tight text-foreground [word-spacing:-0.15em]"
                                        >
                                            {{
                                                dynamicPlanPrice ??
                                                $t(priceKey!)
                                            }}
                                        </span>
                                        <span class="text-sm text-muted-foreground">
                                            {{ $t(priceSuffixKey) }}
                                        </span>
                                    </p>
                                    <p
                                        v-if="plan"
                                        class="flex items-center gap-1.5 text-sm text-muted-foreground tabular-nums"
                                        data-testid="billing-current-plan-workspaces"
                                    >
                                        <IconBuilding
                                            class="size-4 shrink-0 text-primary-text"
                                        />
                                        <template
                                            v-if="plan.workspace_limit === null"
                                        >
                                            {{
                                                $t(
                                                    'billing.plans.workspaces_unlimited',
                                                )
                                            }}
                                        </template>
                                        <template v-else>
                                            {{
                                                $t(
                                                    'billing.current_plan.workspaces_of',
                                                    {
                                                        used: String(
                                                            workspaceCount,
                                                        ),
                                                        limit: String(
                                                            plan.workspace_limit,
                                                        ),
                                                    },
                                                )
                                            }}
                                        </template>
                                    </p>
                                    <p
                                        v-if="discount"
                                        class="flex items-center gap-1.5 text-sm text-muted-foreground"
                                        data-testid="billing-current-plan-discount"
                                    >
                                        <IconDiscount
                                            class="size-4 shrink-0 text-success-text"
                                        />
                                        {{
                                            $t(discountKey, {
                                                discount: discount.value,
                                                date: date.formatDate(discount.ends_at),
                                            })
                                        }}
                                    </p>
                                </div>
                                <Button
                                    v-if="hasSubscription"
                                    variant="outline"
                                    class="shrink-0"
                                    data-testid="billing-change-plan"
                                    @click="openPlanDialog"
                                >
                                    {{ $t('billing.current_plan.change') }}
                                </Button>
                                <Button
                                    v-else
                                    class="shrink-0"
                                    :loading="checkoutForm.processing"
                                    data-testid="billing-subscribe"
                                    @click="subscribe"
                                >
                                    {{ $t('billing.current_plan.subscribe') }}
                                </Button>
                            </div>
                        </div>
                        <p
                            v-if="subscriptionStatus === 'trial' && trialEndsAt"
                            class="flex items-center gap-1.5 border-t-2 border-brand-border bg-muted px-5 py-3 text-sm text-muted-foreground sm:px-6"
                            data-testid="billing-current-plan-status"
                        >
                            <IconClockHour4
                                class="size-4 shrink-0 text-primary-text"
                                data-testid="billing-current-plan-trial-icon"
                            />
                            {{
                                $t('billing.current_plan.trial_until', {
                                    date: date.formatDateTime(trialEndsAt),
                                })
                            }}
                        </p>
                        <p
                            v-else-if="
                                subscriptionStatus === 'cancelling' &&
                                subscription?.ends_at
                            "
                            class="border-t-2 border-brand-border bg-muted px-5 py-3 text-sm text-muted-foreground sm:px-6"
                            data-testid="billing-current-plan-status"
                        >
                            {{
                                $t('billing.current_plan.cancelled', {
                                    date: date.formatDate(subscription.ends_at),
                                })
                            }}
                        </p>
                        <p
                            v-else-if="subscriptionStatus === 'past_due'"
                            class="border-t-2 border-brand-border bg-muted px-5 py-3 text-sm text-muted-foreground sm:px-6"
                            data-testid="billing-current-plan-status"
                        >
                            {{ $t('billing.past_due_notice.description') }}
                        </p>
                    </div>

                    <Dialog v-model:open="isPlanDialogOpen">
                        <DialogContent
                            class="sm:max-w-5xl"
                            data-testid="billing-plan-dialog"
                        >
                            <DialogHeader>
                                <DialogTitle>
                                    {{ $t('billing.current_plan.change') }}
                                </DialogTitle>
                                <DialogDescription>
                                    {{ $t('billing.plans.description') }}
                                </DialogDescription>
                            </DialogHeader>
                            <PlanPicker
                                :plans="plans"
                                v-model:interval="selectedInterval"
                                :current-plan-id="plan?.id ?? null"
                                :current-interval="currentInterval"
                                :disabled-plan-ids="deniedPlanIds"
                                :processing="planForm.processing"
                                @select="selectPlan"
                            />
                        </DialogContent>
                    </Dialog>
                </SettingsSection>

                <SettingsSection
                    v-if="hasSubscription"
                    :title="$t('billing.subscription.title')"
                    :description="$t('billing.subscription.description')"
                >
                    <template #actions>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                as-child
                                variant="outline"
                                data-testid="billing-request-refund-link"
                            >
                                <Link :href="refundsIndex.url()">
                                    <IconReceiptRefund class="size-4" />
                                    <span>{{ $t('billing.refunds.request_cta') }}</span>
                                </Link>
                            </Button>
                            <Button
                                as="a"
                                variant="outline"
                                :href="portal.url()"
                                data-testid="billing-manage-stripe"
                            >
                                {{ $t('billing.subscription.manage_stripe') }}
                            </Button>
                        </div>
                    </template>

                    <ul
                        v-if="paymentMethods.length > 0"
                        class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card"
                        data-testid="billing-payment-methods"
                    >
                        <li
                            v-for="paymentMethod in paymentMethods"
                            :key="paymentMethod.id"
                            class="flex items-center gap-3 px-4 py-3"
                            :data-testid="`billing-card-${paymentMethod.id}`"
                        >
                            <img
                                :src="cardBrand(paymentMethod.brand).logo"
                                alt=""
                                class="h-7 w-auto shrink-0 rounded-[5px] shadow-xs"
                                :data-testid="`billing-card-logo-${paymentMethod.id}`"
                            />
                            <div class="flex min-w-0 flex-1 flex-col">
                                <p
                                    class="flex flex-wrap items-center gap-1.5 text-[13px] leading-5 font-emphasis text-foreground"
                                    data-testid="billing-card-label"
                                >
                                    {{ cardBrand(paymentMethod.brand).name }}
                                    <span class="tabular-nums">•••• {{ paymentMethod.last4 }}</span>
                                    <Badge
                                        v-if="paymentMethod.is_default"
                                        variant="secondary"
                                        data-testid="billing-card-default"
                                    >
                                        {{ $t('billing.subscription.default') }}
                                    </Badge>
                                </p>
                                <p class="text-xs leading-4 text-muted-foreground tabular-nums">
                                    {{
                                        $t('billing.subscription.expires_on', {
                                            date: date.formatCardExpiry(
                                                paymentMethod.exp_month,
                                                paymentMethod.exp_year,
                                            ),
                                        })
                                    }}
                                </p>
                            </div>
                        </li>
                    </ul>
                    <div
                        v-else
                        class="flex items-center gap-3 rounded-xl border border-border bg-card px-4 py-3"
                    >
                        <span
                            class="inline-flex h-7 w-11 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground"
                        >
                            <IconCreditCard class="size-5" />
                        </span>
                        <p class="text-sm text-muted-foreground">
                            {{ $t('billing.subscription.no_payment_method') }}
                        </p>
                    </div>
                </SettingsSection>
            </TabsContent>

            <TabsContent value="invoices" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Button
                        as-child
                        variant="outline"
                        class="min-h-11"
                        data-testid="billing-invoices-request-refund"
                    >
                        <Link :href="refundsIndex.url()">
                            <IconReceiptRefund class="size-4" />
                            <span>{{ $t('billing.refunds.request_cta') }}</span>
                        </Link>
                    </Button>
                </div>
                <div
                    v-if="invoices.data.length === 0"
                    class="rounded-xl border border-border bg-card"
                >
                    <EmptyState
                        :icon="IconFileText"
                        :title="$t('billing.invoices.empty_title')"
                        :description="$t('billing.invoices.empty_description')"
                        data-testid="billing-invoices-empty"
                    />
                </div>

                <div
                    v-else
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <InfiniteScroll
                        data="invoices"
                        items-element="#billing-invoices-body"
                        preserve-url
                    >
                        <div class="overflow-x-auto">
                            <Table data-testid="billing-invoices">
                                <TableHeader>
                                    <TableRow class="hover:bg-transparent">
                                        <TableHead class="border-r-0 h-11 px-4 sm:px-5">
                                            {{ $t('billing.invoices.columns.date') }}
                                        </TableHead>
                                        <TableHead class="border-r-0 h-11 px-4">
                                            {{ $t('billing.invoices.columns.amount') }}
                                        </TableHead>
                                        <TableHead class="border-r-0 h-11 px-4">
                                            {{ $t('billing.invoices.columns.status') }}
                                        </TableHead>
                                        <TableHead class="border-r-0 h-11 w-14 px-4">
                                            <span class="sr-only">
                                                {{ $t('billing.invoices.download') }}
                                            </span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody id="billing-invoices-body">
                                    <TableRow
                                        v-for="invoice in invoices.data"
                                        :key="invoice.id"
                                        class="last:border-b-0"
                                        :data-testid="`billing-invoice-${invoice.id}`"
                                    >
                                        <TableCell
                                            class="border-r-0 px-4 py-3 font-emphasis text-foreground sm:px-5"
                                        >
                                            {{ date.formatDate(invoice.date) }}
                                        </TableCell>
                                        <TableCell class="border-r-0 px-4 py-3 tabular-nums">
                                            {{ invoice.total }}
                                        </TableCell>
                                        <TableCell class="border-r-0 px-4 py-3">
                                            <Badge variant="success">
                                                {{ $t('billing.invoices.paid') }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell class="border-r-0 px-2 py-2 text-right">
                                            <Button
                                                v-if="invoice.invoice_pdf"
                                                variant="ghost"
                                                size="icon"
                                                as="a"
                                                :href="invoice.invoice_pdf"
                                                target="_blank"
                                                rel="noopener"
                                                class="text-muted-foreground"
                                                :aria-label="$t('billing.invoices.download')"
                                                :data-testid="`billing-invoice-download-${invoice.id}`"
                                            >
                                                <IconDownload class="size-4" />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>

                        <template #next="{ loading }">
                            <TableLoadMore v-if="loading" />
                        </template>
                    </InfiniteScroll>
                </div>
            </TabsContent>
        </PageTabs>
    </SettingsLayout>
</template>
