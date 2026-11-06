<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    IconArchive,
    IconBrandDiscord,
    IconBrandGithub,
    IconBulb,
    IconCheck,
    IconChecks,
    IconCoin,
    IconDeviceDesktop,
    IconLanguage,
    IconLayoutGrid,
    IconLifebuoy,
    IconLogout,
    IconMessageChatbot,
    IconMoon,
    IconPlus,
    IconSettings,
    IconSun,
    IconUsers,
} from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import PreferencesController from '@/actions/App/Http/Controllers/App/Settings/PreferencesController';
import { updateLanguage } from '@/actions/App/Http/Controllers/App/Settings/ProfileController';
import PlanUpgradeBadge from '@/components/billing/PlanUpgradeBadge.vue';
import NotificationsList from '@/components/NotificationsList.vue';
import { Avatar } from '@/components/ui/avatar';
import { buttonVariants } from '@/components/ui/button';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';
import { useSidebar } from '@/components/ui/sidebar';
import { useNotifications } from '@/composables/useNotifications';
import { usePlanUpgrade } from '@/composables/usePlanUpgrade';
import { useWorkspaceRole } from '@/composables/useWorkspaceRole';
import { openSupportChat } from '@/lib/supportChat';
import { resetPostHog } from '@/posthog';
import { logout } from '@/routes';
import { members } from '@/routes/app';
import { index as billingIndex } from '@/routes/app/billing';
import { edit as profileEdit } from '@/routes/app/profile';
import {
    create as createWorkspaceRoute,
    switchMethod,
} from '@/routes/app/workspaces';
import type { User } from '@/types';

interface Workspace {
    id: string;
    name: string;
    logo_url: string | null;
}

interface Language {
    code: string;
    name: string;
}

const props = defineProps<{
    user: User;
    currentWorkspace: Workspace | null;
    workspaces: Workspace[];
    canCreateWorkspace: boolean;
}>();

const page = usePage();
const { canManageBilling, canManageWorkspace } = useWorkspaceRole();
const { workspaceLimitReached } = usePlanUpgrade();
const { state: sidebarState } = useSidebar();
const { notifications, unreadCount, markAllAsRead, archiveAll } =
    useNotifications();
// The collapsed rail has no bell button — notifications live in this menu.
const showNotifications = computed(() => sidebarState.value === 'collapsed');
const selfHosted = computed(() => Boolean(page.props.selfHosted));
const showBilling = computed(() => canManageBilling.value && !selfHosted.value);
const showChannels = computed(() => canManageWorkspace.value);
const planName = computed(() =>
    showBilling.value ? (page.props.auth.plan?.name ?? null) : null,
);
const channelCount = computed(
    () => ((page.props.channels as SidebarChannel[] | undefined) ?? []).length,
);
const languages = computed<Language[]>(
    () => page.props.languages as Language[],
);
const currentLanguage = computed(() =>
    languages.value?.find((language) => language.code === page.props.locale),
);

const switchLanguage = (code: string): void => {
    router.put(
        updateLanguage.url(),
        { locale: code },
        {
            onSuccess: () => window.location.reload(),
        },
    );
};

const themes = [
    { value: 'light', icon: IconSun },
    { value: 'dark', icon: IconMoon },
    { value: 'system', icon: IconDeviceDesktop },
] as const satisfies readonly { value: Theme; icon: unknown }[];
const currentTheme = ref<Theme>(props.user.theme);
const currentThemeOption = computed(
    () =>
        themes.find((theme) => theme.value === currentTheme.value) ?? themes[2],
);

const switchTheme = (theme: Theme): void => {
    if (theme === currentTheme.value) {
        return;
    }

    currentTheme.value = theme;
    applyTheme(theme);
    router.patch(
        PreferencesController.update.url(),
        { theme },
        { preserveScroll: true, preserveState: true },
    );
};

const switchWorkspace = (workspaceId: string): void => {
    if (workspaceId === props.currentWorkspace?.id) {
        return;
    }

    router.post(
        switchMethod.url(workspaceId),
        {},
        {
            preserveScroll: true,
        },
    );
};

const handleCreateWorkspace = (): void => {
    router.visit(createWorkspaceRoute.url());
};

const handleLogout = (): void => {
    resetPostHog();
    router.flushAll();
};

const showChatSupport = computed(() => page.props.selfHosted === false);
const showChangelog = computed(() => Boolean(page.props.changelog));
const { openList: openChangelog } = useChangelogDialog();

const statusTheme = computed(() =>
    currentTheme.value === 'dark' ||
    (currentTheme.value === 'system' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches)
        ? 'dark'
        : 'light',
);

const supportLinks = [
    {
        key: 'help-center',
        label: 'sidebar.support.help_center',
        href: 'https://docs.trypost.it',
        icon: IconLifebuoy,
    },
    {
        key: 'discord',
        label: 'sidebar.support.discord',
        href: 'https://trypost.it/discord',
        icon: IconBrandDiscord,
    },
    {
        key: 'feature-requests',
        label: 'sidebar.support.feature_requests',
        href: 'https://github.com/orgs/trypostit/discussions/categories/feature-requests',
        icon: IconBulb,
    },
    {
        key: 'github',
        label: 'sidebar.support.github',
        href: 'https://github.com/trypostit',
        icon: IconBrandGithub,
    },
];
</script>

<template>
    <div class="flex flex-col gap-3 px-2 pt-2 pb-2">
        <div class="flex min-w-0 items-center gap-3">
            <Avatar
                :src="user.photo_url"
                :name="user.name"
                class="size-10 shrink-0 rounded-lg"
                fallback-class="text-sm bg-primary-subtle text-primary-text font-bold"
                data-testid="sidebar-menu-avatar"
            />
            <div class="grid min-w-0 gap-0.5">
                <span
                    class="truncate text-sm leading-5 font-semibold text-foreground"
                    data-testid="sidebar-menu-name"
                >
                    {{ user.name }}
                </span>
                <span
                    class="truncate text-xs text-muted-foreground"
                    data-testid="sidebar-menu-plan"
                >
                    <template v-if="planName">{{ planName }} · </template>
                    {{ $tChoice('sidebar.channels_count', channelCount) }}
                </span>
            </div>
        </div>
        <DropdownMenuItem
            v-if="canManageTeam"
            :as-child="true"
            :class="
                cn(
                    buttonVariants({ variant: 'outline' }),
                    'w-full justify-center gap-2 py-0',
                )
            "
        >
            <Link
                :href="members.url()"
                prefetch
                data-testid="sidebar-menu-manage-team"
            >
                <IconUsers class="size-4 text-foreground" />
                {{ $t('sidebar.manage_team') }}
            </Link>
        </DropdownMenuItem>
    </div>

    <DropdownMenuSeparator />

    <DropdownMenuLabel
        class="px-2 py-1.5 text-xs font-medium tracking-normal text-muted-foreground normal-case"
        data-testid="sidebar-menu-section-workspace"
    >
        {{ $t('settings.sidebar.groups.workspace') }}
    </DropdownMenuLabel>
    <DropdownMenuGroup>
        <DropdownMenuSub>
            <DropdownMenuSubTrigger data-testid="sidebar-workspaces-trigger">
                <Avatar
                    :src="currentWorkspace?.logo_url ?? null"
                    :name="currentWorkspace?.name ?? ''"
                    class="size-4 shrink-0 rounded-sm"
                    fallback-class="text-[8px] bg-primary-subtle text-primary-text font-bold"
                />
                <span class="min-w-0 truncate">{{
                    currentWorkspace?.name
                }}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuPortal>
                <DropdownMenuSubContent class="w-64">
                    <DropdownMenuLabel
                        class="px-2 py-1.5 text-xs font-medium tracking-normal text-muted-foreground normal-case"
                    >
                        {{ $t('sidebar.workspaces') }}
                    </DropdownMenuLabel>
                    <DropdownMenuItem
                        v-for="workspace in workspaces"
                        :key="workspace.id"
                        class="gap-2"
                        :data-testid="`sidebar-workspace-${workspace.id}`"
                        @click="switchWorkspace(workspace.id)"
                    >
                        <Avatar
                            :src="workspace.logo_url"
                            :name="workspace.name"
                            class="h-6 w-6 shrink-0 rounded-md border border-border"
                            fallback-class="text-[10px] bg-primary-subtle text-primary-text font-bold"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            workspace.name
                        }}</span>
                        <IconCheck
                            v-if="workspace.id === currentWorkspace?.id"
                            class="size-4 shrink-0 text-foreground"
                            stroke-width="2.5"
                        />
                    </DropdownMenuItem>
                    <template v-if="canCreateWorkspace">
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            data-testid="sidebar-create-workspace"
                            @click="handleCreateWorkspace"
                        >
                            <IconPlus class="size-4" />
                            {{ $t('sidebar.create_workspace') }}
                        </DropdownMenuItem>
                    </template>
                </DropdownMenuSubContent>
            </DropdownMenuPortal>
        </DropdownMenuSub>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="profileEdit.url()"
                prefetch
                data-testid="sidebar-menu-settings"
            >
                <IconSettings class="size-4" />
                {{ $t('sidebar.settings') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="showChannels" :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="channelsSettings.url()"
                prefetch
                data-testid="sidebar-menu-channels"
            >
                <IconLayoutGrid class="size-4" />
                {{ $t('sidebar.channels') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="showBilling" :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="billingIndex.url()"
                prefetch
                data-testid="sidebar-menu-billing"
            >
                <IconCoin class="size-4" />
                {{ $t('sidebar.plans_billing') }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>

    <DropdownMenuSeparator />

    <DropdownMenuLabel
        class="px-2 py-1.5 text-xs font-medium tracking-normal text-muted-foreground normal-case"
        data-testid="sidebar-menu-section-support"
    >
        {{ $t('sidebar.support.menu') }}
    </DropdownMenuLabel>
    <DropdownMenuGroup>
        <DropdownMenuItem
            v-if="showChatSupport"
            data-testid="sidebar-menu-chat-support"
            @click="openSupportChat"
        >
            <IconMessageChatbot class="size-4" />
            {{ $t('sidebar.support.chat') }}
        </DropdownMenuItem>
        <DropdownMenuItem
            v-for="link in supportLinks"
            :key="link.key"
            :as-child="true"
        >
            <a
                :href="link.href"
                target="_blank"
                rel="noopener noreferrer"
                class="flex w-full cursor-pointer items-center gap-2"
                :data-testid="`sidebar-support-${link.key}`"
            >
                <component :is="link.icon" class="size-4" />
                {{ $t(link.label) }}
            </a>
        </DropdownMenuItem>
    </DropdownMenuGroup>

    <DropdownMenuSeparator />

    <DropdownMenuLabel
        class="px-2 py-1.5 text-xs font-medium tracking-normal text-muted-foreground normal-case"
        data-testid="sidebar-menu-section-preferences"
    >
        {{ $t('settings.sidebar.items.preferences') }}
    </DropdownMenuLabel>
    <DropdownMenuGroup>
        <DropdownMenuSub v-if="languages && languages.length > 1">
            <DropdownMenuSubTrigger>
                <IconLanguage />
                {{
                    $t('sidebar.language', {
                        name: currentLanguage?.name ?? 'English',
                    })
                }}
            </DropdownMenuSubTrigger>
            <DropdownMenuPortal>
                <DropdownMenuSubContent>
                    <DropdownMenuItem
                        v-for="language in languages"
                        :key="language.code"
                        :class="
                            language.code === currentLanguage?.code
                                ? 'bg-accent'
                                : ''
                        "
                        @click="switchLanguage(language.code)"
                    >
                        {{ language.name }}
                        <IconCheck
                            v-if="language.code === currentLanguage?.code"
                            class="ms-auto size-4 shrink-0 text-foreground"
                            stroke-width="2.5"
                        />
                    </DropdownMenuItem>
                </DropdownMenuSubContent>
            </DropdownMenuPortal>
        </DropdownMenuSub>
        <DropdownMenuSub>
            <DropdownMenuSubTrigger data-testid="sidebar-theme-trigger">
                <component :is="currentThemeOption.icon" />
                {{
                    $t('sidebar.theme', {
                        name: $t(
                            `settings.preferences.theme.${currentThemeOption.value}`,
                        ),
                    })
                }}
            </DropdownMenuSubTrigger>
            <DropdownMenuPortal>
                <DropdownMenuSubContent>
                    <DropdownMenuItem
                        v-for="theme in themes"
                        :key="theme.value"
                        :class="theme.value === currentTheme ? 'bg-accent' : ''"
                        :data-testid="`sidebar-theme-${theme.value}`"
                        @click="switchTheme(theme.value)"
                    >
                        <component :is="theme.icon" />
                        {{ $t(`settings.preferences.theme.${theme.value}`) }}
                        <IconCheck
                            v-if="theme.value === currentTheme"
                            class="ms-auto size-4 shrink-0 text-foreground"
                            stroke-width="2.5"
                        />
                    </DropdownMenuItem>
                </DropdownMenuSubContent>
            </DropdownMenuPortal>
        </DropdownMenuSub>
    </DropdownMenuGroup>

    <DropdownMenuSeparator />

    <DropdownMenuGroup>
        <DropdownMenuItem
            v-for="workspace in workspaces"
            :key="workspace.id"
            class="gap-2"
            @click="switchWorkspace(workspace.id)"
        >
            <Avatar
                :src="workspace.logo_url"
                :name="workspace.name"
                class="h-6 w-6 shrink-0 rounded-md border-2 border-foreground"
                fallback-class="text-[10px] bg-violet-100 text-violet-700 font-bold"
            />
            <span class="min-w-0 flex-1 truncate">{{ workspace.name }}</span>
            <IconCheck
                v-if="workspace.id === currentWorkspace?.id"
                class="size-4 shrink-0 text-foreground"
                stroke-width="2.5"
            />
        </DropdownMenuItem>
        <DropdownMenuItem
            v-if="canCreateWorkspace && !workspaceLimitReached"
            @click="handleCreateWorkspace"
        >
            <IconPlus class="size-4" />
            {{ $t('sidebar.create_workspace') }}
        </DropdownMenuItem>
        <DropdownMenuItem
            v-else-if="canCreateWorkspace"
            class="h-auto flex-col items-stretch gap-1.5 py-2"
            data-testid="sidebar-create-workspace-upgrade"
            @select="$event.preventDefault()"
        >
            <span class="flex min-w-0 items-center gap-2 leading-tight">
                <IconPlus class="size-4 shrink-0" />
                <span class="min-w-0">
                    {{ $t('sidebar.create_workspace') }}
                </span>
            </span>
            <PlanUpgradeBadge class="w-full self-stretch" />
        </DropdownMenuItem>
    </DropdownMenuGroup>

    <DropdownMenuSeparator />

    <!-- O sair fica aqui em cima, antes das notificações: assim ele ocupa a
         mesma posição com a barra recolhida ou expandida (as notificações só
         aparecem quando a barra está recolhida, porque aí não há sino). -->
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            as="button"
            data-test="logout-button"
            data-testid="logout-button"
            @click="handleLogout"
        >
            <IconLogout class="size-4" />
            {{ $t('sidebar.log_out') }}
        </Link>
    </DropdownMenuItem>

    <template v-if="showNotifications">
        <DropdownMenuSeparator />

        <DropdownMenuLabel
            class="flex items-center justify-between gap-2 px-2 py-1.5 text-xs font-medium tracking-normal text-muted-foreground normal-case"
            data-testid="sidebar-menu-notifications-label"
        >
            <span class="flex items-center gap-1.5">
                {{ $t('sidebar.notifications') }}
                <span
                    v-if="unreadCount > 0"
                    class="inline-flex size-[18px] items-center justify-center rounded-full border-2 border-foreground bg-rose-100 text-[9px] leading-none font-bold text-rose-700 shadow-2xs"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </span>
            <span
                v-if="notifications.length > 0"
                class="flex items-center gap-1"
            >
                <button
                    type="button"
                    class="inline-flex size-6 cursor-pointer items-center justify-center rounded-md border-2 border-foreground bg-card text-foreground shadow-2xs transition-all hover:bg-violet-100"
                    :title="$t('sidebar.mark_all_read')"
                    data-testid="sidebar-menu-mark-all-read"
                    @click.stop="markAllAsRead"
                >
                    <IconChecks class="size-3" stroke-width="2.5" />
                </button>
                <button
                    type="button"
                    class="inline-flex size-6 cursor-pointer items-center justify-center rounded-md border-2 border-foreground bg-card text-foreground shadow-2xs transition-all hover:bg-violet-100"
                    :title="$t('sidebar.archive_all')"
                    data-testid="sidebar-menu-archive-all"
                    @click.stop="archiveAll"
                >
                    <IconArchive class="size-3" stroke-width="2.5" />
                </button>
            </span>
        </DropdownMenuLabel>

        <div
            class="max-h-[min(11.25rem,28dvh)] overflow-y-auto overscroll-contain"
            data-testid="sidebar-menu-notifications"
        >
            <NotificationsList compact />
        </div>
    </template>
</template>
