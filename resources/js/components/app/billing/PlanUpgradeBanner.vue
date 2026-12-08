<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowUpRight, IconCrown } from '@tabler/icons-vue';

import { Button } from '@/components/ui/button';

withDefaults(
    defineProps<{
        badgeLabel: string;
        title: string;
        description: string;
        ctaLabel: string;
        upgradeUrl: string;
    }>(),
    {},
);
</script>

<template>
    <section
        class="rounded-2xl border-2 border-brand-border bg-card p-6 shadow-sm"
        data-testid="plan-upgrade-banner"
    >
        <div
            class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex min-w-0 flex-col gap-2">
                <div class="flex items-center">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-brand-border bg-candy-butter px-2.5 py-0.5 text-xs font-semibold text-foreground"
                        data-testid="plan-upgrade-badge"
                    >
                        <IconCrown class="size-3.5 shrink-0" />
                        <span>{{ badgeLabel }}</span>
                    </span>
                </div>

                <h2
                    class="font-heading text-lg leading-snug font-semibold text-foreground"
                >
                    {{ title }}
                </h2>

                <p class="max-w-xl text-sm leading-relaxed text-muted-foreground">
                    {{ description }}
                </p>
            </div>

            <Button
                as-child
                size="lg"
                class="min-h-11 shrink-0 sm:self-center"
                data-testid="plan-upgrade-cta"
            >
                <Link :href="upgradeUrl">
                    <span>{{ ctaLabel }}</span>
                    <IconArrowUpRight class="size-4 shrink-0" />
                </Link>
            </Button>
        </div>
    </section>
</template>
