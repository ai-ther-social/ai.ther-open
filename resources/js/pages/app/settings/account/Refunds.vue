<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    IconArrowLeft,
    IconCheck,
    IconInfoCircle,
    IconReceiptRefund,
} from '@tabler/icons-vue';
import { computed, watch } from 'vue';

import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { index as billingIndex } from '@/routes/app/billing';
import { store as storeRefundRequest } from '@/routes/app/settings/account/billing/refunds';

interface RefundableInvoiceItem {
    id: string;
    stripe_id: string;
    number: string | null;
    amount_paid: number;
    amount_refunded: number;
    remaining_refundable_cents: number;
    currency: string;
    payment_method: string;
    card_brand: string | null;
    paid_at: string | null;
    is_fully_refunded: boolean;
    existing_protocol: string | null;
    existing_status: string | null;
    can_request_refund: boolean;
}

interface RefundRequestItem {
    id: string;
    protocol: string;
    stripe_invoice_id: string | null;
    stripe_refund_id: string | null;
    amount_cents: number;
    currency: string;
    payment_method: string;
    status: string;
    status_label: string;
    reason: string;
    details: string | null;
    decision_notes: string | null;
    created_at: string | null;
    refunded_at: string | null;
}

const props = defineProps<{
    invoices: RefundableInvoiceItem[];
    refundRequests: RefundRequestItem[];
    reasons: string[];
    paymentMethods: string[];
    submittedProtocol: string | null;
    onTrial?: boolean;
    hasZeroAmountInvoice?: boolean;
}>();

const REASON_LABELS: Record<string, string> = {
    accidental_renewal: 'Accidental renewal',
    duplicate_charge: 'Duplicate charge',
    not_using_service: 'Not using the service',
    billing_error: 'Billing error',
    service_issue: 'Service or technical issue',
    withdrawal_7_days: '7-day withdrawal request',
    other: 'Other reason',
};

const PAYMENT_METHOD_LABELS: Record<string, string> = {
    card: 'Card',
    pix: 'Pix',
    unknown: 'Not sure',
};

const eligibleInvoices = computed(() =>
    props.invoices.filter((invoice) => invoice.can_request_refund),
);

const form = useForm({
    invoice_id: eligibleInvoices.value[0]?.id ?? '',
    reason: props.reasons[0] ?? 'accidental_renewal',
    payment_method: eligibleInvoices.value[0]?.payment_method ?? 'card',
    details: '',
});

watch(
    () => form.invoice_id,
    (invoiceId) => {
        const selected = props.invoices.find((inv) => inv.id === invoiceId);
        if (selected) {
            form.payment_method = selected.payment_method;
        }
    },
);

function submitRequest(): void {
    form.post(storeRefundRequest.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.details = '';
        },
    });
}

function formatMoney(cents: number, currency: string): string {
    const code = currency.toUpperCase() || 'BRL';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: code,
    }).format(cents / 100);
}

function formatDate(iso: string | null): string {
    if (!iso) {
        return 'N/A';
    }
    return new Date(iso).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

function statusBadgeClass(status: string): string {
    if (status === 'refunded' || status === 'approved') {
        return 'bg-success-subtle text-success-text';
    }
    if (status === 'denied') {
        return 'bg-critical-subtle text-destructive-text';
    }
    return 'bg-warning-subtle text-warning-text';
}
</script>

<template>
    <div>
        <Head title="Refund requests" />

        <SettingsLayout title="Refund requests">
            <div class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        :href="billingIndex.url()"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border-2 border-brand-border bg-card px-3.5 text-sm font-semibold text-foreground shadow-2xs hover:bg-accent"
                    >
                        <IconArrowLeft class="size-4" />
                        <span>Back to billing</span>
                    </Link>
                </div>

                <div
                    v-if="submittedProtocol"
                    role="status"
                    data-testid="refund-submitted-banner"
                    class="rounded-xl border-2 border-brand-border bg-success-subtle p-4 text-sm text-success-text shadow-2xs"
                >
                    <div class="flex items-center gap-2 font-semibold">
                        <IconCheck class="size-4 shrink-0" />
                        <span>
                            Refund request recorded. Protocol:
                            <code class="font-mono font-bold">{{ submittedProtocol }}</code>
                        </span>
                    </div>
                    <p class="mt-1 text-xs">
                        We emailed a confirmation with your protocol. Our billing team will review your request and notify you by email.
                    </p>
                </div>

                <section
                    class="rounded-xl border-2 border-brand-border bg-muted/40 p-4 text-sm text-foreground"
                    data-testid="refund-dispute-notice"
                >
                    <div class="flex items-start gap-3">
                        <IconInfoCircle class="mt-0.5 size-5 shrink-0 text-primary-text" />
                        <div class="space-y-1">
                            <p class="font-semibold">
                                Contact our support team directly before opening a bank dispute
                            </p>
                            <p class="text-xs leading-relaxed text-muted-foreground">
                                Submitting a direct refund request here is usually the fastest way to resolve a billing issue. Your rights with your card issuer or bank remain unaffected, and each request is reviewed against the charge details and billing policy. Refunding an invoice does not automatically cancel an active recurring subscription.
                            </p>
                        </div>
                    </div>
                </section>

                <section
                    class="rounded-xl border-2 border-brand-border bg-card p-5 shadow-xs"
                >
                    <div class="mb-4 flex items-center gap-2">
                        <IconReceiptRefund class="size-5 text-primary-text" />
                        <h2 class="font-heading text-lg font-bold text-foreground">
                            Submit a refund request
                        </h2>
                    </div>

                    <div
                        v-if="eligibleInvoices.length === 0"
                        class="rounded-lg border border-border bg-muted/30 p-4 text-sm text-muted-foreground"
                        data-testid="refund-no-eligible-invoices"
                    >
                        <template v-if="onTrial">
                            {{ $t('billing.refunds.no_eligible_trial') }}
                        </template>
                        <template v-else-if="hasZeroAmountInvoice">
                            {{ $t('billing.refunds.no_eligible_zero_invoice') }}
                        </template>
                        <template v-else>
                            {{ $t('billing.refunds.no_eligible_default') }}
                        </template>
                    </div>

                    <form
                        v-else
                        class="space-y-4"
                        data-testid="refund-request-form"
                        @submit.prevent="submitRequest"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label
                                    for="refund-invoice"
                                    class="mb-1 block text-xs font-semibold text-foreground"
                                >
                                    Select paid charge
                                </label>
                                <select
                                    id="refund-invoice"
                                    v-model="form.invoice_id"
                                    required
                                    class="min-h-11 w-full rounded-xl border-2 border-brand-border bg-background px-3.5 text-sm text-foreground"
                                >
                                    <option
                                        v-for="invoice in eligibleInvoices"
                                        :key="invoice.id"
                                        :value="invoice.id"
                                    >
                                        {{ formatDate(invoice.paid_at) }} |
                                        {{ formatMoney(invoice.remaining_refundable_cents, invoice.currency) }}
                                        ({{ invoice.number ?? invoice.stripe_id }})
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.invoice_id"
                                    class="mt-1 text-xs font-semibold text-destructive-text"
                                >
                                    {{ form.errors.invoice_id }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="refund-reason"
                                    class="mb-1 block text-xs font-semibold text-foreground"
                                >
                                    Reason
                                </label>
                                <select
                                    id="refund-reason"
                                    v-model="form.reason"
                                    required
                                    class="min-h-11 w-full rounded-xl border-2 border-brand-border bg-background px-3.5 text-sm text-foreground"
                                >
                                    <option
                                        v-for="reason in reasons"
                                        :key="reason"
                                        :value="reason"
                                    >
                                        {{ REASON_LABELS[reason] ?? reason }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.reason"
                                    class="mt-1 text-xs font-semibold text-destructive-text"
                                >
                                    {{ form.errors.reason }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="refund-payment-method"
                                    class="mb-1 block text-xs font-semibold text-foreground"
                                >
                                    Payment method
                                </label>
                                <select
                                    id="refund-payment-method"
                                    v-model="form.payment_method"
                                    class="min-h-11 w-full rounded-xl border-2 border-brand-border bg-background px-3.5 text-sm text-foreground"
                                >
                                    <option
                                        v-for="method in paymentMethods"
                                        :key="method"
                                        :value="method"
                                    >
                                        {{ PAYMENT_METHOD_LABELS[method] ?? method }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.payment_method"
                                    class="mt-1 text-xs font-semibold text-destructive-text"
                                >
                                    {{ form.errors.payment_method }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label
                                for="refund-details"
                                class="mb-1 block text-xs font-semibold text-foreground"
                            >
                                Additional details (optional)
                            </label>
                            <textarea
                                id="refund-details"
                                v-model="form.details"
                                rows="3"
                                maxlength="2000"
                                placeholder="Share any helpful context about this charge. Do not include full card numbers or passwords."
                                class="w-full rounded-xl border-2 border-brand-border bg-background px-3.5 py-2.5 text-sm text-foreground"
                            />
                            <p
                                v-if="form.errors.details"
                                class="mt-1 text-xs font-semibold text-destructive-text"
                            >
                                {{ form.errors.details }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            data-testid="refund-submit-button"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border-2 border-brand-border bg-primary-strong px-5 text-sm font-semibold text-primary-strong-foreground shadow-xs hover:bg-primary-text-hover disabled:opacity-60"
                        >
                            {{
                                form.processing
                                    ? 'Submitting...'
                                    : 'Submit refund request'
                            }}
                        </button>
                    </form>
                </section>

                <section
                    class="overflow-hidden rounded-xl border-2 border-brand-border bg-card shadow-xs"
                >
                    <div class="border-b-2 border-brand-border/15 px-5 py-4">
                        <h2 class="font-heading text-lg font-bold text-foreground">
                            Your paid charges ({{ invoices.length }})
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b-2 border-brand-border bg-muted/60 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-3">Date</th>
                                    <th class="px-4 py-3">Invoice</th>
                                    <th class="px-4 py-3">Amount</th>
                                    <th class="px-4 py-3">Method</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-brand-border/15">
                                <tr v-if="invoices.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-6 text-center text-xs text-muted-foreground"
                                    >
                                        No paid invoices recorded yet.
                                    </td>
                                </tr>
                                <tr
                                    v-for="invoice in invoices"
                                    :key="invoice.id"
                                >
                                    <td class="px-4 py-3 text-xs text-muted-foreground">
                                        {{ formatDate(invoice.paid_at) }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-foreground">
                                        {{ invoice.number ?? invoice.stripe_id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold tabular-nums text-foreground">
                                        {{ formatMoney(invoice.amount_paid, invoice.currency) }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted-foreground">
                                        {{
                                            PAYMENT_METHOD_LABELS[invoice.payment_method] ??
                                            invoice.payment_method
                                        }}
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <span
                                            v-if="invoice.is_fully_refunded"
                                            class="rounded-md border border-brand-border/30 bg-success-subtle px-2 py-0.5 font-semibold text-success-text"
                                        >
                                            Refunded
                                        </span>
                                        <span
                                            v-else-if="invoice.existing_protocol"
                                            class="rounded-md border border-brand-border/30 bg-warning-subtle px-2 py-0.5 font-mono font-semibold text-warning-text"
                                        >
                                            {{ invoice.existing_protocol }}
                                        </span>
                                        <span
                                            v-else
                                            class="rounded-md border border-brand-border/30 bg-muted px-2 py-0.5 font-semibold text-foreground"
                                        >
                                            Paid
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section
                    class="overflow-hidden rounded-xl border-2 border-brand-border bg-card shadow-xs"
                >
                    <div class="border-b-2 border-brand-border/15 px-5 py-4">
                        <h2 class="font-heading text-lg font-bold text-foreground">
                            Submitted refund requests ({{ refundRequests.length }})
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b-2 border-brand-border bg-muted/60 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-3">Protocol</th>
                                    <th class="px-4 py-3">Submitted</th>
                                    <th class="px-4 py-3">Amount</th>
                                    <th class="px-4 py-3">Reason</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-brand-border/15">
                                <tr v-if="refundRequests.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-6 text-center text-xs text-muted-foreground"
                                    >
                                        No refund requests submitted yet.
                                    </td>
                                </tr>
                                <tr
                                    v-for="req in refundRequests"
                                    :key="req.id"
                                    :data-testid="`refund-request-row-${req.protocol}`"
                                >
                                    <td class="px-4 py-3 font-mono text-xs font-bold text-foreground">
                                        {{ req.protocol }}
                                        <div
                                            v-if="req.stripe_refund_id"
                                            class="mt-0.5 font-normal text-muted-foreground"
                                        >
                                            {{ req.stripe_refund_id }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted-foreground">
                                        {{ formatDate(req.created_at) }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold tabular-nums text-foreground">
                                        {{ formatMoney(req.amount_cents, req.currency) }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-foreground">
                                        {{ REASON_LABELS[req.reason] ?? req.reason }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            :class="[
                                                'rounded-md border border-brand-border/30 px-2 py-0.5 text-xs font-semibold',
                                                statusBadgeClass(req.status),
                                            ]"
                                        >
                                            {{ req.status_label }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </SettingsLayout>
    </div>
</template>
