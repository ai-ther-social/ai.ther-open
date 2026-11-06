<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    IconArrowRight,
    IconCheck,
    IconCopy,
    IconPencil,
    IconPlugConnected,
    IconShare3,
    IconSparkles,
} from '@tabler/icons-vue';
import type { FunctionalComponent } from 'vue';
import { computed, ref, watch } from 'vue';

import NetworkConnectGrid, {
    type AvailablePlatform,
    type ConnectedAccount,
} from '@/components/accounts/NetworkConnectGrid.vue';
import AitherMessengerArtwork from '@/components/AitherMessengerArtwork.vue';
import McpPrimarySetup from '@/components/mcp/McpPrimarySetup.vue';
import OnboardingStepCard from '@/components/onboarding/OnboardingStepCard.vue';
import { Button } from '@/components/ui/button';
import { useOnboardingLiveReload } from '@/composables/useOnboardingLiveReload';
import AppLayout from '@/layouts/AppLayout.vue';
import { copyToClipboard } from '@/lib/utils';
import { calendar } from '@/routes/app';
import { complete } from '@/routes/app/onboarding';
import { skip as skipMcpRoute } from '@/routes/app/onboarding/mcp';
import { create as createPost } from '@/routes/app/posts';
import { SocialAccountStatus } from '@/types/social-account-status';

interface OnboardingStatus {
    mcp_connected: boolean;
    social_connected: boolean;
    first_post_created: boolean;
    skipped_steps: string[];
    all_complete: boolean;
    show_progress: boolean;
    completed_at: string | null;
    dismissed_at: string | null;
}

type StepId = 'mcp' | 'social' | 'first_post';

interface JourneyStep {
    id: StepId;
    statusKey: 'mcp_connected' | 'social_connected' | 'first_post_created';
    titleKey: string;
    accentClass: string;
    icon: FunctionalComponent;
}

const props = defineProps<{
    status: OnboardingStatus;
    canSkipSteps: boolean;
    canManageAccounts: boolean;
    canCreatePost: boolean;
    mcpUrl: string;
    platforms: AvailablePlatform[];
    accounts: ConnectedAccount[];
}>();

const page = usePage();
const firstName = computed(() => page.props.auth.user.first_name);
const skipMcpForm = useForm({});
const completeForm = useForm({});
const reloadOnly = ['status', 'accounts', 'onboardingProgress'];
let completeAttempts = 0;
const maxCompleteAttempts = 3;

const steps: JourneyStep[] = [
    {
        id: 'mcp',
        statusKey: 'mcp_connected',
        titleKey: 'onboarding.mcp.title',
        accentClass: 'bg-candy-lavender',
        icon: IconPlugConnected,
    },
    {
        id: 'social',
        statusKey: 'social_connected',
        titleKey: 'onboarding.social.title',
        accentClass: 'bg-candy-sky',
        icon: IconShare3,
    },
    {
        id: 'first_post',
        statusKey: 'first_post_created',
        titleKey: 'onboarding.first_post.title',
        accentClass: 'bg-candy-butter',
        icon: IconPencil,
    },
];

const isStepSkipped = (step: StepId): boolean =>
    props.status.skipped_steps.includes(step);

const isStepDone = (step: JourneyStep): boolean =>
    props.status[step.statusKey] || isStepSkipped(step.id);

const firstIncompleteStep = computed<StepId | null>(
    () => steps.find((step) => !isStepDone(step))?.id ?? null,
);

const activeStep = ref<StepId>(firstIncompleteStep.value ?? 'first_post');
const completedSteps = computed(
    () => steps.filter((step) => isStepDone(step)).length,
);
const progressPercent = computed(() =>
    Math.round((completedSteps.value / steps.length) * 100),
);
const showReady = computed(
    () => props.status.all_complete || props.status.completed_at !== null,
);

const socialConnectedElsewhere = computed(
    () =>
        props.status.social_connected &&
        !props.accounts.some(
            (account) => account.status === SocialAccountStatus.Connected,
        ),
);

useOnboardingLiveReload({
    only: reloadOnly,
    enabled: () => !props.status.completed_at && !props.status.dismissed_at,
});

const stampCompletionIfReady = (): void => {
    if (
        !props.status.all_complete ||
        props.status.completed_at ||
        completeForm.processing ||
        !props.canSkipSteps ||
        completeAttempts >= maxCompleteAttempts
    ) {
        return;
    }

    completeAttempts += 1;

    completeForm.submit(complete(), {
        preserveScroll: true,
        onError: () => {
            window.setTimeout(() => stampCompletionIfReady(), 1000);
        },
    });
};

watch(
    () => [props.status.all_complete, props.status.completed_at] as const,
    () => stampCompletionIfReady(),
    { immediate: true },
);

watch(firstIncompleteStep, (nextStep, previousStep) => {
    if (!nextStep || activeStep.value !== previousStep) {
        return;
    }

    activeStep.value = nextStep;
});
</script>

<template>
    <Head :title="$t('onboarding.title')" />

    <AppLayout>
        <main
            class="flex w-full flex-1 flex-col gap-5 px-4 py-5 sm:px-6 sm:py-8"
        >
            <section
                class="relative overflow-hidden rounded-[1.75rem] border-2 border-foreground bg-candy-sky shadow-md"
                data-testid="onboarding-welcome"
            >
                <div
                    class="grid min-h-56 items-center gap-4 px-6 py-7 sm:px-9 lg:grid-cols-[minmax(0,1fr)_17rem] lg:px-12"
                >
                    <div class="relative max-w-3xl">
                        <div
                            class="mb-4 inline-flex items-center gap-2 rounded-full border-2 border-foreground bg-card px-3 py-1.5 text-xs font-bold shadow-2xs"
                        >
                            <IconSparkles class="size-4 text-primary" />
                            {{
                                $t('onboarding.progress', {
                                    completed: completedSteps.toString(),
                                    total: steps.length.toString(),
                                })
                            }}
                        </div>

                        <h1
                            class="max-w-3xl font-display text-3xl leading-[1.08] font-medium tracking-tight text-foreground sm:text-4xl lg:text-5xl"
                        >
                            {{ $t('onboarding.welcome', { name: firstName }) }}
                            <span
                                class="font-editorial text-[1em] leading-[1.1] font-normal italic"
                            >
                                {{ $t('onboarding.welcome_emphasis') }}
                            </span>
                        </h1>
                        <p
                            class="mt-4 max-w-2xl text-sm leading-6 text-foreground/75 sm:text-base"
                        >
                            {{ $t('onboarding.description') }}
                        </p>
                    </div>

                    <AitherMessengerArtwork
                        :alt="$t('onboarding.messenger_alt')"
                        eager
                        class="pointer-events-none relative z-10 mx-auto hidden w-full max-w-64 -rotate-2 lg:block"
                    />
                </div>
            </section>

            <section
                v-if="showReady"
                class="grid items-center gap-8 rounded-[1.75rem] border-2 border-foreground bg-candy-mint p-7 shadow-md sm:p-10 lg:grid-cols-[minmax(0,1fr)_18rem]"
                data-testid="onboarding-ready"
            >
                <div class="max-w-2xl">
                    <span
                        class="inline-flex size-12 items-center justify-center rounded-2xl border-2 border-foreground bg-card shadow-2xs"
                    >
                        <IconCheck class="size-6" stroke-width="3" />
                    </span>
                    <h2
                        class="mt-5 font-display text-3xl leading-tight font-medium tracking-tight sm:text-4xl"
                    >
                        {{ $t('onboarding.ready.title') }}
                    </h2>
                    <p class="mt-3 text-base leading-7 text-foreground/75">
                        {{ $t('onboarding.ready.description') }}
                    </p>
                    <Button as-child size="lg" class="mt-7">
                        <Link
                            :href="calendar.url()"
                            data-testid="onboarding-open-calendar"
                        >
                            {{ $t('onboarding.ready.action') }}
                            <IconArrowRight class="size-4" />
                        </Link>
                    </Button>
                </div>

                <AitherMessengerArtwork
                    :alt="$t('onboarding.messenger_alt')"
                    class="pointer-events-none mx-auto w-full max-w-64 rotate-2"
                />
            </section>

            <div
                v-else
                class="grid min-w-0 gap-5 lg:grid-cols-[19rem_minmax(0,1fr)] lg:items-start"
            >
                <nav
                    class="relative isolate overflow-hidden rounded-[1.5rem] border-2 border-foreground bg-card p-4 shadow-md lg:sticky lg:top-5"
                    :aria-label="$t('onboarding.steps_label')"
                    data-testid="onboarding-journey"
                >
                    <span
                        aria-hidden="true"
                        class="absolute -top-5 -right-5 -z-10 size-20 rotate-12 border-2 border-foreground bg-candy-blush/70"
                    />
                    <span
                        aria-hidden="true"
                        class="absolute top-10 -right-7 -z-10 size-14 rounded-full border-2 border-foreground bg-candy-butter/70"
                    />

                    <div class="relative">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="inline-flex size-10 shrink-0 -rotate-2 items-center justify-center rounded-xl border-2 border-foreground bg-candy-butter shadow-2xs"
                                >
                                    <IconSparkles
                                        class="size-5 text-primary"
                                        stroke-width="2.5"
                                    />
                                </span>
                                <div class="min-w-0">
                                    <p
                                        class="font-display text-base leading-tight font-semibold tracking-tight"
                                    >
                                        {{ $t('onboarding.journey_label') }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-[10px] leading-tight font-bold tracking-[0.12em] text-foreground/55 uppercase"
                                    >
                                        {{ $t('onboarding.saved_progress') }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-full border-2 border-foreground bg-card px-2.5 py-1 text-xs font-black tabular-nums shadow-2xs"
                            >
                                {{ completedSteps }}/{{ steps.length }}
                            </span>
                        </div>
                        <div
                            class="mt-4 h-2.5 overflow-hidden rounded-full border-2 border-foreground bg-muted"
                            role="progressbar"
                            :aria-label="$t('onboarding.progress_label')"
                            :aria-valuenow="completedSteps"
                            aria-valuemin="0"
                            :aria-valuemax="steps.length"
                        >
                            <div
                                class="h-full bg-primary transition-[width] duration-300 motion-reduce:transition-none"
                                :style="{ width: `${progressPercent}%` }"
                            />
                        </div>
                    </div>

                    <div class="relative mt-4 grid gap-3">
                        <div
                            v-for="(step, index) in steps"
                            :key="step.id"
                            class="relative"
                        >
                            <button
                                type="button"
                                :aria-current="
                                    activeStep === step.id ? 'step' : undefined
                                "
                                :data-testid="`onboarding-step-${step.id}`"
                                :class="[
                                    'group relative z-10 flex min-h-16 w-full min-w-0 items-center gap-3 rounded-[1.15rem] border-2 p-2.5 text-left transition-[background-color,border-color,transform,box-shadow] active:translate-y-px motion-reduce:transition-none',
                                    activeStep === step.id
                                        ? `${isStepDone(step) ? 'bg-candy-mint' : step.accentClass} border-foreground shadow-2xs`
                                        : 'border-foreground/20 bg-background hover:border-foreground/55 hover:bg-muted/50',
                                ]"
                                @click="activeStep = step.id"
                            >
                                <span
                                    :class="[
                                        'inline-flex size-11 shrink-0 items-center justify-center rounded-xl border-2 border-foreground shadow-2xs transition-transform group-hover:-rotate-2',
                                        isStepDone(step)
                                            ? 'bg-candy-mint'
                                            : 'bg-card',
                                    ]"
                                >
                                    <IconCheck
                                        v-if="isStepDone(step)"
                                        class="size-5"
                                        stroke-width="3"
                                    />
                                    <component
                                        :is="step.icon"
                                        v-else
                                        class="size-5"
                                        stroke-width="2.25"
                                    />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block text-[10px] leading-none font-black tracking-[0.1em] text-foreground/55 uppercase"
                                    >
                                        {{
                                            $t('onboarding.step_counter', {
                                                current: (index + 1).toString(),
                                                total: steps.length.toString(),
                                            })
                                        }}
                                    </span>
                                    <span
                                        class="mt-1 block text-sm leading-snug font-bold"
                                    >
                                        {{ $t(step.titleKey) }}
                                    </span>
                                    <span
                                        class="mt-1 block text-[11px] leading-none font-semibold text-foreground/60"
                                    >
                                        {{
                                            isStepSkipped(step.id)
                                                ? $t(
                                                      'onboarding.status.skipped',
                                                  )
                                                : isStepDone(step)
                                                  ? $t(
                                                        'onboarding.status.complete',
                                                    )
                                                  : $t('onboarding.status.todo')
                                        }}
                                    </span>
                                </span>
                                <IconArrowRight
                                    v-if="activeStep === step.id"
                                    class="size-4 shrink-0"
                                    stroke-width="2.5"
                                />
                            </button>
                            <span
                                v-if="index < steps.length - 1"
                                aria-hidden="true"
                                class="absolute top-full left-[2rem] z-0 h-3 border-l-2 border-dashed border-primary/55"
                            />
                        </div>
                    </div>
                </nav>

                <div class="min-w-0">
                    <OnboardingStepCard
                        v-if="activeStep === 'mcp'"
                        :done="status.mcp_connected || isStepSkipped('mcp')"
                        :skipped="isStepSkipped('mcp') && !status.mcp_connected"
                        :step="1"
                        :title="$t('onboarding.mcp.title')"
                        :description="$t('onboarding.mcp.description')"
                        :icon="IconPlugConnected"
                        accent-class="bg-candy-lavender"
                        data-testid="onboarding-mcp"
                    >
                        <p
                            class="mb-6 rounded-xl border-2 border-foreground bg-candy-mint px-4 py-3 text-sm leading-6 font-semibold shadow-2xs"
                        >
                            {{ $t('onboarding.mcp.recommended') }}
                        </p>

                        <McpPrimarySetup
                            :mcp-url="mcpUrl"
                            :copied-message="$t('onboarding.mcp.copied')"
                        />

                        <div
                            v-if="
                                canSkipSteps &&
                                !status.mcp_connected &&
                                !isStepSkipped('mcp')
                            "
                            class="mt-6 flex justify-end"
                        >
                            <button
                                type="button"
                                class="text-sm font-semibold text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline disabled:cursor-wait disabled:opacity-60"
                                :disabled="skipMcpForm.processing"
                                data-testid="onboarding-mcp-skip"
                                @click="skipMcpForm.submit(skipMcpRoute())"
                            >
                                {{ $t('onboarding.skip_step') }}
                            </button>
                        </div>
                    </OnboardingStepCard>

                    <OnboardingStepCard
                        v-else-if="activeStep === 'social'"
                        :done="status.social_connected"
                        :step="2"
                        :title="$t('onboarding.social.title')"
                        :description="$t('onboarding.social.description')"
                        :icon="IconShare3"
                        accent-class="bg-candy-sky"
                        data-testid="onboarding-social"
                    >
                        <p
                            v-if="socialConnectedElsewhere"
                            class="rounded-xl border-2 border-foreground bg-candy-mint p-4 text-sm leading-6 font-semibold shadow-2xs"
                            data-testid="onboarding-social-elsewhere"
                        >
                            {{ $t('onboarding.social.connected_elsewhere') }}
                        </p>
                        <NetworkConnectGrid
                            v-else-if="canManageAccounts"
                            :platforms="platforms"
                            :connected-accounts="accounts"
                            grid-class="grid-cols-2 sm:grid-cols-3"
                            data-testid="onboarding-social-controls"
                        />
                        <p
                            v-else
                            class="rounded-xl border-2 border-foreground bg-muted p-4 text-sm leading-6"
                        >
                            {{ $t('onboarding.social.restricted') }}
                        </p>
                    </OnboardingStepCard>

                    <OnboardingStepCard
                        v-else
                        :done="status.first_post_created"
                        :step="3"
                        :title="$t('onboarding.first_post.title')"
                        :description="$t('onboarding.first_post.description')"
                        :icon="IconPencil"
                        accent-class="bg-candy-butter"
                        data-testid="onboarding-first-post"
                    >
                        <div
                            class="rounded-2xl border-2 border-foreground bg-candy-butter/50 p-5 shadow-2xs"
                        >
                            <div class="flex items-center gap-2">
                                <IconSparkles class="size-4 text-primary" />
                                <p class="text-xs font-black tracking-wide">
                                    {{
                                        $t('onboarding.first_post.prompt_label')
                                    }}
                                </p>
                            </div>
                            <p
                                class="mt-3 text-sm leading-7 text-foreground sm:text-base"
                            >
                                {{ $t('onboarding.first_post.sample_prompt') }}
                            </p>
                        </div>

                        <div
                            class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center"
                        >
                            <Button
                                type="button"
                                data-testid="copy-sample-prompt"
                                @click="
                                    copyToClipboard(
                                        $t(
                                            'onboarding.first_post.sample_prompt',
                                        ),
                                        $t('onboarding.first_post.copied'),
                                    )
                                "
                            >
                                <IconCopy class="size-4" />
                                {{ $t('onboarding.first_post.copy_prompt') }}
                            </Button>
                            <span
                                v-if="canCreatePost"
                                class="text-center text-xs font-semibold text-muted-foreground"
                            >
                                {{ $t('onboarding.first_post.or') }}
                            </span>
                            <Button
                                v-if="canCreatePost"
                                as-child
                                variant="outline"
                            >
                                <Link
                                    :href="createPost.url()"
                                    data-testid="create-first-post"
                                >
                                    {{
                                        $t(
                                            'onboarding.first_post.create_button',
                                        )
                                    }}
                                </Link>
                            </Button>
                            <p v-else class="text-sm text-muted-foreground">
                                {{ $t('onboarding.first_post.restricted') }}
                            </p>
                        </div>
                    </OnboardingStepCard>
                </div>
            </div>
        </main>
    </AppLayout>
</template>
