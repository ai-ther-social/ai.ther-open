<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    icon?: Component;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex flex-1 flex-col items-center justify-center gap-4 overflow-hidden rounded-2xl border-2 border-dashed border-foreground/25 bg-card p-6 text-center sm:p-12"
    >
        <div class="relative">
            <span
                class="absolute -top-2 -right-3 size-3 rotate-12 bg-primary [clip-path:polygon(50%_0%,61%_38%,100%_50%,61%_62%,50%_100%,39%_62%,0%_50%,39%_38%)]"
                aria-hidden="true"
            />
            <div
                class="inline-flex size-16 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground bg-candy-sky shadow-2xs"
            >
                <component
                    :is="icon"
                    class="size-8 text-foreground"
                    stroke-width="1.75"
                />
            </div>
        </div>
        <div class="w-full max-w-2xl min-w-0 space-y-1 px-1">
            <h3
                class="text-lg break-words text-foreground sm:text-xl"
                style="font-family: var(--font-display)"
            >
                {{ title }}
            </h3>
            <p class="text-sm leading-relaxed break-words text-foreground/60">
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.action" class="mt-2">
            <slot name="action" />
        </div>
    </div>
</template>
