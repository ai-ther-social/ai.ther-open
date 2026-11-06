<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import { IconLoader2, IconSparkles } from '@tabler/icons-vue';
import { onMounted, ref, watch } from 'vue';

import { pricing } from '@/routes/marketing';

const props = defineProps<{
    subscriptionActive: boolean;
    /** Billing for a checkout opened there, else Welcome, onboarding or the calendar. */
    nextUrl: string;
    annualPaymentStatus?: string | null;
    annualAccessEndsAt?: string | null;
}>();

// Polls `auth` alongside so `auth.plan.interval` is fresh once the Stripe
// webhook creates the local Subscription row — at /billing/processing's
// initial render that row doesn't exist yet, so the interval would default
// to 'monthly' even for a yearly purchase.
const { stop } = usePoll(5000, {
    only: [
        'subscriptionActive',
        'nextUrl',
        'auth',
        'annualPaymentStatus',
        'annualAccessEndsAt',
    ],
});

const finishing = ref(false);

const goNext = (): void => {
    router.visit(props.nextUrl);
};

// A trial-with-card subscription is already `subscribed()` (status
// `trialing`) by the time the webhook lands, so the user frequently reaches
// this page already active — the false → true poll transition never
// happens. `checkout.completed` fires from the Stripe webhook server-side,
// independent of this page, so there's nothing to wait for once active.
const completePurchase = (): void => {
    if (finishing.value) {
        return;
    }
    finishing.value = true;
    stop();
    goNext();
};

watch(
    () => props.subscriptionActive,
    (active) => {
        if (active) {
            completePurchase();
        }
    },
);

onMounted(() => {
    if (props.subscriptionActive) {
        completePurchase();
    }
});
</script>

<template>
    <Head :title="$t('billing.processing.page_title')" />

    <section
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-background p-4 sm:p-6"
        data-testid="billing-processing-page"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-16 -left-14 size-40 rounded-full border-2 border-foreground bg-candy-sky shadow-2xs sm:size-56"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-8 right-8 h-32 w-24 rotate-6 border-2 border-foreground bg-candy-blush shadow-2xs sm:right-[12%] sm:h-44 sm:w-32"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -bottom-12 left-[12%] h-28 w-52 -rotate-3 rounded-t-full border-2 border-foreground bg-candy-butter shadow-2xs sm:h-36 sm:w-72"
        />

        <!-- Mockup window -->
        <div
            class="relative w-full max-w-md overflow-hidden rounded-xl border-2 border-foreground bg-card shadow-md sm:-rotate-1"
            data-testid="billing-processing-card"
        >
            <!-- Title bar -->
            <div
                class="flex items-center gap-3 border-b-2 border-foreground bg-muted px-4 py-2.5"
            >
                <div class="flex gap-1.5">
                    <span
                        class="size-3 rounded-full border border-foreground bg-rose-300"
                    />
                    <span
                        class="size-3 rounded-full border border-foreground bg-amber-300"
                    />
                    <span
                        class="size-3 rounded-full border border-foreground bg-emerald-300"
                    />
                </div>
                <div
                    class="ml-2 min-w-0 truncate text-[10px] font-bold tracking-widest text-muted-foreground uppercase"
                >
                    ai.ther.social · checkout
                </div>
                <span
                    aria-hidden="true"
                    class="ml-auto inline-flex items-center gap-1.5 rounded-md border-2 border-foreground bg-candy-mint px-2 py-0.5 text-foreground shadow-2xs"
                >
                    <span class="relative flex size-1.5">
                        <span
                            class="absolute inline-flex h-full w-full rounded-full bg-emerald-500/70 motion-safe:animate-ping"
                        />
                        <span
                            class="relative inline-flex size-1.5 rounded-full bg-emerald-600"
                        />
                    </span>
                    <IconSparkles class="size-3" stroke-width="2.5" />
                </span>
            </div>

            <!-- Body -->
            <div
                class="flex flex-col items-center gap-5 px-8 py-12 text-center"
            >
                <div
                    class="flex size-16 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-candy-lavender shadow-sm"
                >
                    <IconLoader2
                        class="size-8 text-foreground motion-safe:animate-spin"
                    />
                </div>
                <div>
                    <h2
                        class="font-display text-2xl font-medium tracking-tight text-foreground"
                    >
                        {{ $t('billing.processing.title') }}
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-foreground/70">
                        {{
                            annualPaymentStatus === 'pending'
                                ? $t('billing.manual_annual.pending')
                                : annualPaymentStatus === 'failed' ||
                                    annualPaymentStatus === 'expired'
                                  ? $t('billing.manual_annual.failed')
                                  : $t('billing.processing.description')
                        }}
                    </p>
                    <a
                        v-if="
                            annualPaymentStatus === 'failed' ||
                            annualPaymentStatus === 'expired'
                        "
                        :href="pricing.url({ query: { interval: 'yearly' } })"
                        class="mt-4 inline-block text-sm font-semibold underline"
                        >{{ $t('billing.manual_annual.back') }}</a
                    >
                </div>
            </div>
        </div>
    </section>
</template>
