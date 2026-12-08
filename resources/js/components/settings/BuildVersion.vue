<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import date from '@/date';
import { filled } from '@/lib/helpers';

type Translate = (key: string, replacements: Record<string, string>) => string;

const DEFAULT_REPOSITORY_URL = 'https://github.com/ai-ther-social/ai.ther-open';

const page = usePage();
const hasCommit = filled(__BUILD_COMMIT__);
const commitsUrl = computed(() => {
    const base = (page.props.sourceUrl ?? DEFAULT_REPOSITORY_URL).replace(
        /\/+$/,
        '',
    );

    return `${base}/commits/main`;
});

const version = (): string => {
    const builtAt = date.formatBuildDate(__BUILD_DATE__);

    if (hasCommit) {
        return `${builtAt} (${__BUILD_COMMIT__.slice(0, 7)})`;
    }

    return builtAt;
};

const label = (translate: Translate): string =>
    translate('settings.sidebar.version', { version: version() });
</script>

<template>
    <a
        v-if="hasCommit"
        :href="commitsUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="-mx-1 mt-auto pointer-fine:cursor-alias rounded-md px-2 py-1.5 text-center text-[11px] whitespace-nowrap text-muted-foreground tabular-nums transition-colors hover:bg-sidebar-accent hover:text-sidebar-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-hidden group-data-[collapsible=icon]:hidden"
        data-testid="settings-build-info"
    >
        {{ label($t) }}
    </a>
    <span
        v-else
        class="-mx-1 mt-auto px-2 py-1.5 text-center text-[11px] whitespace-nowrap text-muted-foreground tabular-nums group-data-[collapsible=icon]:hidden"
        data-testid="settings-build-info"
    >
        {{ label($t) }}
    </span>
</template>
