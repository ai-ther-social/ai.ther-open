<script setup lang="ts">
withDefaults(
    defineProps<{
        image: string;
        alt: string;
        title: string;
        description: string;
        accentClass?: string;
    }>(),
    {
        accentClass: 'bg-candy-sky',
    },
);
</script>

<template>
    <header class="flex min-w-0 items-center gap-4">
        <span
            class="inline-flex size-14 shrink-0 -rotate-2 items-center justify-center rounded-2xl border-2 border-foreground shadow-2xs"
            :class="accentClass"
        >
            <img :src="image" :alt="alt" class="size-9 rounded-lg" />
        </span>
        <div class="min-w-0">
            <h1
                class="font-display text-2xl leading-tight font-medium tracking-[-0.025em] text-foreground sm:text-3xl"
            >
                {{ title }}
            </h1>
            <p class="mt-1 text-sm leading-6 text-muted-foreground">
                {{ description }}
            </p>
        </div>
    </header>
</template>
