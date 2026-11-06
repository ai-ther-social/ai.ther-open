<script setup lang="ts">
import { IconSparkles } from '@tabler/icons-vue';

withDefaults(
    defineProps<{
        alt: string;
        eager?: boolean;
    }>(),
    {
        eager: false,
    },
);
</script>

<template>
    <div class="relative isolate aspect-[334/188] select-none">
        <span
            class="absolute top-[8%] left-[5%] size-[34%] rounded-full border-2 border-foreground bg-candy-butter"
            aria-hidden="true"
        />
        <span
            class="absolute top-[14%] right-[3%] h-[62%] w-[37%] rotate-6 border-2 border-foreground bg-candy-lavender shadow-2xs"
            aria-hidden="true"
        />
        <span
            class="absolute right-[20%] bottom-[5%] size-[48%] rounded-full border-2 border-foreground bg-card"
            aria-hidden="true"
        />
        <svg
            class="absolute inset-x-[8%] bottom-[8%] z-0 h-[28%] w-[84%] text-primary"
            viewBox="0 0 260 54"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linecap="round"
            aria-hidden="true"
        >
            <path d="M4 38c35-31 63 24 99-3s63-24 91-3 43 9 62-13" />
        </svg>
        <IconSparkles
            class="absolute top-[7%] right-[12%] z-20 size-[12%] text-primary"
            stroke-width="2.25"
            aria-hidden="true"
        />
        <img
            src="/images/aither/angel-messenger.webp"
            :alt="alt"
            width="334"
            height="188"
            class="relative z-10 size-full object-contain"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
        />
    </div>
</template>
