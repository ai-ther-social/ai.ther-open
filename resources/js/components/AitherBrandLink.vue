<script setup lang="ts">
import { Link } from '@inertiajs/vue3';



withDefaults(
    defineProps<{
        imageClass?: string;
        iconOnly?: boolean;
    }>(),
    {
        imageClass: 'text-[1.7rem]',
        iconOnly: false,
    },
);

const destination = marketingHome();
</script>

<template>
    <Link
        :href="destination"
        class="inline-flex shrink-0 self-center"
        aria-label="ai.ther"
    >
        <span
            v-if="iconOnly"
            :class="imageClass"
            class="inline-flex items-center"
        >
            <img
                src="/favicon-gradient-20261007.png"
                alt="ai.ther"
                class="h-full w-auto"
            />
        </span>
        <span
            v-else
            :class="imageClass"
            class="inline-flex items-center gap-[0.18em]"
        >
            <img
                src="/favicon-gradient-20261007.png"
                alt=""
                aria-hidden="true"
                class="h-[1.62em] w-auto shrink-0"
            />
            <span
                class="font-display leading-none font-bold tracking-[-0.045em]"
                >ai.ther</span
            >
        </span>
    </Link>
</template>
