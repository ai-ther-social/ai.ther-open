<script setup lang="ts">
import { IconAlertTriangle, IconRefresh } from '@tabler/icons-vue';
import { computed } from 'vue';

import type { ChannelAccount } from '@/types/app/channel';
import type { Repurpose } from '@/types/app/repurpose';
import { RepurposeHealth, type RepurposeHealthValue, RepurposeStatus } from '@/types/app/repurpose-status';
import { SocialAccountStatus } from '@/types/social-account-status';

const props = defineProps<{
    repurpose: Repurpose;
    accounts: ChannelAccount[];
}>();

const state = computed<RepurposeHealthValue | null>(() => {
    if (props.repurpose.status !== RepurposeStatus.Paused || props.repurpose.paused_reason === null) {
        return null;
    }

    if (!props.repurpose.source_social_account_id) {
        return RepurposeHealth.SourceMissing;
    }

    const source = props.accounts.find((account) => account.id === props.repurpose.source_social_account_id);

    if (!source || source.status !== SocialAccountStatus.Connected) {
        return RepurposeHealth.SourceUnusable;
    }

    const usable = props.repurpose.destinations.filter((destination) => {
        const account = props.accounts.find((item) => item.id === destination.social_account_id);

        return account !== undefined;
    });

    return usable.length === 0 ? RepurposeHealth.NoDestinations : RepurposeHealth.Ready;
});
</script>

<template>
    <div
        v-if="state"
        data-testid="repurpose-health-banner"
        :class="[
            'flex items-start gap-3 rounded-lg border-2 border-brand-border px-4 py-3 text-sm',
            state === RepurposeHealth.Ready
                ? 'bg-success-subtle text-success-text'
                : 'bg-warning-subtle text-warning-text',
        ]"
    >
        <component :is="state === RepurposeHealth.Ready ? IconRefresh : IconAlertTriangle" class="mt-0.5 size-4 shrink-0" />

        <p class="leading-relaxed">
            {{ $t(`repurposes.health.${state}`) }}
        </p>
    </div>
</template>
