<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

import AitherBrandLink from '@/components/AitherBrandLink.vue';
import dayjs from '@/dayjs';
import type { SharedData } from '@/types';

defineProps<{
    title?: string;
}>();

const currentYear = dayjs().year();
const page = usePage<SharedData>();
const sourceUrl = page.props.sourceUrl;
const licenseUrl = page.props.legal.license;
</script>

<template>
    <div class="min-h-svh bg-background">
        <header class="border-b">
            <div
                class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4"
            >
                <AitherBrandLink image-class="text-[1.55rem]" />
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-6 py-12">
            <h1 v-if="title" class="mb-8 text-3xl font-bold">{{ title }}</h1>
            <slot />
        </main>

        <footer class="mt-auto border-t">
            <div class="mx-auto max-w-5xl px-6 py-8">
                <p class="text-center text-sm text-muted-foreground">
                    &copy; {{ currentYear }} ai.ther.
                    <a
                        :href="sourceUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="underline underline-offset-4"
                    >
                        Source code (AGPL-3.0)
                    </a>
                    <span> · No warranty</span>
                    <span> · </span>
                    <a
                        :href="licenseUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="underline underline-offset-4"
                    >
                        License
                    </a>
                </p>
            </div>
        </footer>
    </div>
</template>
