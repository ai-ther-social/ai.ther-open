<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    status: number;
}>();

const status = computed(() => String(props.status));

const content = computed(() => {
    switch (status.value) {
        case '403':
            return {
                title: 'You can’t go in there',
                description:
                    'This page is reserved for another role or workspace. If you think this is a mistake, ask the workspace owner to update your access.',
                action: 'Back to ai.ther',
            };
        case '404':
            return {
                title: 'This page wandered off',
                description:
                    'The link may be outdated, or this page may have moved somewhere else.',
                action: 'Back to ai.ther',
            };
        case '503':
            return {
                title: 'A short pause',
                description:
                    'ai.ther is taking a moment to catch up. Try again in a little while.',
                action: 'Try again',
            };
        default:
            return {
                title: 'Something got tangled',
                description:
                    'We could not load this page. Try again, or head back to the ai.ther home.',
                action: 'Back to ai.ther',
            };
    }
});

const retry = () => {
    if (status.value === '503') {
        window.location.reload();
        return;
    }

    window.location.href = '/';
};

const goBack = () => window.history.back();
</script>

<template>
    <Head :title="`${status} · ai.ther`" />

    <main
        class="relative flex min-h-svh items-center justify-center overflow-hidden bg-background px-6 py-10 text-foreground"
    >
        <div
            class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-accent/70 blur-3xl"
        />
        <div
            class="pointer-events-none absolute -bottom-32 -left-20 size-80 rounded-full bg-muted blur-3xl"
        />

        <section class="relative w-full max-w-xl text-center">
            <a href="/" class="mb-12 inline-flex items-center gap-2" aria-label="ai.ther">
                <img src="/favicon-gradient-20261007.png" alt="" class="size-9" />
                <span class="font-display text-2xl font-bold tracking-[-0.045em]">ai.ther</span>
            </a>

            <div class="mx-auto mb-8 flex size-28 items-center justify-center rounded-[2rem] border-2 border-foreground bg-card shadow-[6px_6px_0_var(--foreground)]">
                <span class="font-display text-5xl font-bold tracking-[-0.06em]">{{ status }}</span>
            </div>

            <p class="mb-3 text-xs font-bold tracking-[0.24em] text-muted-foreground uppercase">
                {{ status === '403' ? 'Access check' : 'ai.ther' }}
            </p>
            <h1 class="font-display text-4xl leading-tight tracking-[-0.045em] sm:text-5xl">
                {{ content.title }}
            </h1>
            <p class="mx-auto mt-5 max-w-md text-base leading-relaxed text-muted-foreground">
                {{ content.description }}
            </p>

            <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
                <button
                    v-if="status === '503'"
                    type="button"
                    class="inline-flex h-11 items-center justify-center rounded-lg border-2 border-foreground bg-foreground px-5 text-sm font-bold text-background transition-transform hover:-translate-y-0.5 active:translate-y-px"
                    @click="retry"
                >
                    {{ content.action }}
                </button>
                <Link
                    v-else
                    href="/"
                    class="inline-flex h-11 items-center justify-center rounded-lg border-2 border-foreground bg-foreground px-5 text-sm font-bold text-background transition-transform hover:-translate-y-0.5 active:translate-y-px"
                >
                    {{ content.action }}
                </Link>
                <button
                    type="button"
                    class="inline-flex h-11 items-center justify-center rounded-lg border-2 border-foreground bg-transparent px-5 text-sm font-bold transition-transform hover:-translate-y-0.5 active:translate-y-px"
                    @click="goBack"
                >
                    Go back
                </button>
            </div>
        </section>
    </main>
</template>
