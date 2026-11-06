<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import { IconExternalLink } from '@tabler/icons-vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import McpAdvancedClients from '@/components/mcp/McpAdvancedClients.vue';
import McpPrimarySetup from '@/components/mcp/McpPrimarySetup.vue';
import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import { Button } from '@/components/ui/button';
import { useWorkspaceSettingsTabs } from '@/composables/useWorkspaceSettingsTabs';
import date from '@/date';
import AppLayout from '@/layouts/AppLayout.vue';
import { mcpClients, otherMcpClient, type McpClient } from '@/lib/mcpClients';
import { docs } from '@/routes';
import { disconnect as mcpDisconnect } from '@/routes/app/mcp';
import { fireCelebration } from '@/utils/confetti';

interface ConnectedClient {
    client_id: string;
    name: string;
    can_disconnect: boolean;
    last_used_at: string | null;
}

const props = defineProps<{
    mcpUrl: string;
    connectedClients: ConnectedClient[];
}>();

const tabs = useWorkspaceSettingsTabs();
const deleteModal = ref<InstanceType<typeof ConfirmDeleteModal> | null>(null);

usePoll(1000, {
    only: ['connectedClients'],
});

const confirmDisconnect = (client: ConnectedClient, keyword: string): void => {
    deleteModal.value?.open({
        url: mcpDisconnect.url({ client: client.client_id }),
        confirmText: keyword,
    });
};

const connectableClients: McpClient[] = [...mcpClients, otherMcpClient];

const activeClient = ref<McpClient>(mcpClients[0]);
const dialogOpen = ref(false);

const connectWith = (client: McpClient): void => {
    activeClient.value = client;
    dialogOpen.value = true;
};

type McpTab = 'connected' | 'connect';

const tab = ref<McpTab>('connected');

const showConnectTab = (): void => {
    tab.value = 'connect';
};

const connectedCount = computed((): number => props.connectedClients.length);

let stopConfetti = (): void => {};

/**
 * The poll notices the new connection while the user is in the other browser
 * tab: close the steps, show it in the connected list and celebrate.
 */
const showNewConnection = (count: number, previous: number): void => {
    if (count > previous) {
        dialogOpen.value = false;
        tab.value = 'connected';
        stopConfetti();
        stopConfetti = fireCelebration();
    }
};

watch(connectedCount, showNewConnection);

onBeforeUnmount(() => {
    stopConfetti();
});
</script>

<template>
    <Head :title="$t('mcp.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="mcp"
        >
            <div class="flex w-full min-w-0 flex-col gap-10">
                <HeadingSmall
                    :title="$t('mcp.title')"
                    :description="$t('mcp.subtitle')"
                />

                <section class="space-y-6">
                    <McpPrimarySetup
                        :mcp-url="mcpUrl"
                        :copied-message="$t('mcp.copied')"
                    />
                    <McpAdvancedClients :mcp-url="mcpUrl" />
                </section>

                <section class="space-y-4">
                    <HeadingSmall
                        :title="$t('mcp.connected_title')"
                        :description="$t('mcp.connected_description')"
                    />

                    <div
                        v-if="connectedClients.length === 0"
                        class="rounded-xl border-2 border-dashed border-foreground/25 bg-card/40 px-4 py-6 text-center text-sm font-medium text-foreground/60"
                        data-testid="mcp-connected-empty"
                    >
                        {{ $t('mcp.connected_empty') }}
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="client in connectedClients"
                            :key="client.client_id"
                            class="flex items-center gap-4 rounded-xl border-2 border-foreground bg-card p-4 shadow-2xs"
                            :data-testid="`mcp-connected-client-${client.client_id}`"
                        >
                            <div
                                class="inline-flex size-10 flex-shrink-0 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-100 shadow-2xs"
                            >
                                <component
                                    :is="client.brand.logo"
                                    aria-hidden="true"
                                    :class="[
                                        'size-5 text-foreground',
                                        client.brand.logoClass,
                                    ]"
                                    :data-testid="`mcp-connected-logo-${client.brand.id}`"
                                />
                            </div>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div
                                    class="truncate text-sm font-bold text-foreground"
                                >
                                    {{ client.name }}
                                </div>
                                <div
                                    class="flex items-center gap-1.5 text-xs font-medium text-foreground/60"
                                >
                                    <span class="relative flex size-2">
                                        <span
                                            class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400/60"
                                        />
                                        <span
                                            class="relative inline-flex size-2 rounded-full bg-emerald-500"
                                        />
                                    </span>
                                    <span>
                                        {{ $t('mcp.last_used') }}:
                                        {{
                                            client.last_used_at
                                                ? date.diffForHumans(
                                                      client.last_used_at,
                                                  )
                                                : $t('mcp.never')
                                        }}
                                    </span>
                                </div>
                            </div>
                            <Button
                                v-if="client.can_disconnect"
                                variant="outline"
                                size="sm"
                                class="shrink-0"
                                @click="confirmDisconnect(client)"
                            >
                                {{ $t('mcp.disconnect') }}
                            </Button>
                        </div>
                    </div>
                </section>

                <section class="space-y-4">
                    <HeadingSmall
                        :title="$t('mcp.documentation_title')"
                        :description="$t('mcp.documentation_description')"
                    />
                    <Button
                        as="a"
                        variant="outline"
                        size="sm"
                        :href="docs.url({ query: { section: 'mcp-api' } })"
                    >
                        <IconExternalLink class="size-4" />
                        {{ $t('mcp.view_docs') }}
                    </Button>
                </section>
            </div>
        </SettingsPageShell>

        <ConfirmDeleteModal
            ref="deleteModal"
            method="delete"
            :title="$t('mcp.disconnect_title')"
            :description="$t('mcp.disconnect_confirm')"
            :action="$t('mcp.disconnect')"
        />
    </AppLayout>
</template>
