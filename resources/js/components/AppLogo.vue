<script setup lang="ts">
withDefaults(
    defineProps<{
        /** `full` is the mark and the "ai.ther" wordmark, `mark` the round mark alone. */
        variant?: 'full' | 'mark';
    }>(),
    { variant: 'full' },
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-[0.32em] font-logo leading-none font-bold tracking-[-0.01em] text-foreground"
        role="img"
        aria-label="ai.ther"
        data-testid="app-logo"
    >
        <img
            src="/favicon-gradient-20261007.png"
            alt=""
            aria-hidden="true"
            class="h-[1.15em] w-auto shrink-0"
        />
        <span v-if="variant === 'full'" aria-hidden="true">ai.ther</span>
    </span>
</template>
