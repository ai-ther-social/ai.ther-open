<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import SettingsPageShell from '@/components/settings/SettingsPageShell.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useWorkspaceRole } from '@/composables/useWorkspaceRole';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    edit as accountEdit,
    update as accountUpdate,
} from '@/routes/app/account';
import { index as billingIndex } from '@/routes/app/billing';
import { index as usageIndex } from '@/routes/app/usage';

interface AccountData {
    id: string;
    name: string;
}

defineProps<{
    account: AccountData;
    selfHosted: boolean;
}>();

const { canManageBilling } = useWorkspaceRole();
const page = usePage();
const sourceUrl = page.props.sourceUrl as string;

const tabs = computed(() => [
    {
        name: 'account',
        label: trans('settings.account.tabs.account'),
        href: accountEdit().url,
    },
    {
        name: 'usage',
        label: trans('settings.account.tabs.usage'),
        href: usageIndex().url,
    },
    ...(canManageBilling.value
        ? [
              {
                  name: 'billing',
                  label: trans('settings.account.tabs.billing'),
                  href: billingIndex().url,
              },
          ]
        : []),
]);
</script>

<template>
    <Head :title="$t('settings.account.title')" />

    <AppLayout>
        <SettingsPageShell
            :title="$t('settings.hub.title')"
            :description="$t('settings.hub.description')"
            :tabs="tabs"
            active="account"
        >
            <section class="space-y-12">
                <div class="space-y-6">
                    <HeadingSmall
                        :title="$t('settings.account.title')"
                        :description="$t('settings.account.description')"
                    />

                    <Form
                        v-bind="accountUpdate.form()"
                        method="put"
                        v-slot="{ errors, processing }"
                        class="space-y-6"
                    >
                        <div class="grid gap-2">
                            <Label for="account-name">{{
                                $t('settings.account.name')
                            }}</Label>
                            <Input
                                id="account-name"
                                name="name"
                                :default-value="account.name"
                                :placeholder="
                                    trans('settings.account.name_placeholder')
                                "
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <Button type="submit" :disabled="processing">
                            {{ $t('settings.account.submit') }}
                        </Button>
                    </Form>
                </div>

                <div class="space-y-2 border-t pt-6">
                    <HeadingSmall
                        title="Open source licensing"
                        description="ai.ther is distributed under the GNU AGPL-3.0 license."
                    />
                    <a
                        :href="sourceUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-sm font-medium underline underline-offset-4"
                    >
                        View the corresponding source code
                    </a>
                </div>
            </section>
        </SettingsPageShell>
    </AppLayout>
</template>
