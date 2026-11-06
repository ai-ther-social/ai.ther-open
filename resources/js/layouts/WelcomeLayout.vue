<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import AitherBrandLink from '@/components/AitherBrandLink.vue';
import AitherMessengerArtwork from '@/components/AitherMessengerArtwork.vue';import {
    connect as connectRoute,
    goals as goalsRoute,
    persona as personaRoute,
    referralSource as referralSourceRoute,
    software as softwareRoute,
} from '@/routes/app/welcome';

const maxWidthClass = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
    '2xl': 'max-w-2xl',
    '3xl': 'max-w-3xl',
    '4xl': 'max-w-4xl',
    '5xl': 'max-w-5xl',
    '6xl': 'max-w-6xl',
    '7xl': 'max-w-7xl',
} as const;

type MaxWidthSize = keyof typeof maxWidthClass;

const props = withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        step?: number;
        totalSteps?: number;
        size?: MaxWidthSize;
    }>(),
    {
        title: undefined,
        description: undefined,
        step: undefined,
        totalSteps: 5,
        size: 'xl',
    },
);

const stepRoutes = computed(() => [
    personaRoute(),
    goalsRoute(),
    softwareRoute(),
    referralSourceRoute(),
    connectRoute(),
]);

const canNavigateTo = (stepNumber: number): boolean =>
    props.step !== undefined && stepNumber < props.step;
</script>

<template>
    <div class="min-h-dvh bg-background p-3 sm:p-5 lg:p-6">
        <div
            class="mx-auto grid min-h-[calc(100dvh-1.5rem)] w-full max-w-[1480px] gap-4 lg:min-h-[calc(100dvh-3rem)] lg:grid-cols-[19rem_minmax(0,1fr)]"
        >
            <aside
                class="relative hidden overflow-hidden rounded-[2rem] border-2 border-foreground bg-candy-sky p-7 shadow-md lg:flex lg:flex-col"
            >
                <AitherBrandLink image-class="text-[1.7rem]" />

                <div class="my-auto py-10">
                    <AitherMessengerArtwork
                        :alt="$t('welcome.messenger_alt')"
                        eager
                        class="mb-8 w-full -rotate-2"
                    />
                    <h2
                        class="font-display text-3xl leading-[1.08] font-medium tracking-tight"
                    >
                        {{ $t('welcome.aside_title') }}
                        <span
                            class="font-editorial text-[1em] leading-[1.1] font-normal italic"
                        >
                            {{ $t('welcome.aside_emphasis') }}
                        </span>
                    </h2>
                    <p class="mt-4 text-sm leading-6 text-foreground/70">
                        {{ $t('welcome.aside_description') }}
                    </p>
                </div>

                <p class="text-xs leading-5 font-semibold text-foreground/60">
                    {{ $t('welcome.saved_progress') }}
                </p>
            </aside>

            <section
                class="flex min-w-0 flex-col rounded-[2rem] border-2 border-foreground bg-card shadow-md"
            >
                <header
                    class="flex min-h-16 items-center justify-between gap-4 border-b-2 border-foreground px-5 sm:px-7"
                >
                    <AitherBrandLink
                        class="lg:hidden"
                        image-class="text-[1.55rem]"
                    />
                    <div class="ms-auto">
                    </div>
                </header>

                <div
                    class="mx-auto flex w-full flex-1 flex-col justify-center px-5 py-8 sm:px-8 sm:py-10"
                    :class="maxWidthClass[size]"
                >
                    <div class="flex flex-col gap-8">
                        <div class="flex flex-col items-center gap-4">
                            <div
                                v-if="step !== undefined"
                                class="flex flex-col items-center gap-2"
                            >
                                <p
                                    class="text-xs font-bold text-muted-foreground"
                                >
                                    {{
                                        $t('welcome.step_count', {
                                            step,
                                            total: totalSteps,
                                        })
                                    }}
                                </p>
                                <nav
                                    class="flex items-center gap-2"
                                    :aria-label="$t('welcome.progress')"
                                >
                                    <template
                                        v-for="stepNumber in totalSteps"
                                        :key="stepNumber"
                                    >
                                        <Link
                                            v-if="canNavigateTo(stepNumber)"
                                            :href="stepRoutes[stepNumber - 1]"
                                            class="flex h-6 w-10 items-center"
                                            :aria-label="
                                                $t('welcome.go_to_step', {
                                                    step: String(stepNumber),
                                                })
                                            "
                                            :data-testid="`welcome-step-${stepNumber}`"
                                        >
                                            <span
                                                class="h-2 w-full rounded-full border border-foreground bg-primary transition-opacity hover:opacity-70 motion-reduce:transition-none"
                                            />
                                        </Link>
                                        <div
                                            v-else
                                            class="flex h-6 w-10 items-center"
                                            :data-testid="`welcome-step-${stepNumber}`"
                                            :aria-current="
                                                stepNumber === step
                                                    ? 'step'
                                                    : undefined
                                            "
                                            :aria-label="
                                                stepNumber === step
                                                    ? $t(
                                                          'welcome.step_current',
                                                          {
                                                              step: String(
                                                                  stepNumber,
                                                              ),
                                                          },
                                                      )
                                                    : undefined
                                            "
                                        >
                                            <span
                                                :class="[
                                                    'h-2 w-full rounded-full border border-foreground transition-colors',
                                                    stepNumber <= step
                                                        ? 'bg-primary'
                                                        : 'bg-muted',
                                                ]"
                                            />
                                        </div>
                                    </template>
                                </nav>
                            </div>

                            <div class="space-y-2 text-center">
                                <h1
                                    class="font-display text-3xl leading-tight font-medium tracking-tight sm:text-4xl"
                                >
                                    {{ title }}
                                </h1>
                                <p
                                    class="mx-auto max-w-2xl text-sm leading-6 text-muted-foreground sm:text-base"
                                >
                                    {{ description }}
                                </p>
                            </div>
                        </div>
                        <slot />

                        <div
                            v-if="$slots.actions"
                            class="mx-auto flex w-full max-w-sm flex-col items-center gap-3"
                            data-testid="welcome-actions"
                        >
                            <slot name="actions" />
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
