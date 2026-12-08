<script setup lang="ts">
import type { ChangelogTag, ChangelogTagValue } from '@/types/changelog';

defineProps<{
    tag: ChangelogTag;
}>();

const TAG_CLASSES: Record<ChangelogTagValue, string> = {
    new: 'bg-candy-mint text-foreground',
    improved: 'bg-candy-sky text-foreground',
    fixed: 'bg-candy-blush text-foreground',
    beta: 'bg-candy-lavender text-foreground',
};
</script>

<template>
    <span
        class="inline-flex h-5 shrink-0 items-center rounded-md px-1.5 text-xs font-medium"
        :class="TAG_CLASSES[tag.value]"
        :data-testid="`changelog-tag-${tag.value}`"
    >
        {{ tag.label }}
    </span>
</template>
