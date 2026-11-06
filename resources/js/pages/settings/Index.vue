<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    IconBuildingCommunity,
    IconChevronRight,
    IconCreditCard,
    IconUser,
} from '@tabler/icons-vue';
import { computed } from 'vue';

import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit as accountEdit } from '@/routes/app/account';
import { edit as profileEdit } from '@/routes/app/profile';
import { settings as workspaceSettings } from '@/routes/app/workspace';

interface Permissions {
    canManageProfile: boolean;
    canManageWorkspace: boolean;
    canManageAccount: boolean;
}

const props = defineProps<{
    permissions: Permissions;
}>();

const cardCount = computed(
    () =>
        [
            props.permissions.canManageProfile,
            props.permissions.canManageWorkspace,
            props.permissions.canManageAccount,
        ].filter(Boolean).length,
);

// Keep the grid sized to the cards the current role can actually see; a fixed
// three-column grid left a whole empty column for workspace admins who are not
// the account owner.
const gridClass = computed(() => {
    if (cardCount.value >= 3) {
        return 'md:grid-cols-2 lg:grid-cols-3';
    }

    if (cardCount.value === 2) {
        return 'sm:grid-cols-2';
    }

    return '';
});
</script>

<template>
    <Head :title="$t('settings.hub.title')" />

    <AppLayout>
        <div class="w-full max-w-4xl space-y-8 px-4 py-8">
            <PageHeader
                :title="$t('settings.hub.title')"
                :description="$t('settings.hub.description')"
            />

            <div class="grid grid-cols-1 gap-4" :class="gridClass">
                <Link
                    v-if="permissions.canManageProfile"
                    :href="profileEdit().url"
                    class="group flex flex-col gap-4 rounded-2xl border-2 border-foreground bg-card p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between">
                        <div
                            class="inline-flex size-12 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-200 shadow-2xs transition-transform group-hover:rotate-0"
                        >
                            <IconUser
                                class="size-6 text-foreground"
                                stroke-width="2"
                            />
                        </div>
                        <IconChevronRight
                            class="size-5 text-foreground/40 transition-transform group-hover:translate-x-0.5 group-hover:text-foreground"
                        />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-foreground">
                            {{ $t('settings.hub.profile.title') }}
                        </h2>
                        <p class="mt-1 text-sm text-foreground/70">
                            {{ $t('settings.hub.profile.description') }}
                        </p>
                    </div>
                </Link>

                <Link
                    v-if="permissions.canManageWorkspace"
                    :href="workspaceSettings().url"
                    class="group flex flex-col gap-4 rounded-2xl border-2 border-foreground bg-card p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between">
                        <div
                            class="inline-flex size-12 rotate-1 items-center justify-center rounded-2xl border-2 border-foreground bg-amber-200 shadow-2xs transition-transform group-hover:rotate-0"
                        >
                            <IconBuildingCommunity
                                class="size-6 text-foreground"
                                stroke-width="2"
                            />
                        </div>
                        <IconChevronRight
                            class="size-5 text-foreground/40 transition-transform group-hover:translate-x-0.5 group-hover:text-foreground"
                        />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-foreground">
                            {{ $t('settings.hub.workspace.title') }}
                        </h2>
                        <p class="mt-1 text-sm text-foreground/70">
                            {{ $t('settings.hub.workspace.description') }}
                        </p>
                    </div>
                </Link>

                <Link
                    v-if="permissions.canManageAccount"
                    :href="accountEdit().url"
                    class="group flex flex-col gap-4 rounded-2xl border-2 border-foreground bg-card p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between">
                        <div
                            class="inline-flex size-12 -rotate-1 items-center justify-center rounded-2xl border-2 border-foreground bg-emerald-200 shadow-2xs transition-transform group-hover:rotate-0"
                        >
                            <IconCreditCard
                                class="size-6 text-foreground"
                                stroke-width="2"
                            />
                        </div>
                        <IconChevronRight
                            class="size-5 text-foreground/40 transition-transform group-hover:translate-x-0.5 group-hover:text-foreground"
                        />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-foreground">
                            {{ $t('settings.hub.account.title') }}
                        </h2>
                        <p class="mt-1 text-sm text-foreground/70">
                            {{ $t('settings.hub.account.description') }}
                        </p>
                    </div>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
