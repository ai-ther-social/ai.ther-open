<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import AitherBrandLink from '@/components/AitherBrandLink.vue';

interface Props {
    title?: string;
}

defineProps<Props>();
</script>

<template>
    <Head :title="title" />

    <div class="min-h-dvh bg-secondary p-3 sm:p-6">
        <div
            class="mx-auto flex min-h-[calc(100dvh-1.5rem)] w-full max-w-3xl flex-col sm:min-h-[calc(100dvh-3rem)]"
        >
            <header class="flex h-14 shrink-0 items-center px-2 sm:h-16">
                <AitherBrandLink
                    image-class="text-[1.4rem] sm:text-[1.55rem]"
                />
            </header>

            <main
                class="my-auto w-full rounded-2xl border-2 border-foreground bg-card p-5 shadow-md sm:p-7"
            >
                <slot />
            </main>
        </div>
    </div>
</template>
