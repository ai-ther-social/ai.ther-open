<script setup lang="ts">
import { IconSparkles } from '@tabler/icons-vue';

defineProps<{
    title: string;
    description?: string;
    total?: number;
}>();
</script>

<template>
    <header
        data-testid="page-header"
        class="flex min-w-0 items-start gap-3 sm:gap-4"
    >
        <span
            class="inline-flex size-9 shrink-0 -rotate-2 items-center justify-center rounded-xl border-2 border-foreground bg-candy-butter shadow-2xs sm:size-10"
            aria-hidden="true"
        >
            <IconSparkles
                class="size-4 text-primary sm:size-5"
                stroke-width="2.2"
            />
        </span>
        <div class="min-w-0 space-y-1">
            <h1
                class="font-display text-2xl leading-tight font-semibold tracking-[-0.025em] text-foreground sm:text-4xl"
            >
                {{ title }}
                <span
                    v-if="total != null && total > 0"
                    class="text-foreground/40"
                    >({{ total }})</span
                >
            </h1>
            <p
                v-if="description"
                class="max-w-3xl text-sm leading-6 text-foreground/70"
            >
                {{ description }}
            </p>
        </div>
    </header>
</template>
