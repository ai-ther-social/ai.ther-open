<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    IconCalendar,
    IconCircleCheck,
    IconClock,
    IconHash,
    IconPhoto,
    IconUsers,
    IconVideo,
} from '@tabler/icons-vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

import AppLogo from '@/components/app/AppLogo.vue';
import LanguageSelect from '@/components/app/LanguageSelect.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useGuestLocale } from '@/composables/app/useGuestLocale';
import { activeLocale } from '@/language';
import { AUTH_SLIDE_KEYS, authSlidesFor } from '@/lib/authSlides';
import type { Auth } from '@/types';

const widthClass = {
    sm: 'max-w-[360px]',
    md: 'max-w-xl',
} as const;

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        status?: string;
        panel?: boolean;
        width?: keyof typeof widthClass;
    }>(),
    {
        title: undefined,
        description: undefined,
        status: undefined,
        panel: false,
        width: 'sm',
    },
);

const page = usePage();

const isGuest = computed(() => !(page.props.auth as Auth).user);
const { locale, languages } = useGuestLocale();

const slideMeta = {
    calendar: { icon: IconCalendar, tone: 'bg-candy-lavender' },
    scheduling: { icon: IconClock, tone: 'bg-candy-butter' },
    media: { icon: IconPhoto, tone: 'bg-candy-sky' },
    video: { icon: IconVideo, tone: 'bg-candy-mint' },
    team: { icon: IconUsers, tone: 'bg-candy-blush' },
    signatures: { icon: IconHash, tone: 'bg-candy-peach' },
} as const;

const slides = computed(() => {
    const copy = authSlidesFor(activeLocale.value);

    return AUTH_SLIDE_KEYS.map((key, index) => ({
        icon: slideMeta[key].icon,
        tone: slideMeta[key].tone,
        number: String(index + 1).padStart(2, '0'),
        ...copy[key],
    }));
});

const reducedMotionQuery =
    typeof window !== 'undefined'
        ? window.matchMedia('(prefers-reduced-motion: reduce)')
        : null;
const reducedMotion = ref(reducedMotionQuery?.matches ?? false);

const activeIndex = ref(0);
const isPaused = ref(false);
let intervalId: ReturnType<typeof setInterval> | null = null;

const activeSlide = computed(() => slides.value[activeIndex.value]);

const stopInterval = () => {
    if (intervalId) {
        clearInterval(intervalId);
        intervalId = null;
    }
};

const startInterval = () => {
    stopInterval();

    if (reducedMotion.value) {
        return;
    }

    intervalId = setInterval(() => {
        if (!isPaused.value) {
            activeIndex.value = (activeIndex.value + 1) % slides.value.length;
        }
    }, 4000);
};

const goTo = (index: number) => {
    activeIndex.value = index;
    startInterval();
};

const onMotionPreferenceChange = (event: MediaQueryListEvent) => {
    reducedMotion.value = event.matches;
    startInterval();
};

onMounted(() => {
    reducedMotionQuery?.addEventListener('change', onMotionPreferenceChange);
    startInterval();
});

onBeforeUnmount(() => {
    reducedMotionQuery?.removeEventListener('change', onMotionPreferenceChange);
    stopInterval();
});

const platforms = [
    { name: 'Instagram', icon: '/images/accounts/instagram.png' },
    { name: 'Facebook', icon: '/images/accounts/facebook.png' },
    { name: 'LinkedIn', icon: '/images/accounts/linkedin.png' },
    { name: 'TikTok', icon: '/images/accounts/tiktok.png' },
    { name: 'X', icon: '/images/accounts/x.png' },
    { name: 'Pinterest', icon: '/images/accounts/pinterest.png' },
    { name: 'Threads', icon: '/images/accounts/threads.png' },
    { name: 'YouTube', icon: '/images/accounts/youtube.png' },
    { name: 'Telegram', icon: '/images/accounts/telegram.png' },
];
</script>

<template>
    <div
        :class="[
            'grid min-h-svh grid-cols-1 bg-muted',
            panel ? 'lg:grid-cols-2' : '',
        ]"
    >
        <div
            class="flex min-h-svh min-w-0 flex-col items-center gap-2 px-4 py-3 sm:px-8 sm:py-4"
        >
            <div v-if="isGuest" class="flex w-full justify-end">
                <LanguageSelect
                    v-model="locale"
                    :languages="languages"
                    :label="$t('settings.preferences.language.heading')"
                    testid="language-picker"
                    trigger-class="bg-card"
                />
            </div>

            <div
                :class="[
                    'my-auto flex w-full flex-col gap-4',
                    widthClass[width],
                ]"
                data-testid="auth-content"
            >
                <div class="flex flex-col items-center gap-2 text-center">
                    <AppLogo
                        variant="mark"
                        class="text-[38px]"
                        data-testid="auth-logo"
                    />
                    <div
                        v-if="title || description"
                        class="flex flex-col gap-1"
                    >
                        <h1
                            v-if="title"
                            class="font-heading text-2xl font-semibold tracking-tight text-balance text-foreground"
                            data-testid="auth-title"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="text-sm text-balance text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                    </div>
                </div>

                <Alert
                    v-if="status"
                    class="[&>svg]:text-success-text"
                    data-testid="auth-status"
                >
                    <IconCircleCheck />
                    <AlertDescription>{{ status }}</AlertDescription>
                </Alert>

                <slot />
            </div>

            <div
                v-if="$slots.footer"
                class="w-full max-w-sm pt-1"
                data-testid="auth-footer"
            >
                <slot name="footer" />
            </div>
        </div>

        <div
            v-if="panel"
            data-testid="auth-slides"
            class="relative hidden overflow-hidden border-l-2 border-brand-border bg-accent lg:sticky lg:top-0 lg:block lg:h-svh lg:self-start"
            @mouseenter="isPaused = true"
            @mouseleave="isPaused = false"
            @focusin="isPaused = true"
            @focusout="isPaused = false"
        >
            <div
                class="relative flex h-full flex-col items-center justify-center px-12 xl:px-16"
            >
                <!-- Feature showcase card -->
                <div class="relative h-[264px] w-full max-w-md">
                    <template v-for="(slide, index) in slides" :key="index">
                        <Transition
                            :css="!reducedMotion"
                            enter-active-class="transition-all duration-500 ease-out"
                            leave-active-class="transition-all duration-500 ease-out"
                            enter-from-class="opacity-0 translate-y-4"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 -translate-y-4"
                        >
                            <div
                                v-if="activeIndex === index"
                                class="absolute inset-0 flex items-center justify-center"
                            >
                                <div
                                    class="w-full overflow-hidden rounded-xl border-2 border-brand-border bg-card shadow-lg"
                                >
                                    <!-- Plate header -->
                                    <div
                                        class="flex items-center justify-between gap-3 border-b-2 border-brand-border bg-muted px-4 py-2.5"
                                    >
                                        <span
                                            class="truncate text-[11px] font-bold tracking-[0.2em] text-muted-foreground uppercase"
                                        >
                                            ai.ther
                                        </span>
                                        <span
                                            class="font-mono text-xs font-medium text-muted-foreground"
                                            aria-hidden="true"
                                        >
                                            {{ slide.number }} /
                                            {{
                                                String(slides.length).padStart(
                                                    2,
                                                    '0',
                                                )
                                            }}
                                        </span>
                                    </div>

                                    <!-- Feature visual -->
                                    <div
                                        class="flex items-center justify-center bg-card py-8"
                                    >
                                        <div
                                            :class="[
                                                'flex size-20 items-center justify-center rounded-xl border-2 border-brand-border shadow-xs',
                                                slide.tone,
                                            ]"
                                        >
                                            <component
                                                :is="slide.icon"
                                                class="size-10 text-foreground"
                                            />
                                        </div>
                                    </div>

                                    <!-- Platform strip -->
                                    <div
                                        class="flex flex-wrap justify-center gap-1.5 border-t-2 border-brand-border/15 bg-card px-4 py-3"
                                    >
                                        <img
                                            v-for="platform in platforms"
                                            :key="platform.name"
                                            :src="platform.icon"
                                            :alt="platform.name"
                                            class="size-7 rounded-full border-2 border-brand-border bg-card p-0.5 shadow-2xs"
                                        />
                                    </div>
                                </div>
                            </div>
                        </Transition>
                    </template>
                </div>

                <!-- Text content -->
                <div class="mt-8 w-full max-w-md text-center">
                    <div class="relative h-[100px]">
                        <TransitionGroup
                            :css="!reducedMotion"
                            enter-active-class="transition-all duration-400 ease-out"
                            leave-active-class="transition-all duration-300 ease-in"
                            enter-from-class="opacity-0 translate-y-2"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <div
                                :key="activeIndex"
                                class="absolute inset-x-0 top-0"
                            >
                                <h3
                                    class="font-heading text-xl font-semibold tracking-tight text-foreground"
                                >
                                    {{ activeSlide.title }}
                                </h3>
                                <p
                                    class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-muted-foreground"
                                >
                                    {{ activeSlide.description }}
                                </p>
                            </div>
                        </TransitionGroup>
                    </div>

                    <!-- Dots -->
                    <div class="flex items-center justify-center gap-2">
                        <button
                            v-for="(slide, index) in slides"
                            :key="index"
                            type="button"
                            :aria-label="slide.title"
                            :aria-current="
                                activeIndex === index ? 'true' : undefined
                            "
                            class="group relative flex h-5 cursor-pointer items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            @click="goTo(index)"
                        >
                            <span
                                class="block h-1.5 rounded-full border border-brand-border transition-all duration-300"
                                :class="
                                    activeIndex === index
                                        ? 'w-6 bg-foreground'
                                        : 'w-1.5 bg-card group-hover:bg-foreground/30'
                                "
                            />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
