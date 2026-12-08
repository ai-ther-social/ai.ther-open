<script setup lang="ts">
withDefaults(
    defineProps<{
        /** `full` is the mark and the "ai.ther" wordmark, `mark` the symbol alone. */
        variant?: 'full' | 'mark';
    }>(),
    { variant: 'full' },
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-[0.18em] font-logo leading-none font-bold tracking-[-0.045em] text-foreground"
        role="img"
        aria-label="ai.ther"
        data-testid="app-logo"
    >
        <img
            src="/favicon-gradient-20261007.png"
            alt=""
            aria-hidden="true"
            class="shrink-0"
            :class="variant === 'full' ? 'h-[1.62em] w-auto' : 'h-[1.15em] w-auto'"
        />
        <span v-if="variant === 'full'" aria-hidden="true">ai.ther</span>
    </span>
</template>
