<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import SettingsTabsNav from '@/components/settings/SettingsTabsNav.vue';

interface Tab {
    label: string;
    href: string;
    name: string;
}

defineProps<{
    title: string;
    description?: string;
    tabs: Tab[];
    active: string;
}>();
</script>

<template>
    <div
        class="flex w-full max-w-5xl flex-col gap-5 px-3 py-4 sm:px-6 sm:py-8"
        data-testid="settings-page-shell"
    >
        <section
            class="relative isolate overflow-hidden rounded-[1.75rem] border-2 border-foreground bg-candy-blush px-5 py-6 shadow-md sm:px-8 sm:py-8"
        >
            <span
                aria-hidden="true"
                class="absolute -top-10 right-20 -z-10 size-28 rounded-full border-2 border-foreground/20 bg-candy-butter/75"
            />
            <span
                aria-hidden="true"
                class="absolute -right-7 -bottom-12 -z-10 size-28 -rotate-12 border-2 border-foreground/20 bg-candy-lavender/70"
            />
            <span
                aria-hidden="true"
                class="absolute right-8 bottom-5 -z-10 hidden h-10 w-24 rotate-6 border-2 border-foreground/15 bg-card/50 sm:block"
            />

            <PageHeader :title="title" :description="description" />
        </section>

        <SettingsTabsNav :tabs="tabs" :active="active" />

        <section
            class="min-w-0 rounded-[1.5rem] border-2 border-foreground bg-card p-4 shadow-sm sm:p-7 lg:p-8"
            data-testid="settings-page-content"
        >
            <slot />
        </section>
    </div>
</template>
