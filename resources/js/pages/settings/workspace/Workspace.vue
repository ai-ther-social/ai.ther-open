<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import WorkspaceTab from '@/components/settings/WorkspaceTab.vue';
import { useWorkspaceSettingsTabs } from '@/composables/useWorkspaceSettingsTabs';
import AppLayout from '@/layouts/AppLayout.vue';

interface Workspace {
    id: string;
    name: string;
    has_logo: boolean;
    logo_url: string | null;
}

defineProps<{
    workspace: Workspace;
    isOnlyWorkspace: boolean;
    otherMemberCount: number;
}>();

const tabs = useWorkspaceSettingsTabs();
</script>

<template>
    <Head :title="$t('settings.workspace.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="workspace"
        >
            <WorkspaceTab
                :workspace="workspace"
                :is-only-workspace="isOnlyWorkspace"
                :other-member-count="otherMemberCount"
            />
        </SettingsPageShell>
    </AppLayout>
</template>
