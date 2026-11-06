<script setup lang="ts">
import '@/echo';

import { useHttp, usePage } from '@inertiajs/vue3';
import { IconAlertTriangle } from '@tabler/icons-vue';
import { useMediaQuery } from '@vueuse/core';
import { computed, onBeforeUnmount, onMounted } from 'vue';

import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import ChangelogDialog from '@/components/changelog/ChangelogDialog.vue';
import ConnectChannelDialog from '@/components/channels/ConnectChannelDialog.vue';
import CommandPalette from '@/components/command-palette/CommandPalette.vue';
import McpPromptCard from '@/components/mcp/McpPromptCard.vue';
import GlobalPostComposer from '@/components/posts/composer/GlobalPostComposer.vue';
import ReferralSourceSurvey from '@/components/ReferralSourceSurvey.vue';
import { Button } from '@/components/ui/button';
import {
    SidebarInset,
    SidebarProvider,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import date from '@/date';
import { portal } from '@/routes/app/billing';
import { heartbeat as heartbeatRoute } from '@/routes/app/presence';

const page = usePage();
const isOpen = page.props.sidebarOpen;
const isNarrowDesktop = useMediaQuery(
    '(min-width: 768px) and (max-width: 1023px)',
);
const subscriptionPaymentIssue = computed(() =>
    Boolean(page.props.auth.subscriptionPaymentIssue),
);
const paymentGraceEndsAt = computed(() =>
    page.props.auth.paymentGraceEndsAt
        ? String(page.props.auth.paymentGraceEndsAt)
        : null,
);
const paymentGraceExpired = computed(() => {
    if (!paymentGraceEndsAt.value) {
        return false;
    }

    return new Date(paymentGraceEndsAt.value).getTime() <= Date.now();
});
const paymentGraceDays = computed(() =>
    Number(page.props.auth.paymentGraceDays),
);
const canManageBilling = computed(() =>
    Boolean(page.props.auth.canManageBilling),
);

type Props = {
    fullWidth?: boolean;
};

withDefaults(defineProps<Props>(), {
    fullWidth: false,
});

const heartbeatHttp = useHttp<Record<string, never>, { ok: boolean }>({});

let heartbeatTimer: ReturnType<typeof setInterval> | null = null;

const sendHeartbeat = () => {
    if (typeof document === 'undefined' || document.hidden) return;
    void heartbeatHttp.post(heartbeatRoute.url()).catch(() => undefined);
};

onMounted(() => {
    sendHeartbeat();
    heartbeatTimer = setInterval(sendHeartbeat, 30_000);
});

onBeforeUnmount(() => {
    if (heartbeatTimer) clearInterval(heartbeatTimer);
});
</script>

<template>
    <SidebarProvider
        :default-open="isNarrowDesktop ? false : isOpen"
        class="aither-product-shell"
    >
        <AppSidebar />
        <SidebarInset class="aither-product-canvas overflow-x-hidden">
            <div
                v-if="subscriptionPaymentIssue"
                role="alert"
                data-testid="payment-grace-banner"
                class="flex shrink-0 flex-col gap-3 border-b-2 border-foreground bg-candy-butter px-4 py-3 pl-16 text-foreground sm:flex-row sm:items-center sm:justify-between md:pl-4"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span
                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl border-2 border-foreground bg-card shadow-2xs"
                    >
                        <IconAlertTriangle class="size-5" stroke-width="2.25" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-black">
                            {{ $t('billing.past_due_notice.title') }}
                        </p>
                        <p class="text-xs leading-relaxed text-foreground/75">
                            {{
                                $t(
                                    paymentGraceExpired
                                        ? 'billing.past_due_notice.expired'
                                        : 'billing.past_due_notice.deadline',
                                    {
                                        days: paymentGraceDays,
                                        date: date.formatDate(
                                            paymentGraceEndsAt,
                                        ),
                                    },
                                )
                            }}
                        </p>
                    </div>
                </div>
                <Button
                    v-if="canManageBilling"
                    as="a"
                    :href="portal.url()"
                    size="sm"
                    class="w-full shrink-0 sm:w-auto"
                >
                    {{ $t('billing.past_due_notice.cta') }}
                </Button>
                <p v-else class="text-xs font-bold text-foreground/70">
                    {{ $t('billing.upgrade_prompt.ask_owner') }}
                </p>
            </div>
            <AppHeader v-if="$slots['header'] || $slots['header-actions']">
                <template v-if="$slots['header']" #left>
                    <slot name="header" />
                </template>
                <template v-if="$slots['header-actions']" #right>
                    <slot name="header-actions" />
                </template>
            </AppHeader>
            <SidebarTrigger
                v-else
                data-testid="mobile-sidebar-toggle"
                class="absolute top-3 left-4 z-30 size-10 rounded-lg border-2 border-foreground bg-candy-butter text-foreground shadow-2xs md:hidden"
            />
            <div
                :class="
                    fullWidth
                        ? 'flex min-h-0 flex-1 flex-col overflow-y-auto'
                        : 'flex-1 overflow-y-auto'
                "
            >
                <div
                    :class="[
                        fullWidth ? 'flex min-h-0 flex-1 flex-col' : 'w-full',
                        !fullWidth &&
                        !$slots['header'] &&
                        !$slots['header-actions']
                            ? 'pt-14 md:pt-0'
                            : '',
                    ]"
                >
                    <slot />
                </div>
            </div>
        </SidebarInset>
    </SidebarProvider>
    <GlobalPostComposer />
    <ConnectChannelDialog />
    <ChangelogDialog />
    <CommandPalette />
    <ReferralSourceSurvey />
    <McpPromptCard />
</template>
