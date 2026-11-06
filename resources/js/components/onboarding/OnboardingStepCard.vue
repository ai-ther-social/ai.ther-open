<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue';
import type { FunctionalComponent } from 'vue';

import { Badge } from '@/components/ui/badge';

defineProps<{
    done: boolean;
    step: number;
    title: string;
    description: string;
    accentClass: string;
    icon: FunctionalComponent;
    skipped?: boolean;
}>();
</script>

<template>
    <section
        class="min-w-0 overflow-hidden rounded-[1.75rem] border-2 border-foreground bg-card shadow-md"
    >
        <header
            :class="[
                'relative isolate flex flex-col items-start justify-between gap-4 overflow-hidden border-b-2 border-foreground px-4 py-5 sm:flex-row sm:px-7 sm:py-6',
                skipped ? 'bg-muted' : done ? 'bg-candy-mint' : accentClass,
            ]"
        >
            <span
                aria-hidden="true"
                class="absolute -top-12 right-12 -z-10 size-28 rounded-full border-2 border-foreground/15 bg-card/25"
            />
            <span
                aria-hidden="true"
                class="absolute -right-5 -bottom-7 -z-10 size-20 -rotate-12 border-2 border-foreground/15 bg-card/20"
            />

            <div class="flex min-w-0 flex-1 items-start gap-3 sm:gap-4">
                <span
                    :class="[
                        'relative inline-flex size-12 shrink-0 -rotate-2 items-center justify-center rounded-xl border-2 border-foreground text-sm font-bold shadow-2xs',
                        done ? 'bg-card' : 'bg-background',
                    ]"
                >
                    <IconCheck
                        v-if="done && !skipped"
                        class="size-5"
                        stroke-width="3"
                    />
                    <component
                        :is="icon"
                        v-else
                        class="size-5"
                        stroke-width="2.5"
                    />
                    <span
                        class="absolute -right-2 -bottom-2 inline-flex size-5 items-center justify-center rounded-full border-2 border-foreground bg-card text-[10px] leading-none font-black shadow-2xs"
                    >
                        {{ step }}
                    </span>
                </span>
                <div class="min-w-0">
                    <h2
                        class="font-display text-xl leading-tight font-semibold tracking-tight sm:text-2xl"
                    >
                        {{ title }}
                    </h2>
                    <p
                        class="mt-1 max-w-2xl text-sm leading-6 text-foreground/70"
                    >
                        {{ description }}
                    </p>
                </div>
            </div>
            <Badge
                class="ml-15 shrink-0 sm:ml-0"
                :variant="done && !skipped ? 'success' : 'outline'"
            >
                {{
                    skipped
                        ? $t('onboarding.status.skipped')
                        : done
                          ? $t('onboarding.status.complete')
                          : $t('onboarding.status.todo')
                }}
            </Badge>
        </header>

        <div class="p-4 sm:p-7">
            <slot />
        </div>
    </section>
</template>
