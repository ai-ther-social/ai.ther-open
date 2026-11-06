<script setup lang="ts">
import { Form, Head, router, useForm, usePage } from '@inertiajs/vue3';
import { IconCircleCheck } from '@tabler/icons-vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import {
    send,
    updateEmail as updateVerificationEmail,
} from '@/routes/verification';

const props = withDefaults(
    defineProps<{
        status?: string;
        verified?: boolean;
        title?: string;
        description?: string;
        redirecting?: string;
        continue?: string;
        redirectUrl?: string;
        delaySeconds?: number;
    }>(),
    {
        status: undefined,
        verified: false,
        title: undefined,
        description: undefined,
        redirecting: undefined,
        continue: undefined,
        redirectUrl: undefined,
        delaySeconds: 5,
    },
);

const page = usePage();
const userEmail = computed(
    () => (page.props.auth as { user?: { email?: string } })?.user?.email ?? '',
);

const showEmailForm = ref(false);
const emailForm = useForm({ email: '' });

const openEmailForm = (): void => {
    emailForm.email = userEmail.value;
    emailForm.clearErrors();
    showEmailForm.value = true;
};

const submitEmail = (): void => {
    emailForm.put(updateVerificationEmail.url(), {
        preserveScroll: true,
        onSuccess: () => {
            showEmailForm.value = false;
        },
    });
};

const secondsRemaining = ref(props.delaySeconds);
let redirectTimer: ReturnType<typeof setInterval> | undefined;

const redirectMessage = computed(() =>
    props.redirecting?.replace(':seconds', String(secondsRemaining.value)),
);

const continueToDestination = (): void => {
    if (!props.redirectUrl) {
        return;
    }

    if (redirectTimer) {
        clearInterval(redirectTimer);
    }

    router.visit(props.redirectUrl);
};

onMounted(() => {
    if (!props.verified || !props.redirectUrl) {
        return;
    }

    redirectTimer = setInterval(() => {
        secondsRemaining.value -= 1;

        if (secondsRemaining.value <= 0) {
            continueToDestination();
        }
    }, 1000);
});

onBeforeUnmount(() => {
    if (redirectTimer) {
        clearInterval(redirectTimer);
    }
});
</script>

<template>
    <AuthLayout
        :title="verified ? title : $t('auth.verify_email.title')"
        :description="
            verified ? description : $t('auth.verify_email.description')
        "
    >
        <Head :title="verified ? title : $t('auth.verify_email.page_title')" />

        <div v-if="verified" class="space-y-6 text-center">
            <Alert
                class="border-2 border-foreground bg-emerald-100 text-left shadow-2xs"
            >
                <IconCircleCheck class="size-5" />
                <AlertDescription class="font-semibold text-foreground">
                    {{ redirectMessage }}
                </AlertDescription>
            </Alert>

            <Button class="w-full" @click="continueToDestination">
                {{ continue }}
            </Button>
        </div>

        <div
            v-else-if="status === 'verification-link-sent'"
            class="mb-4 text-center text-sm font-medium text-green-600"
        >
            {{ $t('auth.verify_email.link_sent') }}
        </div>

        <div v-if="!verified" class="mb-6 space-y-3 text-center">
            <p class="text-sm text-muted-foreground">
                {{ $t('auth.verify_email.sent_to') }}
                <strong
                    class="text-foreground"
                    data-testid="verify-email-address"
                    >{{ userEmail }}</strong
                >
            </p>

            <button
                v-if="!showEmailForm"
                type="button"
                class="text-sm font-semibold underline underline-offset-4"
                data-testid="change-email-toggle"
                @click="openEmailForm"
            >
                {{ $t('auth.verify_email.change_email') }}
            </button>

            <form
                v-else
                class="space-y-3 text-left"
                @submit.prevent="submitEmail"
            >
                <div class="grid gap-2">
                    <Label for="verification-email">{{
                        $t('auth.verify_email.new_email')
                    }}</Label>
                    <Input
                        id="verification-email"
                        v-model="emailForm.email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        data-testid="change-email-input"
                    />
                    <InputError :message="emailForm.errors.email" />
                </div>
                <div class="flex gap-2">
                    <Button
                        type="submit"
                        :disabled="emailForm.processing"
                        data-testid="change-email-submit"
                    >
                        <Spinner v-if="emailForm.processing" />
                        {{ $t('auth.verify_email.save_email') }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="showEmailForm = false"
                    >
                        {{ $t('common.cancel') }}
                    </Button>
                </div>
            </form>
        </div>

        <Form
            v-if="!verified"
            v-bind="send.form()"
            class="space-y-6 text-center"
            v-slot="{ processing }"
        >
            <Button :disabled="processing" variant="secondary">
                <Spinner v-if="processing" />
                {{ $t('auth.verify_email.resend') }}
            </Button>

            <TextLink
                :href="logout()"
                as="button"
                class="mx-auto block text-sm"
            >
                {{ $t('auth.verify_email.log_out') }}
            </TextLink>
        </Form>
    </AuthLayout>
</template>
