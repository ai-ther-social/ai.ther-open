<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import {
    IconAffiliate,
    IconBuildingCommunity,
    IconCoins,
    IconFileText,
    IconSparkles,
    IconUsers,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import UsageMetricCard from '@/components/settings/UsageMetricCard.vue';
import { getPlatformLabel } from '@/composables/usePlatformLogo';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit as accountEdit } from '@/routes/app/account';
import { index as billingIndex } from '@/routes/app/billing';
import { index as usageIndex } from '@/routes/app/usage';

interface UsageData {
    workspaceCount: number;
    socialAccountCount: number;
    memberCount: number;
    creditsUsed: number;
    contentUsed: number;
    publicationCreditsUsed: number;
    workspaceLimit: number;
    editorSeatsUsed: number;
    editorLimit: number;
    monthlyContentLimit: number;
    monthlyCreditsLimit: number;
    monthlyPublicationCreditsLimit: number;
}

const props = defineProps<{
    usage: UsageData;
}>();

const page = usePage();

/**
 * The networks that bill credits come from the backend tariff table, so this
 * copy never has to be edited when another network starts charging.
 */
const publicationCreditsDescription = computed(() => {
    const remaining = Math.max(
        0,
        props.usage.monthlyPublicationCreditsLimit -
            props.usage.publicationCreditsUsed,
    );
    const networks = ((page.props.publicationCreditPlatforms as string[]) ?? [])
        .map((platform) => getPlatformLabel(platform))
        .join(', ');

    const count = String(remaining);

    return networks === ''
        ? trans('usage.publication_credit_remaining', { count })
        : trans('usage.publication_credit_remaining_networks', {
              count,
              networks,
          });
});

const tabs = computed(() => [
    {
        name: 'account',
        label: trans('settings.account.tabs.account'),
        href: accountEdit().url,
    },
    {
        name: 'usage',
        label: trans('settings.account.tabs.usage'),
        href: usageIndex().url,
    },
    {
        name: 'billing',
        label: trans('settings.account.tabs.billing'),
        href: billingIndex().url,
    },
]);
</script>

<template>
    <Head :title="$t('usage.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="usage"
        >
            <section class="space-y-12">
                <div class="space-y-6">
                    <HeadingSmall
                        :title="$t('usage.section_account')"
                        :description="$t('usage.section_account_description')"
                    />

                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <UsageMetricCard
                            :label="$t('usage.workspaces')"
                            :icon="IconBuildingCommunity"
                            :current="usage.workspaceCount"
                            :limit="usage.workspaceLimit"
                            show-upgrade
                            tone="violet"
                            rotate="-rotate-2"
                        />

                        <UsageMetricCard
                            :label="$t('usage.social_accounts')"
                            :icon="IconAffiliate"
                            :current="usage.socialAccountCount"
                            tone="amber"
                            rotate="rotate-1"
                        />

                        <UsageMetricCard
                            :label="$t('usage.editors_current_workspace')"
                            :icon="IconUsers"
                            :current="usage.editorSeatsUsed"
                            :limit="usage.editorLimit"
                            show-upgrade
                            tone="emerald"
                            rotate="-rotate-1"
                        />
                    </div>
                </div>

                <div class="space-y-6">
                    <HeadingSmall
                        :title="$t('usage.section_publishing')"
                        :description="
                            $t('usage.section_publishing_description')
                        "
                    />

                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <UsageMetricCard
                            :label="$t('usage.content')"
                            :icon="IconFileText"
                            :current="usage.contentUsed"
                            :limit="usage.monthlyContentLimit"
                            show-upgrade
                            tone="sky"
                            rotate="-rotate-1"
                        />

                        <UsageMetricCard
                            :label="$t('usage.publication_credits')"
                            :icon="IconCoins"
                            :current="usage.publicationCreditsUsed"
                            :limit="usage.monthlyPublicationCreditsLimit"
                            :description="publicationCreditsDescription"
                            show-upgrade
                            tone="amber"
                            rotate="rotate-1"
                        />
                    </div>
                </div>

                <div class="space-y-6">
                    <HeadingSmall
                        :title="$t('usage.section_ai')"
                        :description="$t('usage.section_ai_description')"
                    />

                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <UsageMetricCard
                            :label="$t('usage.ai_credits')"
                            :icon="IconSparkles"
                            :current="usage.creditsUsed"
                            :limit="usage.monthlyCreditsLimit"
                            show-upgrade
                            tone="fuchsia"
                            rotate="rotate-1"
                        />
                    </div>
                </div>
            </section>
        </SettingsPageShell>
    </AppLayout>
</template>
