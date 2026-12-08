<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconArrowLeft,
    IconBuildingStore,
    IconChartBar,
    IconExternalLink,
    IconHeadset,
    IconMenu2,
    IconReceiptRefund,
    IconRobot,
    IconShieldLock,
    IconUsers,
    IconX,
} from '@tabler/icons-vue';
import { computed, ref, type Component } from 'vue';

import { useActiveUrl } from '@/composables/useActiveUrl';
import {
    ADMIN_NAV_GROUPS,
    type AdminNavUrls,
} from '@/lib/admin/navigation';
import { overview } from '@/routes/admin';
import { index as accountsIndex } from '@/routes/admin/accounts';
import { index as refundsIndex } from '@/routes/admin/billing/refunds';
import { index as commercialIndex } from '@/routes/admin/commercial';
import { show as helpdeskShow } from '@/routes/admin/helpdesk';
import { show as securityShow } from '@/routes/admin/security';
import { show as supportMcpShow } from '@/routes/admin/support-mcp';

export type { AdminNavUrls };

interface ShellNavItem {
    key: string;
    label: string;
    href: string;
    icon: Component;
    exact?: boolean;
    excludeActive?: string[];
}

interface ShellNavGroup {
    key: string;
    label: string;
    items: ShellNavItem[];
}

const props = defineProps<{
    nav?: AdminNavUrls;
    active?:
        | 'overview'
        | 'accounts'
        | 'commercial'
        | 'refunds'
        | 'helpdesk'
        | 'support-mcp'
        | 'security';
    title: string;
    subtitle?: string;
    description?: string;
}>();

const mobileMenuOpen = ref(false);
const page = usePage();
const { urlIsActive } = useActiveUrl();

const resolvedSubtitle = computed(
    () => props.subtitle ?? props.description ?? undefined,
);

const flashSuccess = computed(() => {
    const flash = page.props.flash as { success?: string } | undefined;
    return flash?.success ?? null;
});

const flashError = computed(() => {
    const flash = page.props.flash as { error?: string } | undefined;
    return flash?.error ?? null;
});

const userEmail = computed(() => {
    const auth = page.props.auth as { user?: { email?: string } } | undefined;
    return auth?.user?.email ?? '';
});

const resolvedNav = computed<AdminNavUrls | undefined>(
    () => props.nav ?? (page.props.adminNav as AdminNavUrls | undefined),
);

const appUrl = computed(() => resolvedNav.value?.appUrl ?? '/');
const horizonUrl = computed(() => resolvedNav.value?.horizonUrl ?? null);
const coolifyUrl = computed(() => resolvedNav.value?.coolifyUrl ?? null);

const navGroups = computed<ShellNavGroup[]>(() => {
    const backofficeGroup: ShellNavGroup = {
        key: 'backoffice',
        label: 'Backoffice',
        items: [
            {
                key: 'overview',
                label: 'Overview',
                href: resolvedNav.value?.overviewUrl ?? overview.url(),
                icon: IconChartBar,
                exact: true,
            },
            {
                key: 'accounts',
                label: 'Accounts',
                href: resolvedNav.value?.accountsUrl ?? accountsIndex.url(),
                icon: IconUsers,
            },
            {
                key: 'commercial',
                label: 'Commercial',
                href: resolvedNav.value?.commercialUrl ?? commercialIndex.url(),
                icon: IconBuildingStore,
            },
            {
                key: 'refunds',
                label: 'Refunds',
                href: resolvedNav.value?.refundsUrl ?? refundsIndex.url(),
                icon: IconReceiptRefund,
            },
            {
                key: 'helpdesk',
                label: 'Helpdesk',
                href: resolvedNav.value?.helpdeskUrl ?? helpdeskShow.url(),
                icon: IconHeadset,
            },
            {
                key: 'support-mcp',
                label: 'Support MCP',
                href: resolvedNav.value?.supportMcpUrl ?? supportMcpShow.url(),
                icon: IconRobot,
            },
            {
                key: 'security',
                label: 'Security',
                href: resolvedNav.value?.securityUrl ?? securityShow.url(),
                icon: IconShieldLock,
            },
        ],
    };

    const operationsGroups: ShellNavGroup[] = ADMIN_NAV_GROUPS.map((group) => ({
        key: `ops-${group.key}`,
        label: group.label,
        items: group.items.map((item) => ({
            key: item.name,
            label: item.title,
            href: resolvedNav.value?.[item.navKey] ?? item.href,
            icon: item.icon,
            exact: item.exact,
            excludeActive: item.excludeActiveNavKeys
                ? item.excludeActiveNavKeys
                      .map((key) => resolvedNav.value?.[key] ?? '')
                      .filter(Boolean)
                : item.excludeActive,
        })),
    }));

    return [backofficeGroup, ...operationsGroups];
});

const isNavItemActive = (item: ShellNavItem): boolean => {
    if (props.active !== undefined && props.active === item.key) {
        return true;
    }

    return urlIsActive(item.href, {
        exact: item.exact,
        exclude: item.excludeActive,
    });
};
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <div
            class="sticky top-0 z-30 flex items-center justify-between border-b-2 border-brand-border bg-sidebar px-4 py-3 lg:hidden"
        >
            <div class="flex items-center gap-2">
                <img
                    src="/favicon-gradient-20261007.png"
                    alt="ai.ther"
                    class="size-7 rounded-md"
                />
                <span class="font-heading text-lg font-bold tracking-tight">
                    ai.ther
                </span>
                <span
                    class="rounded-md border border-brand-border bg-primary-subtle px-2 py-0.5 text-xs font-semibold text-primary-text"
                >
                    Admin
                </span>
            </div>
            <button
                type="button"
                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg border-2 border-brand-border bg-card text-foreground shadow-2xs"
                :aria-label="
                    mobileMenuOpen ? 'Close navigation' : 'Open navigation'
                "
                @click="mobileMenuOpen = !mobileMenuOpen"
            >
                <IconX v-if="mobileMenuOpen" class="size-5" />
                <IconMenu2 v-else class="size-5" />
            </button>
        </div>

        <div class="mx-auto flex max-w-[1440px] flex-col lg:flex-row">
            <aside
                :class="[
                    'w-full shrink-0 border-b-2 border-brand-border bg-sidebar p-5 lg:min-h-screen lg:w-64 lg:border-r-2 lg:border-b-0',
                    mobileMenuOpen ? 'block' : 'hidden lg:flex lg:flex-col',
                ]"
                data-testid="admin-sidebar"
            >
                <div class="hidden items-center gap-2.5 pb-6 lg:flex">
                    <img
                        src="/favicon-gradient-20261007.png"
                        alt="ai.ther"
                        class="size-8 rounded-lg"
                    />
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span
                                class="font-heading text-xl font-bold tracking-tight text-sidebar-foreground"
                            >
                                ai.ther
                            </span>
                            <span
                                class="rounded-md border border-brand-border bg-primary-subtle px-1.5 py-0.5 text-[11px] font-semibold tracking-wide text-primary-text uppercase"
                            >
                                Backoffice
                            </span>
                        </div>
                        <p
                            v-if="userEmail"
                            class="truncate text-xs text-muted-foreground"
                        >
                            {{ userEmail }}
                        </p>
                    </div>
                </div>

                <nav class="space-y-5" aria-label="Backoffice navigation">
                    <div
                        v-for="group in navGroups"
                        :key="group.key"
                        class="space-y-1"
                    >
                        <p
                            class="px-3 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ group.label }}
                        </p>
                        <Link
                            v-for="item in group.items"
                            :key="item.key"
                            :href="item.href"
                            :data-testid="`admin-nav-${item.key}`"
                            :class="[
                                'flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition-control',
                                isNavItemActive(item)
                                    ? 'border-2 border-brand-border bg-primary text-primary-foreground shadow-xs'
                                    : 'border-2 border-transparent text-sidebar-foreground hover:border-brand-border/40 hover:bg-accent',
                            ]"
                            @click="mobileMenuOpen = false"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0"
                            />
                            <span>{{ item.label }}</span>
                        </Link>
                    </div>
                </nav>

                <div
                    class="mt-8 space-y-2 border-t-2 border-brand-border/20 pt-5 lg:mt-auto"
                >
                    <a
                        v-if="horizonUrl"
                        :href="horizonUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex min-h-10 items-center justify-between rounded-xl border-2 border-brand-border bg-card px-3 text-xs font-semibold text-foreground shadow-2xs transition-control hover:bg-accent"
                    >
                        <span>Horizon Queue</span>
                        <IconExternalLink class="size-3.5" />
                    </a>
                    <a
                        v-if="coolifyUrl"
                        :href="coolifyUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex min-h-10 items-center justify-between rounded-xl border-2 border-brand-border bg-card px-3 text-xs font-semibold text-foreground shadow-2xs transition-control hover:bg-accent"
                    >
                        <span>Coolify Panel</span>
                        <IconExternalLink class="size-3.5" />
                    </a>
                    <a
                        :href="appUrl"
                        data-testid="admin-back-to-app"
                        class="flex min-h-10 items-center gap-2 rounded-xl px-3 text-xs font-semibold text-muted-foreground transition-control hover:bg-accent hover:text-foreground"
                    >
                        <IconArrowLeft class="size-3.5" />
                        <span>Back to ai.ther</span>
                    </a>
                </div>
            </aside>

            <main
                class="min-w-0 flex-1 px-4 py-6 sm:px-8 lg:py-8"
                data-testid="admin-page"
            >
                <header
                    class="mb-6 flex flex-col gap-3 border-b-2 border-brand-border/15 pb-5 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div>
                        <h1
                            class="font-heading text-2xl font-bold tracking-tight text-foreground sm:text-3xl"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="resolvedSubtitle"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ resolvedSubtitle }}
                        </p>
                    </div>
                    <div
                        v-if="$slots['actions']"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <slot name="actions" />
                    </div>
                </header>

                <div
                    v-if="flashSuccess"
                    role="status"
                    class="mb-6 rounded-xl border-2 border-brand-border bg-success-subtle px-4 py-3 text-sm font-semibold text-success-text shadow-2xs"
                >
                    {{ flashSuccess }}
                </div>

                <div
                    v-if="flashError"
                    role="alert"
                    class="mb-6 rounded-xl border-2 border-brand-border bg-critical-subtle px-4 py-3 text-sm font-semibold text-destructive-text shadow-2xs"
                >
                    {{ flashError }}
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
