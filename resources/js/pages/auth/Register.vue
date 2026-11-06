<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { IconEye, IconEyeOff, IconMail } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import LegalLinks from '@/components/auth/LegalLinks.vue';
import PasswordRequirements from '@/components/auth/PasswordRequirements.vue';
import type { PasswordRequirement } from '@/components/auth/PasswordRequirements.vue';
import SocialLogin from '@/components/auth/SocialLogin.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import AuthBase from '@/layouts/AuthLayout.vue';
import { login, logout } from '@/routes';
import { continueMethod as continueAccount } from '@/routes/account';
import { home as appHome } from '@/routes/app';
import { store } from '@/routes/register';

const props = defineProps<{
    email?: string | null;
    invite?: string | null;
    interval?: 'monthly' | 'yearly' | null;
    annualManualCheckout?: boolean;
    selectedPlan: {
        slug: string;
        name: string;
        monthly_price_cents: number;
        annual_price_cents: number | null;
        annual_available: boolean;
    };
}>();

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const showEmailForm = ref(false);

const page = usePage();

const queryInterval = new URL(page.url, 'http://localhost').searchParams.get(
    'interval',
);

const hasAnnualPrice = computed(
    () =>
        props.selectedPlan.annual_available === true &&
        typeof props.selectedPlan.annual_price_cents === 'number' &&
        props.selectedPlan.annual_price_cents > 0,
);

const interval = computed<'monthly' | 'yearly'>(() =>
    (props.interval ?? queryInterval) === 'yearly' && hasAnnualPrice.value
        ? 'yearly'
        : 'monthly',
);

const formatPrice = (cents: number): string =>
    new Intl.NumberFormat(page.props.locale as string, {
        style: 'currency',
        currency: 'BRL',
        maximumFractionDigits: 0,
    }).format(cents / 100);

// Token assinado pelo servidor: junto do honeypot abaixo, barra bots sem
// atrito para o usuário (veja App\Support\Security\BotGuard).
const botToken = computed(() => page.props.botToken ?? '');
const hasSocial = computed(
    () =>
        Boolean(page.props.googleAuthEnabled) ||
        Boolean(page.props.githubAuthEnabled),
);

// With no social providers the email form is the only way to sign up, so it
// stays visible; otherwise it is revealed by the "Sign up with email" toggle.
const emailFormVisible = computed(
    () => !hasSocial.value || showEmailForm.value,
);
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const logoutForRegistration = logout.form({
    query: {
        register: true,
        plan: props.selectedPlan.slug,
        interval: interval.value,
    },
});
const continueAsCurrentUser = continueAccount.form();
const selectedPlanPrice = computed(() =>
    formatPrice(
        interval.value === 'yearly'
            ? (props.selectedPlan.annual_price_cents ??
                  props.selectedPlan.monthly_price_cents)
            : props.selectedPlan.monthly_price_cents,
    ),
);
const selectedPlanPeriodKey = computed(() =>
    interval.value === 'yearly' ? 'auth.register.year' : 'auth.register.month',
);
// Mirror the pricing card tones so the same plan keeps its colour here.
const cardTone: Record<string, string> = {
    anjo: 'bg-[#f3e3a4]',
    querubim: 'bg-[#f1c7d8]',
    serafim: 'bg-[#c9bfe8]',
};
const planTone = computed(
    () => cardTone[props.selectedPlan.slug] ?? 'bg-candy-butter',
);

const acceptTermsSentence = computed(() =>
    trans('auth.register.accept_terms', {
        terms_url: page.props.legal.terms,
        privacy_url: page.props.legal.privacy,
    }),
);
</script>

<template>
    <AuthBase
        :title="
            isAuthenticated
                ? $t('auth.register.already_signed_in')
                : $t('auth.register.title')
        "
        :description="
            isAuthenticated
                ? $t('auth.register.already_signed_in_description')
                : $t('auth.register.description')
        "
    >
        <Head :title="$t('auth.register.page_title')" />

        <div class="flex flex-col gap-6">
            <Form
                v-if="isAuthenticated"
                v-bind="continueAsCurrentUser"
                class="flex flex-col gap-3"
            >
                <input type="hidden" name="plan" :value="selectedPlan.slug" />
                <input type="hidden" name="interval" :value="interval" />
                <Button type="submit" class="w-full">
                    {{
                        $t('auth.register.continue_as', {
                            name: page.props.auth.user?.name,
                            email: page.props.auth.user?.email,
                        })
                    }}
                </Button>
            </Form>

            <Form
                v-if="isAuthenticated"
                v-bind="logoutForRegistration"
                class="flex flex-col gap-3"
            >
                <Button type="submit" variant="outline" class="w-full">
                    {{ $t('auth.register.sign_out_and_register') }}
                </Button>
                <TextLink
                    :href="appHome()"
                    class="text-center underline underline-offset-4"
                >
                    {{ $t('auth.register.back_to_home') }}
                </TextLink>
            </Form>

            <template v-else>
                <div
                    v-if="!invite"
                    :class="[
                        'rounded-2xl border-2 border-foreground p-4 shadow-2xs',
                        planTone,
                    ]"
                    data-testid="register-selected-plan"
                    :data-plan-tone="selectedPlan.slug"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p
                                class="text-xs font-bold tracking-[0.14em] text-foreground/60 uppercase"
                            >
                                {{ $t('auth.register.selected_plan') }}
                            </p>
                            <p class="mt-1 font-display text-2xl leading-none">
                                {{ selectedPlan.name }}
                            </p>
                        </div>
                        <p class="shrink-0 text-right text-sm font-bold">
                            {{ selectedPlanPrice
                            }}<span class="font-normal text-foreground/60"
                                >/{{ $t(selectedPlanPeriodKey) }}</span
                            >
                        </p>
                    </div>
                    <div
                        class="mt-3 flex flex-col gap-2 border-t border-foreground/20 pt-3 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <p
                            class="max-w-xs text-xs leading-5 text-foreground/70"
                        >
                            {{
                                $t(
                                    props.annualManualCheckout &&
                                        interval === 'yearly'
                                        ? 'auth.register.annual_payment_disclosure'
                                        : 'auth.register.trial_disclosure',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div v-if="hasSocial" class="flex flex-col gap-2">
                    <SocialLogin
                        mode="signup"
                        hide-divider
                        :invite="invite"
                        :plan="selectedPlan.slug"
                        :interval="interval"
                    />

                    <Button
                        v-if="!showEmailForm"
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="showEmailForm = true"
                    >
                        <IconMail class="size-4" />
                        {{ $t('auth.register.signup_with_email') }}
                    </Button>
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password', 'password_confirmation']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-6"
                >
                    <input
                        type="text"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                        aria-hidden="true"
                        class="hidden"
                    />
                    <input type="hidden" name="bot_token" :value="botToken" />
                    <input
                        v-if="invite"
                        type="hidden"
                        name="invite"
                        :value="invite"
                    />
                    <input
                        v-if="!invite"
                        type="hidden"
                        name="plan"
                        :value="selectedPlan.slug"
                    />
                    <input
                        v-if="!invite"
                        type="hidden"
                        name="interval"
                        :value="interval"
                    />

                    <div
                        v-if="hasSocial && showEmailForm"
                        class="relative text-center text-sm after:absolute after:inset-0 after:top-1/2 after:z-0 after:flex after:items-center after:border-t after:border-border"
                    >
                        <span
                            class="relative z-10 bg-background px-2 text-muted-foreground"
                            >{{ $t('auth.or_continue_with_email') }}</span
                        >
                    </div>

                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="-translate-y-2 opacity-0"
                        enter-to-class="translate-y-0 opacity-100"
                    >
                        <div v-if="emailFormVisible" class="grid gap-6">
                            <div class="grid gap-2">
                                <Label for="name">{{
                                    $t('auth.register.name')
                                }}</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    autofocus
                                    :tabindex="1"
                                    autocomplete="name"
                                    name="name"
                                    :placeholder="
                                        $t('auth.register.name_placeholder')
                                    "
                                />
                                <InputError :message="errors.name" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="email">{{
                                    $t('auth.register.email')
                                }}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    :tabindex="2"
                                    autocomplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                    :default-value="email ?? ''"
                                    :readonly="Boolean(invite)"
                                    :aria-readonly="Boolean(invite)"
                                    :class="{
                                        'pointer-events-none opacity-60':
                                            invite,
                                    }"
                                />
                                <InputError :message="errors.email" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="password">{{
                                    $t('auth.register.password')
                                }}</Label>
                                <div class="relative">
                                    <Input
                                        id="password"
                                        :type="
                                            showPassword ? 'text' : 'password'
                                        "
                                        :tabindex="3"
                                        autocomplete="new-password"
                                        name="password"
                                        :placeholder="
                                            $t('auth.register.password')
                                        "
                                    />
                                    <div
                                        class="absolute inset-y-0 end-0 flex items-center pe-3"
                                    >
                                        <TooltipProvider>
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <button
                                                        type="button"
                                                        :tabindex="-1"
                                                        class="cursor-pointer text-muted-foreground hover:text-foreground"
                                                        @click="
                                                            showPassword =
                                                                !showPassword
                                                        "
                                                    >
                                                        <IconEyeOff
                                                            v-if="showPassword"
                                                            class="size-4"
                                                        />
                                                        <IconEye
                                                            v-else
                                                            class="size-4"
                                                        />
                                                    </button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>
                                                        {{
                                                            showPassword
                                                                ? $t(
                                                                      'auth.register.hide_password',
                                                                  )
                                                                : $t(
                                                                      'auth.register.show_password',
                                                                  )
                                                        }}
                                                    </p>
                                                </TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                    </div>
                                </div>
                                <InputError :message="errors.password" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="password_confirmation">{{
                                    $t('auth.register.confirm_password')
                                }}</Label>
                                <div class="relative">
                                    <Input
                                        id="password_confirmation"
                                        :type="
                                            showPasswordConfirmation
                                                ? 'text'
                                                : 'password'
                                        "
                                        :tabindex="4"
                                        autocomplete="new-password"
                                        name="password_confirmation"
                                        :placeholder="
                                            $t('auth.register.confirm_password')
                                        "
                                    />
                                    <div
                                        class="absolute inset-y-0 end-0 flex items-center pe-3"
                                    >
                                        <TooltipProvider>
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <button
                                                        type="button"
                                                        :tabindex="-1"
                                                        :aria-label="
                                                            showPasswordConfirmation
                                                                ? $t(
                                                                      'auth.register.hide_password',
                                                                  )
                                                                : $t(
                                                                      'auth.register.show_password',
                                                                  )
                                                        "
                                                        class="cursor-pointer text-muted-foreground hover:text-foreground"
                                                        @click="
                                                            showPasswordConfirmation =
                                                                !showPasswordConfirmation
                                                        "
                                                    >
                                                        <IconEyeOff
                                                            v-if="
                                                                showPasswordConfirmation
                                                            "
                                                            class="size-4"
                                                        />
                                                        <IconEye
                                                            v-else
                                                            class="size-4"
                                                        />
                                                    </button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>
                                                        {{
                                                            showPasswordConfirmation
                                                                ? $t(
                                                                      'auth.register.hide_password',
                                                                  )
                                                                : $t(
                                                                      'auth.register.show_password',
                                                                  )
                                                        }}
                                                    </p>
                                                </TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                    </div>
                                </div>
                                <InputError
                                    :message="errors.password_confirmation"
                                />
                            </div>

                            <div v-if="!invite" class="grid gap-2">
                                <label
                                    class="flex items-start gap-2.5 text-left text-xs leading-5 text-muted-foreground"
                                >
                                    <input
                                        type="checkbox"
                                        name="terms"
                                        value="1"
                                        class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-2 border-foreground accent-primary"
                                        data-testid="register-accept-terms"
                                    />
                                    <!-- eslint-disable-next-line vue/no-v-html -->
                                    <span
                                        class="min-w-0"
                                        @click.stop
                                        v-html="acceptTermsSentence"
                                    ></span>
                                </label>
                                <InputError :message="errors.terms" />
                            </div>

                            <Button
                                type="submit"
                                class="mt-2 w-full"
                                tabindex="5"
                                :disabled="processing"
                                data-test="register-user-button"
                            >
                                <Spinner v-if="processing" />
                                {{ $t('auth.register.submit') }}
                            </Button>
                        </div>
                    </Transition>

                    <div class="text-center text-sm text-muted-foreground">
                        {{ $t('auth.register.has_account') }}
                        <TextLink
                            :href="login()"
                            class="underline underline-offset-4"
                            :tabindex="6"
                            >{{ $t('auth.register.log_in') }}</TextLink
                        >
                    </div>
                </Form>
                <LegalLinks :show-sentence="false" />
            </template>
        </div>

        <template #footer>
            <LegalLinks />
        </template>
    </AuthBase>
</template>
