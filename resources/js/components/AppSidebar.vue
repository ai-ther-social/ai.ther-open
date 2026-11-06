<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconAffiliate,
    IconBolt,
    IconBrandGithub,
    IconBulb,
    IconCalendarEvent,
    IconChevronLeft,
    IconChevronRight,
    IconClock,
    IconFileCheck,
    IconFileText,
    IconHash,
    IconPencil,
    IconPlugConnected,
    IconPlus,
    IconSelector,
    IconTag,
    IconTrendingUp,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import {
    create as createPost,
    index as postsIndex,
} from '@/actions/App/Http/Controllers/App/PostController';
import AitherBrandLink from '@/components/AitherBrandLink.vue';
import NavMain from '@/components/NavMain.vue';
import NavSupport from '@/components/NavSupport.vue';
import SidebarOnboarding from '@/components/onboarding/SidebarOnboarding.vue';
import { Avatar } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarTrigger,
    useSidebar,
} from '@/components/ui/sidebar';
import WorkspaceMenuContent from '@/components/WorkspaceMenuContent.vue';
import { useNotifications } from '@/composables/useNotifications';
import { useWorkspaceRole } from '@/composables/useWorkspaceRole';
import { insights } from '@/routes/app';
import { index as automations } from '@/routes/app/automations';
import { index as ideasIndex } from '@/routes/app/create/ideas';
import { index as labels } from '@/routes/app/labels';
import { index as mcp } from '@/routes/app/mcp';
import { index as signatures } from '@/routes/app/signatures';
import { channels as workspaceChannels } from '@/routes/app/workspace';
import type { NavItem, SharedData, User } from '@/types';
import type { SidebarChannel } from '@/types/channel';

interface Workspace {
    id: string;
    name: string;
    logo_url: string | null;
}

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user as User);
const currentWorkspace = computed<Workspace | null>(
    () => page.props.auth.currentWorkspace as Workspace | null,
);
const workspaces = computed<Workspace[]>(
    () => page.props.auth.workspaces as Workspace[],
);
const {
    canCreatePost,
    canManageAccounts,
    canManageAutomations,
    canCreateWorkspace,
} = useWorkspaceRole();
const { isMobile, state, toggleSidebar } = useSidebar();
// The bell is only rendered while the sidebar is open, so the shared
// notification store is initialised here — the workspace menu reads it when
// the rail is collapsed.
const {
    unreadCount: unreadNotifications,
    unreadLabel: unreadNotificationsLabel,
    init: initNotifications,
} = useNotifications();
initNotifications();
// Badge on the "Posts" entry: every scheduled post the sidebar's channels know
// about. The prop is shared per workspace, so the count follows the switcher.
const scheduledPostsCount = computed(() =>
    ((page.props.channels as SidebarChannel[] | undefined) ?? []).reduce(
        (total, channel) => total + channel.scheduled_posts_count,
        0,
    ),
);
const isSidebarTransitioning = ref(false);
let earTransitionFallback: ReturnType<typeof setTimeout> | undefined;

const settleEarVisualState = (): void => {
    isSidebarTransitioning.value = false;

    if (earTransitionFallback !== undefined) {
        clearTimeout(earTransitionFallback);
        earTransitionFallback = undefined;
    }
};

const handleEarTransitionEnd = (event: TransitionEvent): void => {
    if (event.propertyName === 'transform') {
        settleEarVisualState();
    }
};

watch(state, () => {
    isSidebarTransitioning.value = true;

    if (earTransitionFallback !== undefined) {
        clearTimeout(earTransitionFallback);
    }

    earTransitionFallback = setTimeout(settleEarVisualState, 240);
});

onBeforeUnmount(() => {
    if (earTransitionFallback !== undefined) {
        clearTimeout(earTransitionFallback);
    }
});

const mainNavItems = computed<NavItem[]>(() => [
    ...(canCreatePost.value
        ? [
              {
                  title: trans('sidebar.create'),
                  href: ideasIndex.url(),
                  icon: IconBulb,
                  activePattern: '/create',
              },
          ]
        : []),
    {
        title: trans('sidebar.groups.posts'),
        href: postsIndex.url(),
        icon: IconCalendarEvent,
        count: scheduledPostsCount.value,
        countTestId: 'sidebar-publish-count',
    },
    {
        title: trans('channels.insights'),
        href: insights.url(),
        icon: IconTrendingUp,
    },
    ...(canManageAutomations.value
        ? [
              {
                  title: trans('sidebar.automations'),
                  href: automations.url(),
                  icon: IconBolt,
                  badge: trans('common.beta'),
              },
          ]
        : []),
]);

const postsNavItems = computed<NavItem[]>(() => [
    {
        title: trans('sidebar.posts.all'),
        href: postsIndex.url(),
        icon: IconFileText,
        excludeActive: [
            postsIndex.url('scheduled'),
            postsIndex.url('published'),
            postsIndex.url('draft'),
        ],
    },
    {
        title: trans('sidebar.posts.scheduled'),
        href: postsIndex.url('scheduled'),
        icon: IconClock,
    },
    {
        title: trans('sidebar.posts.posted'),
        href: postsIndex.url('published'),
        icon: IconFileCheck,
    },
    {
        title: trans('sidebar.posts.drafts'),
        href: postsIndex.url('draft'),
        icon: IconPencil,
    },
]);

const workspaceNavItems = computed<NavItem[]>(() => [
    ...(canManageAccounts.value
        ? [
              {
                  title: trans('sidebar.workspace.connections'),
                  href: workspaceChannels.url(),
                  icon: IconAffiliate,
              },
          ]
        : []),
    ...(canCreatePost.value
        ? [
              {
                  title: trans('sidebar.workspace.signatures'),
                  href: signatures.url(),
                  icon: IconHash,
              },
              {
                  title: trans('sidebar.workspace.labels'),
                  href: labels.url(),
                  icon: IconTag,
              },
          ]
        : []),
    {
        title: trans('sidebar.workspace.mcp'),
        href: mcp.url(),
        icon: IconPlugConnected,
    },
]);

const bottomNavItems = computed(() => [
    {
        title: 'Source code (AGPL-3.0; no warranty)',
        href: page.props.sourceUrl,
        icon: IconBrandGithub,
    },
    {
        title: 'AGPL-3.0 license',
        href: page.props.legal.license,
        icon: IconFileText,
    },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="aither-product-sidebar">
        <div
            v-if="!isMobile"
            class="absolute top-2.5 -right-px z-30 h-12 w-0 [perspective:120px]"
        >
            <button
                type="button"
                data-testid="sidebar-ear-toggle"
                :aria-label="$t('sidebar.toggle')"
                :title="$t('sidebar.toggle')"
                :disabled="isSidebarTransitioning"
                :class="[
                    'sidebar-ear-paper group/sidebar-ear group/sidebar-inner-ear absolute top-0 left-0 h-12 w-4 cursor-pointer border-0 bg-transparent text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1',
                    state === 'collapsed'
                        ? 'sidebar-ear-paper--collapsed'
                        : 'sidebar-ear-paper--expanded',
                    isSidebarTransitioning
                        ? 'sidebar-ear-paper--transitioning pointer-events-none'
                        : 'pointer-events-auto',
                ]"
                @click="toggleSidebar"
                @transitionend.self="handleEarTransitionEnd"
            >
                <span
                    data-testid="sidebar-ear-face"
                    class="sidebar-ear-face sidebar-ear-face--front absolute inset-0"
                >
                    <svg
                        data-testid="sidebar-ear-shape"
                        class="pointer-events-none absolute inset-0 size-full overflow-visible"
                        viewBox="0 0 16 48"
                        fill="none"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient
                                id="sidebar-ear-sheen"
                                x1="0"
                                y1="0"
                                x2="1"
                                y2="0"
                            >
                                <stop stop-color="white" stop-opacity="0" />
                                <stop
                                    offset="0.58"
                                    stop-color="white"
                                    stop-opacity="0.72"
                                />
                                <stop
                                    offset="1"
                                    stop-color="white"
                                    stop-opacity="0.08"
                                />
                            </linearGradient>
                        </defs>
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C12.418 11 16 14.582 16 19V29C16 33.418 12.418 37 8 37C3.582 37 0 40.582 0 45V48Z"
                            class="fill-sidebar transition-colors group-hover/sidebar-ear:fill-candy-blush"
                        />
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C12.418 11 16 14.582 16 19V29C16 33.418 12.418 37 8 37C3.582 37 0 40.582 0 45V48Z"
                            class="sidebar-ear-sheen"
                            fill="url(#sidebar-ear-sheen)"
                        />
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C11.866 11 15 14.134 15 18V30C15 33.866 11.866 37 8 37C3.582 37 0 40.582 0 45V48"
                            class="stroke-foreground"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                        <path
                            data-testid="sidebar-ear-crease-mask"
                            d="M0 10V38"
                            class="stroke-sidebar"
                            stroke-width="3"
                        />
                        <path
                            d="M1 11V37"
                            class="sidebar-ear-fold-line stroke-foreground"
                            stroke-width="1"
                        />
                    </svg>
                    <IconChevronRight
                        data-testid="sidebar-ear-chevron"
                        class="absolute top-6 left-2 size-3 -translate-x-1/2 -translate-y-1/2"
                        :stroke-width="2.5"
                        aria-hidden="true"
                    />
                </span>
                <span
                    data-testid="sidebar-inner-ear-face"
                    class="sidebar-ear-face sidebar-ear-face--back absolute inset-0"
                >
                    <svg
                        data-testid="sidebar-inner-ear-shape"
                        class="pointer-events-none absolute inset-0 size-full -scale-x-100 overflow-visible"
                        viewBox="0 0 16 48"
                        fill="none"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient
                                id="sidebar-inner-ear-sheen"
                                x1="0"
                                y1="0"
                                x2="1"
                                y2="0"
                            >
                                <stop stop-color="white" stop-opacity="0" />
                                <stop
                                    offset="0.58"
                                    stop-color="white"
                                    stop-opacity="0.72"
                                />
                                <stop
                                    offset="1"
                                    stop-color="white"
                                    stop-opacity="0.08"
                                />
                            </linearGradient>
                        </defs>
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C12.418 11 16 14.582 16 19V29C16 33.418 12.418 37 8 37C3.582 37 0 40.582 0 45V48Z"
                            class="fill-candy-blush transition-colors group-hover/sidebar-inner-ear:fill-candy-butter"
                        />
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C12.418 11 16 14.582 16 19V29C16 33.418 12.418 37 8 37C3.582 37 0 40.582 0 45V48Z"
                            class="sidebar-ear-sheen"
                            fill="url(#sidebar-inner-ear-sheen)"
                        />
                        <path
                            d="M0 0V3C0 7.418 3.582 11 8 11C11.866 11 15 14.134 15 18V30C15 33.866 11.866 37 8 37C3.582 37 0 40.582 0 45V48"
                            class="stroke-foreground"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                        <path
                            d="M1 11V37"
                            class="sidebar-ear-fold-line stroke-foreground"
                            stroke-width="1"
                        />
                    </svg>
                    <IconChevronLeft
                        data-testid="sidebar-inner-ear-chevron"
                        class="absolute top-6 left-1/2 size-3 -translate-x-1/2 -translate-y-1/2"
                        :stroke-width="2.5"
                        aria-hidden="true"
                    />
                </span>
                <span class="sr-only">{{ $t('sidebar.toggle') }}</span>
            </button>
        </div>
        <SidebarHeader
            class="relative gap-3 p-3 pb-2 transition-[padding,gap] duration-200 ease-linear group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:gap-2 group-data-[collapsible=icon]:px-2"
        >
            <div v-if="!isMobile" class="relative h-10 w-full overflow-hidden">
                <AitherBrandLink
                    icon-only
                    image-class="h-10"
                    :class="[
                        'absolute top-1/2 left-1/2 size-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center transition-[opacity,filter] duration-100 ease-out',
                        state === 'collapsed'
                            ? 'opacity-100 delay-100 hover:brightness-110'
                            : 'pointer-events-none opacity-0 delay-0',
                    ]"
                />
                <AitherBrandLink
                    image-class="text-[0.95rem]"
                    :class="[
                        'absolute top-1/2 left-1 -translate-y-1/2 transition-[opacity,transform] duration-100 ease-out',
                        state === 'collapsed'
                            ? 'pointer-events-none -translate-x-1 opacity-0 delay-0'
                            : 'translate-x-0 opacity-100 delay-100',
                    ]"
                />
            </div>
            <div
                v-else
                class="flex h-9 items-center justify-between gap-1 px-1"
            >
                <AitherBrandLink image-class="text-[0.95rem]" />
                <SidebarTrigger
                    data-testid="sidebar-toggle"
                    class="size-8 rounded-lg border-2 border-foreground bg-candy-butter shadow-2xs transition-[background-color,box-shadow] hover:bg-candy-blush hover:text-foreground hover:shadow-sm"
                />
            </div>
            <SidebarMenu
                class="transition-[width] duration-200 ease-linear group-data-[collapsible=icon]:w-10"
            >
                <SidebarMenuItem>
                    <div
                        class="flex items-center gap-1 group-data-[collapsible=icon]:gap-0"
                    >
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <SidebarMenuButton
                                    size="lg"
                                    :title="currentWorkspace?.name"
                                    class="h-12 rounded-xl border-2 border-foreground bg-card px-2 shadow-2xs transition-[background-color,box-shadow] group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:overflow-visible! group-data-[collapsible=icon]:rounded-xl! group-data-[collapsible=icon]:p-0! hover:bg-card hover:text-foreground hover:shadow-sm data-[state=open]:bg-candy-blush data-[state=open]:text-foreground"
                                    data-test="sidebar-menu-button"
                                    data-testid="sidebar-workspace-menu"
                                >
                                    <Avatar
                                        :src="currentWorkspace?.logo_url"
                                        :name="currentWorkspace?.name ?? '?'"
                                        class="h-8 w-8 shrink-0 rounded-lg border-2 border-foreground shadow-2xs transition-[border-color,box-shadow] duration-200 group-data-[collapsible=icon]:border-transparent group-data-[collapsible=icon]:shadow-none"
                                        fallback-class="bg-candy-sky text-foreground font-bold"
                                    />
                                    <div
                                        class="grid max-w-48 min-w-0 flex-1 overflow-hidden text-left text-sm leading-tight opacity-100 transition-[max-width,opacity] duration-150 ease-out group-data-[collapsible=icon]:max-w-0 group-data-[collapsible=icon]:opacity-0"
                                    >
                                        <span class="truncate font-semibold">
                                            {{
                                                currentWorkspace?.name ??
                                                $t('sidebar.select_workspace')
                                            }}
                                        </span>
                                    </div>
                                    <span
                                        v-if="
                                            state === 'collapsed' &&
                                            unreadNotifications > 0
                                        "
                                        data-testid="sidebar-workspace-unread-badge"
                                        class="absolute -top-1.5 -right-1.5 inline-flex size-[18px] shrink-0 items-center justify-center rounded-full border-2 border-foreground bg-rose-100 text-[9px] leading-none font-bold text-rose-700 shadow-2xs"
                                    >
                                        {{ unreadNotificationsLabel }}
                                    </span>
                                    <span
                                        class="ml-auto grid w-4 shrink-0 place-items-center overflow-hidden opacity-100 transition-[width,margin,opacity] duration-150 ease-out group-data-[collapsible=icon]:ml-0 group-data-[collapsible=icon]:w-0 group-data-[collapsible=icon]:opacity-0"
                                    >
                                        <component
                                            :is="
                                                isMobile
                                                    ? IconSelector
                                                    : IconChevronRight
                                            "
                                            class="size-4 shrink-0"
                                        />
                                    </span>
                                </SidebarMenuButton>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                class="max-h-[calc(100dvh-1rem)] w-(--reka-dropdown-menu-trigger-width) min-w-64 overflow-y-auto overscroll-contain"
                                align="start"
                                :side="isMobile ? 'bottom' : 'right'"
                                :side-offset="
                                    isMobile
                                        ? 4
                                        : state === 'collapsed'
                                          ? 27
                                          : 8
                                "
                            >
                                <WorkspaceMenuContent
                                    :user="user"
                                    :current-workspace="currentWorkspace"
                                    :workspaces="workspaces"
                                    :can-create-workspace="canCreateWorkspace"
                                />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <div
            v-if="currentWorkspace && canCreatePost"
            class="flex w-full shrink-0 justify-center px-3 py-1.5"
        >
            <Link
                :href="createPost.url()"
                :class="[
                    'block shrink-0 transition-[width] duration-200 ease-in-out',
                    state === 'collapsed' ? 'w-10' : 'w-full',
                ]"
                :title="$t('sidebar.create_post')"
            >
                <Button
                    data-testid="sidebar-create-post-button"
                    :class="[
                        'group/create-post w-full overflow-hidden rounded-xl transition-[padding,gap,background-color,box-shadow] duration-200 ease-in-out',
                        state === 'collapsed'
                            ? 'gap-0 px-0! shadow-2xs hover:shadow-xs'
                            : '',
                    ]"
                >
                    <IconPlus
                        class="size-4 transition-transform duration-200 group-hover/create-post:rotate-90 motion-reduce:transform-none"
                        stroke-width="2.5"
                    />
                    <span
                        :class="[
                            'overflow-hidden transition-[max-width,opacity] duration-150 ease-out',
                            state === 'collapsed'
                                ? 'max-w-0 opacity-0'
                                : 'max-w-40 opacity-100',
                        ]"
                    >
                        {{ $t('sidebar.create_post') }}
                    </span>
                </Button>
            </Link>
        </div>

        <SidebarContent
            class="gap-1 px-1 pb-2 group-data-[collapsible=icon]:items-center"
        >
            <NavMain v-if="currentWorkspace" :items="mainNavItems" />
            <NavMain
                v-if="currentWorkspace"
                :items="postsNavItems"
                :label="$t('sidebar.groups.posts')"
            />
            <NavMain
                v-if="currentWorkspace && workspaceNavItems.length"
                :items="workspaceNavItems"
                :label="$t('sidebar.groups.workspace')"
            />

            <div class="mt-auto">
                <NavSupport
                    v-if="currentWorkspace"
                    :items="bottomNavItems"
                    :label="$t('sidebar.groups.others')"
                />
            </div>
        </SidebarContent>
        <SidebarFooter class="gap-2 p-3 pt-1">
            <SidebarOnboarding v-if="currentWorkspace" />
        </SidebarFooter>
    </Sidebar>
</template>

<style scoped>
.sidebar-ear-paper {
    transform-origin: left center;
    transition: transform 200ms cubic-bezier(0.4, 0, 0.2, 1);
    transform-style: preserve-3d;
    will-change: transform;
}

.sidebar-ear-paper--collapsed {
    transform: rotateY(0deg);
}

.sidebar-ear-paper--expanded {
    transform: rotateY(180deg);
}

.sidebar-ear-face {
    backface-visibility: hidden;
    pointer-events: none;
    transform-origin: left center;
    transform-style: preserve-3d;
    transition:
        transform 240ms cubic-bezier(0.22, 1, 0.36, 1),
        filter 220ms ease-out;
    will-change: transform, filter;
}

.sidebar-ear-face--back {
    transform: translateX(100%) rotateY(180deg);
}

.sidebar-ear-sheen {
    opacity: 0;
    transition: opacity 180ms ease-out;
}

.sidebar-ear-fold-line {
    opacity: 0.25;
    transition: opacity 180ms ease-out;
}

@media (hover: hover) and (pointer: fine) {
    .sidebar-ear-paper--collapsed:not(:disabled):hover
        .sidebar-ear-face--front {
        transform: translateZ(2px) rotateY(-15deg) skewY(-0.7deg);
        filter: brightness(1.025) drop-shadow(2px 1px 0 rgb(58 36 68 / 20%));
    }

    .sidebar-ear-paper--expanded:not(:disabled):hover .sidebar-ear-face--back {
        transform: translateX(100%) translateZ(2px) rotateY(195deg)
            skewY(0.7deg);
        filter: brightness(1.025) drop-shadow(-2px 1px 0 rgb(58 36 68 / 20%));
    }

    .sidebar-ear-paper:not(:disabled):hover .sidebar-ear-sheen {
        opacity: 0.28;
    }

    .sidebar-ear-paper:not(:disabled):hover .sidebar-ear-fold-line {
        opacity: 0.42;
    }
}

.sidebar-ear-paper--transitioning .sidebar-ear-sheen {
    animation: aither-ear-fold-sheen 200ms ease-in-out both;
}

.sidebar-ear-paper--transitioning .sidebar-ear-fold-line {
    animation: aither-ear-fold-crease 200ms ease-in-out both;
}

@keyframes aither-ear-fold-sheen {
    0%,
    100% {
        opacity: 0;
    }

    48%,
    52% {
        opacity: 0.58;
    }
}

@keyframes aither-ear-fold-crease {
    0%,
    100% {
        opacity: 0.25;
    }

    50% {
        opacity: 0.58;
    }
}

@media (prefers-reduced-motion: reduce) {
    .sidebar-ear-paper {
        transition: none;
    }

    .sidebar-ear-face {
        transition: none;
    }

    .sidebar-ear-sheen,
    .sidebar-ear-fold-line {
        transition: none;
    }

    .sidebar-ear-paper--collapsed:hover .sidebar-ear-face--front {
        transform: none;
        filter: none;
    }

    .sidebar-ear-paper--expanded:hover .sidebar-ear-face--back {
        transform: translateX(100%) rotateY(180deg);
        filter: none;
    }

    .sidebar-ear-paper--transitioning .sidebar-ear-sheen,
    .sidebar-ear-paper--transitioning .sidebar-ear-fold-line {
        animation: none;
    }
}
</style>
