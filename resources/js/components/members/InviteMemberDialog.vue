<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import PlanUpgradeBadge from '@/components/billing/PlanUpgradeBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as storeInvite } from '@/routes/app/invites';
import { WorkspaceRole } from '@/types/workspace-role';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    editorLimitReached: boolean;
    editorLimit: number;
}>();

const inviteRole = ref(
    props.editorLimitReached ? WorkspaceRole.Viewer : WorkspaceRole.Member,
);

watch(open, (isOpen) => {
    if (isOpen) {
        inviteRole.value = props.editorLimitReached
            ? WorkspaceRole.Viewer
            : WorkspaceRole.Member;
    }
});

const onSuccess = () => {
    inviteRole.value = props.editorLimitReached
        ? WorkspaceRole.Viewer
        : WorkspaceRole.Member;
    open.value = false;
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg" data-testid="invite-member-dialog">
            <DialogHeader>
                <DialogTitle>{{
                    $t('settings.members.invite.title')
                }}</DialogTitle>
                <DialogDescription>
                    {{ $t('settings.members.invite.description') }}
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="storeInvite.form()"
                class="space-y-4"
                v-slot="{ errors, processing }"
                @success="onSuccess"
            >
                <div class="grid gap-2">
                    <Label for="invite-email">{{
                        $t('settings.members.invite.email')
                    }}</Label>
                    <Input
                        id="invite-email"
                        name="email"
                        type="email"
                        :placeholder="
                            trans('settings.members.invite.email_placeholder')
                        "
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="invite-role">{{
                        $t('settings.members.invite.role')
                    }}</Label>
                    <Select v-model="inviteRole" name="role">
                        <SelectTrigger class="w-full">
                            <SelectValue
                                :placeholder="
                                    trans(
                                        'settings.members.invite.role_placeholder',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                :value="WorkspaceRole.Member"
                                :disabled="editorLimitReached"
                                >{{
                                    $t('settings.members.roles.member')
                                }}</SelectItem
                            >
                            <SelectItem
                                :value="WorkspaceRole.Admin"
                                :disabled="editorLimitReached"
                                >{{
                                    $t('settings.members.roles.admin')
                                }}</SelectItem
                            >
                            <SelectItem :value="WorkspaceRole.Viewer">{{
                                $t('settings.members.roles.viewer')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <input type="hidden" name="role" :value="inviteRole" />
                    <InputError :message="errors.role" />
                    <div
                        v-if="editorLimitReached"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-foreground bg-amber-100 p-3"
                    >
                        <p class="text-xs font-medium text-foreground/70">
                            {{
                                $t('settings.members.editor_limit_notice', {
                                    limit: editorLimit,
                                })
                            }}
                        </p>
                        <PlanUpgradeBadge />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        variant="ghost"
                        type="button"
                        data-testid="invite-member-cancel"
                        @click="closeDialog"
                    >
                        {{ $t('settings.members.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        :disabled="processing"
                        data-testid="invite-member-submit"
                    >
                        {{ $t('settings.members.invite.submit') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
