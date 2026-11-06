<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { home as appHome } from '@/routes/app';
import { login } from '@/routes';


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

const page = usePage();
const destination = computed(() =>
    page.props.auth.user ? appHome() : login(),
);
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
                class="h-[2.3em] w-auto shrink-0"
            />
            <span
                class="font-display leading-none font-bold tracking-[-0.045em]"
                >ai.ther</span
            >
        </span>
    </Link>
</template>
