<script setup lang="ts">
import { Link } from '@inertiajs/vue3';


import { index as feedsIndex } from '@/routes/app/create/feeds';
import { index as ideasIndex } from '@/routes/app/create/ideas';
import { index as templatesIndex } from '@/routes/app/create/templates';
import type { CreateTab } from '@/types/app/idea';

defineProps<{
    active: CreateTab;
}>();

const tabs: { key: CreateTab; href: () => string }[] = [
    { key: 'ideas', href: () => ideasIndex.url() },
    { key: 'templates', href: () => templatesIndex.url() },
    { key: 'feeds', href: () => feedsIndex.url() },
];
</script>

<template>
    <div
        class="flex min-w-0 shrink-0 items-center justify-between gap-x-4 mx-4 md:mx-8 shadow-[inset_0_-1px_0_var(--color-border-strong)]"
    >
        <nav
            class="flex min-w-0 gap-4 overflow-x-auto"
            :aria-label="$t('create.title')"
            data-testid="create-tabs"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="tab.href()"
                :aria-current="active === tab.key ? 'page' : undefined"
                :data-testid="`create-tab-${tab.key}`"
                class="relative inline-flex h-[45px] shrink-0 items-center rounded-t-md px-3 text-sm transition-control after:absolute after:inset-x-0 after:bottom-0 after:h-[3px] after:rounded-t-full after:bg-primary-strong after:opacity-0 aria-[current=page]:after:opacity-100"
                :class="
                    active === tab.key
                        ? 'bg-primary-selected/70 font-semibold text-primary-text'
                        : 'font-medium text-muted-foreground hover:bg-muted/50 hover:text-foreground'
                "
            >
                {{ $t(`create.tabs.${tab.key}`) }}
            </Link>
        </nav>
        <div class="flex shrink-0 items-center gap-2 py-1">
            <slot name="filters" />
        </div>
    </div>
</template>
