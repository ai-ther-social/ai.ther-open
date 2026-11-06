<script setup lang="ts">
import { Head, Link, router, useHttp } from '@inertiajs/vue3';
import { IconArrowLeft, IconLoader2, IconMapPin } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input, InputMask } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { subscribe } from '@/routes/app';
import { address as saveAddress } from '@/routes/app/billing';
import { pricing } from '@/routes/marketing';

type AddressFields = {
    tax_id: string;
    zipcode: string;
    street: string;
    number: string;
    complement: string;
    neighborhood: string;
    city: string;
    state: string;
};

type ZipcodeLookupResult = {
    zipcode: string;
    street: string;
    neighborhood: string;
    city: string;
    state: string;
};

const props = defineProps<{
    address: AddressFields;
    plan: string | null;
    method: string | null;
}>();

const checkoutQuery = computed(() => ({
    plan: props.plan,
    interval: 'yearly',
    method: props.method ?? 'boleto',
}));

const cancelHref = computed(() =>
    pricing.url({ query: { interval: checkoutQuery.value.interval } }),
);

const digits = (value: string): string => value.replace(/\D/g, '');

const zipcodeMask = { 'data-maska': '#####-###' };

const lookupHttp = useHttp<
    { lookup: string; zipcode: string },
    ZipcodeLookupResult | null
>({ lookup: '1', zipcode: '' });

const form = useHttp<AddressFields, { saved: boolean; state: string }>({
    ...props.address,
}).transform((values) => ({
    ...values,
    tax_id: digits(values.tax_id),
    zipcode: digits(values.zipcode),
    state: values.state.trim().toUpperCase(),
}));

const isLookingUp = ref(false);
const lookupFailed = ref(false);
const submitError = ref<string | null>(null);

const showFullForm = ref(Boolean(props.address.street || props.address.city));

const applyLookup = (found: ZipcodeLookupResult | null): void => {
    if (!found) {
        lookupFailed.value = true;
        showFullForm.value = true;

        return;
    }

    form.street = found.street;
    form.neighborhood = found.neighborhood;
    form.city = found.city;
    form.state = found.state;

    showFullForm.value = true;
};

const lookupZipcode = async (): Promise<void> => {
    if (isLookingUp.value) {
        return;
    }

    isLookingUp.value = true;
    lookupFailed.value = false;

    lookupHttp.zipcode = digits(form.zipcode);

    try {
        applyLookup((await lookupHttp.post(saveAddress.url())) ?? null);
    } catch {
        applyLookup(null);
    } finally {
        isLookingUp.value = false;
    }
};

watch(
    () => digits(form.zipcode),
    (value) => {
        if (value.length === 8) {
            void lookupZipcode();
        }
    },
);

const goToCheckout = (): void => {
    router.visit(subscribe.url({ query: checkoutQuery.value }));
};

const submit = async (): Promise<void> => {
    showFullForm.value = true;
    submitError.value = null;

    try {
        await form.post(saveAddress.url());

        if (!form.hasErrors) {
            goToCheckout();
        }
    } catch {
        submitError.value = trans('billing.address.submit_error');
    }
};
</script>

<template>
    <Head :title="$t('billing.address.page_title')" />

    <AuthLayout
        :title="$t('billing.address.title')"
        :description="$t('billing.address.description')"
    >
        <form
            class="flex flex-col space-y-5"
            data-testid="billing-address-form"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="billing-zipcode">
                    {{ $t('billing.address.zipcode') }}
                </Label>
                <div class="relative">
                    <InputMask
                        id="billing-zipcode"
                        v-model="form.zipcode"
                        :emit-masked="true"
                        :mask-options="zipcodeMask"
                        inputmode="numeric"
                        autocomplete="postal-code"
                        placeholder="00000-000"
                        class="pr-10"
                        data-testid="billing-zipcode"
                    />
                    <IconLoader2
                        v-if="isLookingUp"
                        class="absolute top-1/2 right-3 size-4 -translate-y-1/2 animate-spin text-muted-foreground"
                    />
                </div>
                <InputError :message="form.errors.zipcode" />
                <p
                    v-if="lookupFailed"
                    class="text-sm text-muted-foreground"
                    data-testid="billing-address-lookup-failed"
                >
                    {{ $t('billing.address.zipcode_not_found') }}
                </p>
            </div>

            <template v-if="showFullForm">
                <div class="grid gap-2">
                    <Label for="billing-tax-id">
                        {{ $t('billing.address.tax_id') }}
                    </Label>
                    <Input
                        id="billing-tax-id"
                        v-model="form.tax_id"
                        inputmode="numeric"
                        autocomplete="off"
                        maxlength="18"
                        data-testid="billing-tax-id"
                    />
                    <InputError :message="form.errors.tax_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="billing-street">
                        {{ $t('billing.address.street') }}
                    </Label>
                    <Input
                        id="billing-street"
                        v-model="form.street"
                        autocomplete="address-line1"
                        data-testid="billing-street"
                    />
                    <InputError :message="form.errors.street" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="billing-number">
                            {{ $t('billing.address.number') }}
                        </Label>
                        <Input
                            id="billing-number"
                            v-model="form.number"
                            autocomplete="off"
                            data-testid="billing-number"
                        />
                        <InputError :message="form.errors.number" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="billing-complement">
                            {{ $t('billing.address.complement') }}
                        </Label>
                        <Input
                            id="billing-complement"
                            v-model="form.complement"
                            autocomplete="off"
                            data-testid="billing-complement"
                        />
                        <InputError :message="form.errors.complement" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="billing-neighborhood">
                        {{ $t('billing.address.neighborhood') }}
                    </Label>
                    <Input
                        id="billing-neighborhood"
                        v-model="form.neighborhood"
                        autocomplete="address-level3"
                        data-testid="billing-neighborhood"
                    />
                    <InputError :message="form.errors.neighborhood" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="billing-city">
                            {{ $t('billing.address.city') }}
                        </Label>
                        <Input
                            id="billing-city"
                            v-model="form.city"
                            autocomplete="address-level2"
                            data-testid="billing-city"
                        />
                        <InputError :message="form.errors.city" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="billing-state">
                            {{ $t('billing.address.state') }}
                        </Label>
                        <Input
                            id="billing-state"
                            v-model="form.state"
                            maxlength="2"
                            autocomplete="address-level1"
                            class="uppercase"
                            data-testid="billing-state"
                        />
                        <InputError :message="form.errors.state" />
                    </div>
                </div>
            </template>

            <p
                v-else
                class="flex items-start gap-2 text-sm text-muted-foreground"
                data-testid="billing-address-hint"
            >
                <IconMapPin class="mt-0.5 size-4 shrink-0" />
                {{ $t('billing.address.zipcode_hint') }}
            </p>

            <p
                v-if="submitError"
                class="text-sm text-destructive"
                data-testid="billing-address-submit-error"
            >
                {{ submitError }}
            </p>

            <div
                class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between"
            >
                <Link
                    :href="cancelHref"
                    class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground underline-offset-4 hover:underline"
                    data-testid="billing-address-cancel"
                >
                    <IconArrowLeft class="size-4" />
                    {{ $t('billing.address.cancel') }}
                </Link>

                <Button
                    type="submit"
                    class="w-full sm:w-auto"
                    :disabled="form.processing || isLookingUp"
                    data-testid="billing-address-submit"
                >
                    {{ $t('billing.address.submit') }}
                </Button>
            </div>
        </form>
    </AuthLayout>
</template>
