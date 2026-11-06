<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { IconArrowUpRight } from '@tabler/icons-vue';
import { computed } from 'vue';

import { badgeVariants } from '@/components/ui/badge';
import { usePlanUpgrade } from '@/composables/usePlanUpgrade';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: string;
}>();

const { canManageBilling, nextPlan, upgradeHref } = usePlanUpgrade();
const label = computed(() => {
    if (!canManageBilling.value) {
        return 'billing.upgrade_prompt.ask_owner';
    }

    return nextPlan.value
        ? 'billing.upgrade_prompt.to_plan'
        : 'billing.upgrade_prompt.contact_sales';
});
const classes = computed(() =>
    cn(
        badgeVariants({
            variant: canManageBilling.value ? 'warning' : 'outline',
        }),
        'h-auto max-w-full min-w-0 shrink text-center leading-tight whitespace-normal',
        canManageBilling.value && 'cursor-pointer hover:-translate-y-px',
        props.class,
    ),
);
</script>

<template>
    <Link
        v-if="canManageBilling && nextPlan"
        :href="upgradeHref"
        :class="classes"
        data-testid="plan-upgrade-badge"
    >
        <span class="min-w-0 [overflow-wrap:anywhere]">
            {{ $t(label, { plan: nextPlan.name }) }}
        </span>
        <IconArrowUpRight class="shrink-0" />
    </Link>
    <a
        v-else-if="canManageBilling"
        :href="upgradeHref"
        :class="classes"
        data-testid="plan-upgrade-badge"
    >
        <span class="min-w-0 [overflow-wrap:anywhere]">{{ $t(label) }}</span>
        <IconArrowUpRight class="shrink-0" />
    </a>
    <span v-else :class="classes" data-testid="plan-upgrade-badge">
        <span class="min-w-0 [overflow-wrap:anywhere]">{{ $t(label) }}</span>
    </span>
</template>
