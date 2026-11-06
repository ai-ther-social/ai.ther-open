<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import {
    invocations,
    metrics,
    settings,
    workflow,
} from '@/routes/app/automations';

const props = defineProps<{
    automationId: string;
    current: 'workflow' | 'invocations' | 'metrics' | 'settings';
}>();

const tabs = computed(() => [
    {
        key: 'workflow' as const,
        label: 'automations.nav.workflow',
        href: workflow.url(props.automationId),
    },
    {
        key: 'invocations' as const,
        label: 'automations.nav.invocations',
        href: invocations.url(props.automationId),
    },
    {
        key: 'metrics' as const,
        label: 'automations.nav.metrics',
        href: metrics.url(props.automationId),
    },
    {
        key: 'settings' as const,
        label: 'automations.nav.settings',
        href: settings.url(props.automationId),
    },
]);
</script>

<template>
    <nav
        class="flex [scrollbar-width:none] items-center gap-2 overflow-x-auto border-b-2 border-foreground bg-card px-3 py-2 lg:px-4 [&::-webkit-scrollbar]:hidden"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            :aria-current="tab.key === current ? 'page' : undefined"
            class="shrink-0 rounded-md border-2 px-3 py-1.5 text-sm font-bold whitespace-nowrap transition-[background-color,box-shadow,color]"
            :class="
                tab.key === current
                    ? 'border-foreground bg-candy-butter text-foreground shadow-2xs'
                    : 'border-transparent text-foreground/60 hover:bg-accent hover:text-foreground'
            "
        >
            {{ $t(tab.label) }}
        </Link>
    </nav>
</template>
