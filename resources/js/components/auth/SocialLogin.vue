<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import Github from '@thesvg/vue/github';
import Google from '@thesvg/vue/google';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import { useGuestLocale } from '@/composables/useGuestLocale';
import { detectPreferences } from '@/lib/detectPreferences';
import { redirect as githubRedirect } from '@/routes/auth/github';
import { redirect as googleRedirect } from '@/routes/auth/google';

const props = withDefaults(
    defineProps<{
        mode: 'login' | 'signup';
        hideDivider?: boolean;
        invite?: string | null;
        plan?: string | null;
        interval?: 'monthly' | 'yearly' | null;
    }>(),
    { hideDivider: false },
);

const page = usePage();
const googleEnabled = computed(() => Boolean(page.props.googleAuthEnabled));
const githubEnabled = computed(() => Boolean(page.props.githubAuthEnabled));
const hasSocial = computed(() => googleEnabled.value || githubEnabled.value);

const detected = detectPreferences();
const { signupLocale } = useGuestLocale();

const query = computed(() => {
    const params: Record<string, string> = {
        locale: signupLocale.value,
        timezone: detected.timezone,
        week_starts_on: detected.week_starts_on,
    };
    if (detected.time_format) params.time_format = detected.time_format;
    if (props.invite) params.invite = props.invite;
    if (props.plan) params.plan = props.plan;
    if (props.plan && props.interval) params.interval = props.interval;
    return params;
});

const googleUrl = computed(() => googleRedirect.url({ query: query.value }));
const githubUrl = computed(() => githubRedirect.url({ query: query.value }));
</script>

<template>
    <template v-if="hasSocial">
        <div class="flex flex-col gap-2">
            <Button
                v-if="googleEnabled"
                variant="outline"
                class="w-full"
                as="a"
                :href="googleUrl"
                data-testid="social-login-google"
            >
                <img
                    src="/images/social/google.svg"
                    alt="Google"
                    class="size-4"
                />
                {{
                    mode === 'login'
                        ? $t('auth.google_login')
                        : $t('auth.google_signup')
                }}
            </Button>

            <Button
                v-if="githubEnabled"
                variant="outline"
                class="w-full"
                as="a"
                :href="githubUrl"
                data-testid="social-login-github"
            >
                <img
                    src="/images/social/github.svg"
                    alt="GitHub"
                    class="size-4 dark:invert"
                />
                {{
                    mode === 'login'
                        ? $t('auth.github_login')
                        : $t('auth.github_signup')
                }}
            </Button>
        </div>

        <div
            v-if="!hideDivider"
            class="flex items-center gap-3 text-sm text-muted-foreground"
        >
            <span
                class="relative z-10 bg-background px-2 text-muted-foreground"
                >{{ $t('auth.or_continue_with') }}</span
            >
        </div>
    </template>
</template>
