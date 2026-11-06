<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import UsersTab from '@/components/settings/UsersTab.vue';
import { useWorkspaceAbilities } from '@/composables/useWorkspaceAbilities';
import { useWorkspaceSettingsTabs } from '@/composables/useWorkspaceSettingsTabs';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{
    workspace: Workspace;
    owner: Member;
    members: Member[];
    invites: Invite[];
    roles: Role[];
    editorSeatsUsed: number;
    editorLimit: number;
    editorLimitReached: boolean;
}>();

const tabs = useWorkspaceSettingsTabs();

const { canManageTeam } = useWorkspaceAbilities();
const inviteOpen = ref(false);

const openInviteDialog = (): void => {
    inviteOpen.value = true;
};
</script>

<template>
    <Head :title="$t('settings.members.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="members"
        >
            <UsersTab
                :members="members"
                :invitations="invites"
                :roles="roles"
                :editor-seats-used="editorSeatsUsed"
                :editor-limit="editorLimit"
                :editor-limit-reached="editorLimitReached"
            />
        </SettingsPageShell>
    </AppLayout>
</template>
