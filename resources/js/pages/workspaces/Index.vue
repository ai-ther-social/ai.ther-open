<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';

import PlanUpgradeBadge from '@/components/billing/PlanUpgradeBadge.vue';
import { Avatar } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePlanUpgrade } from '@/composables/usePlanUpgrade';
import { useWorkspaceRole } from '@/composables/useWorkspaceRole';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { home } from '@/routes/app';
import {
    create as createWorkspace,
    switchMethod,
} from '@/routes/app/workspaces';

interface Workspace {
    id: string;
    name: string;
    logo_url: string | null;
    social_accounts_count: number;
    posts_count: number;
}

interface Props {
    workspaces: Workspace[];
    currentWorkspaceId: string | null;
}

defineProps<Props>();

const { canCreateWorkspace } = useWorkspaceRole();
const { workspaceLimitReached } = usePlanUpgrade();

const switchToWorkspace = (workspace: Workspace) => {
    router.post(
        switchMethod.url(workspace.id),
        {},
        {
            preserveState: false,
        },
    );
};
</script>

<template>
    <Head :title="$t('workspaces.title')" />

    <AuthLayout
        :title="$t('workspaces.select_title')"
        :description="$t('workspaces.select_description')"
    >
        <div class="space-y-3">
            <div
                v-for="workspace in workspaces"
                :key="workspace.id"
                data-testid="workspace-option"
                class="grid min-w-0 cursor-pointer grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-2 rounded-xl border-2 border-foreground bg-card p-4 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md sm:grid-cols-[auto_minmax(0,1fr)_auto]"
                :class="
                    workspace.id === currentWorkspaceId ? 'bg-violet-100' : ''
                "
                @click="switchToWorkspace(workspace)"
            >
                <Avatar
                    :src="workspace.logo_url"
                    :name="workspace.name"
                    class="size-10 shrink-0 rounded-lg border-2 border-foreground"
                    fallback-class="bg-muted text-muted-foreground"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ workspace.name }}</p>
                    <p
                        class="text-xs leading-relaxed break-words text-muted-foreground"
                    >
                        {{
                            trans('workspaces.connections', {
                                count: String(workspace.social_accounts_count),
                            })
                        }}
                        ·
                        {{
                            trans('workspaces.posts', {
                                count: String(workspace.posts_count),
                            })
                        }}
                    </p>
                </div>
                <Badge
                    v-if="workspace.id === currentWorkspaceId"
                    variant="secondary"
                    class="col-span-2 max-w-full justify-self-start text-center whitespace-normal sm:col-span-1 sm:justify-self-end"
                >
                    {{ $t('workspaces.current') }}
                </Badge>

                <Button
                    v-if="currentWorkspaceId"
                    as-child
                    variant="outline"
                    class="w-full bg-card"
                >
                    <Link :href="home.url()" data-testid="workspaces-back">
                        {{ $t('common.back') }}
                    </Link>
                </Button>
            </div>
        </div>

        <Link
            v-if="canCreateWorkspace && !workspaceLimitReached"
            :href="createWorkspace.url()"
        >
            <Button variant="outline" class="w-full">
                {{ $t('workspaces.create.submit') }}
            </Button>
        </Link>
        <div
            v-else-if="canCreateWorkspace"
            data-testid="workspace-upgrade-option"
            class="flex min-w-0 flex-col items-stretch gap-2 rounded-xl border-2 border-dashed border-foreground/30 bg-muted/40 p-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <span
                class="min-w-0 text-center text-sm leading-relaxed font-semibold break-words text-foreground/65 sm:text-left"
            >
                {{ $t('workspaces.create.submit') }}
            </span>
            <PlanUpgradeBadge class="w-full min-w-0 sm:w-auto" />
        </div>
    </AuthLayout>
</template>
