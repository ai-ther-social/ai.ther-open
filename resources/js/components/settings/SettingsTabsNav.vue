<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconChevronRight } from '@tabler/icons-vue';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

interface Tab {
    label: string;
    href: string;
    name: string;
}

const props = defineProps<{
    tabs: Tab[];
    active: string;
}>();

const tabsViewport = ref<HTMLElement | null>(null);
const showScrollHint = ref(false);
let resizeObserver: ResizeObserver | null = null;

const tabsList = (): HTMLElement | null =>
    tabsViewport.value?.querySelector<HTMLElement>(
        '[data-testid="settings-tabs-list"]',
    ) ?? null;

const updateScrollHint = (): void => {
    const list = tabsList();

    if (!list) {
        showScrollHint.value = false;
        return;
    }

    showScrollHint.value =
        list.scrollWidth > list.clientWidth + 4 &&
        list.scrollLeft + list.clientWidth < list.scrollWidth - 4;
};

onMounted(() => {
    void nextTick(updateScrollHint);

    const list = tabsList();
    if (list) {
        resizeObserver = new ResizeObserver(updateScrollHint);
        resizeObserver.observe(list);
    }

    window.addEventListener('resize', updateScrollHint);
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
    window.removeEventListener('resize', updateScrollHint);
});

watch(
    () => props.tabs.length,
    () => void nextTick(updateScrollHint),
);
</script>

<template>
    <div
        class="relative isolate min-w-0 rounded-2xl border-2 border-foreground bg-candy-butter/45 p-2 shadow-2xs sm:p-2.5"
        data-testid="settings-tabs-shell"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 -z-10 overflow-hidden rounded-2xl"
        >
            <span
                class="absolute -top-5 -right-4 size-14 rotate-12 border-2 border-foreground/15 bg-candy-sky/70"
            />
        </div>
        <Tabs :model-value="active" class="min-w-0">
            <div ref="tabsViewport" class="relative min-w-0 pr-10 sm:pr-0">
                <TabsList
                    data-testid="settings-tabs-list"
                    class="w-full max-w-full touch-pan-x justify-start gap-1.5 overscroll-x-contain scroll-smooth py-0.5 motion-reduce:scroll-auto sm:flex"
                    @scroll="updateScrollHint"
                >
                    <TabsTrigger
                        v-for="tab in tabs"
                        :key="tab.name"
                        :value="tab.name"
                        as-child
                        class="h-9 min-w-max px-3 text-[0.8125rem] data-[state=active]:-rotate-1 data-[state=active]:bg-candy-butter data-[state=active]:shadow-2xs sm:min-w-0 sm:flex-1 sm:basis-0 sm:text-sm"
                    >
                        <Link
                            :href="tab.href"
                            :data-testid="`settings-tab-${tab.name}`"
                        >
                            {{ tab.label }}
                        </Link>
                    </TabsTrigger>
                </TabsList>
                <div
                    v-if="showScrollHint"
                    aria-hidden="true"
                    data-testid="settings-tabs-scroll-hint"
                    class="pointer-events-none absolute inset-y-0 right-0 z-10 flex w-10 items-center justify-end bg-gradient-to-l from-candy-butter via-candy-butter/80 to-transparent pr-1 sm:hidden"
                >
                    <IconChevronRight
                        class="size-4 text-foreground/60"
                        stroke-width="2.5"
                    />
                </div>
            </div>
        </Tabs>
    </div>
</template>
