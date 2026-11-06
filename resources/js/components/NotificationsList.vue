<script setup lang="ts">
import { IconCheck, IconInbox } from '@tabler/icons-vue';
import { computed } from 'vue';

import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNotifications } from '@/composables/useNotifications';

const props = withDefaults(
    defineProps<{
        limit?: number;
        compact?: boolean;
    }>(),
    {
        limit: 0,
        compact: false,
    },
);

const { notifications, loading, markAsRead, openNotification, formatTime } =
    useNotifications();

const items = computed(() =>
    props.limit > 0
        ? notifications.value.slice(0, props.limit)
        : notifications.value,
);
</script>

<template>
    <div
        v-if="items.length > 0"
        class="divide-y-2 divide-dashed divide-foreground/15"
    >
        <button
            v-for="notification in items"
            :key="notification.id"
            type="button"
            class="flex w-full cursor-pointer items-start text-left transition-colors hover:bg-foreground/5"
            :class="[
                compact ? 'gap-2 px-2.5 py-1.5' : 'gap-2.5 px-3 py-3',
                !notification.read_at ? 'bg-violet-100/40' : '',
            ]"
            @click="openNotification(notification)"
        >
            <span
                class="inline-block shrink-0 rounded-full"
                :class="[
                    compact ? 'mt-1 size-1.5' : 'mt-1.5 size-2',
                    !notification.read_at
                        ? 'bg-violet-500 ring-2 ring-violet-200'
                        : 'bg-transparent',
                ]"
            />
            <div class="min-w-0 flex-1">
                <p
                    class="truncate font-bold text-foreground"
                    :class="compact ? 'text-xs' : 'text-sm'"
                >
                    {{ notification.title }}
                </p>
                <p v-if="!compact" class="truncate text-xs text-foreground/70">
                    {{ notification.body }}
                </p>
                <p
                    class="truncate font-medium text-foreground/50 max-sm:hidden"
                    :class="
                        compact
                            ? 'text-[10px] leading-tight'
                            : 'mt-0.5 text-[11px]'
                    "
                >
                    {{
                        compact
                            ? `${notification.body} · ${formatTime(notification.created_at)}`
                            : formatTime(notification.created_at)
                    }}
                </p>
            </div>
            <div class="shrink-0" @click.stop>
                <Tooltip v-if="!notification.read_at">
                    <TooltipTrigger as-child>
                        <button
                            type="button"
                            class="inline-flex cursor-pointer items-center justify-center rounded-md text-foreground/60 transition-colors hover:bg-foreground/10 hover:text-foreground"
                            :class="compact ? 'size-6' : 'size-7 max-sm:size-9'"
                            @click="markAsRead(notification)"
                        >
                            <IconCheck
                                :class="compact ? 'size-3' : 'size-3.5'"
                                stroke-width="2.5"
                            />
                        </button>
                    </TooltipTrigger>
                    <TooltipContent>{{
                        $t('sidebar.mark_as_read')
                    }}</TooltipContent>
                </Tooltip>
            </div>
        </button>
    </div>

    <div
        v-else-if="!loading"
        class="flex flex-col items-center justify-center gap-2 px-6 py-6 text-center"
    >
        <div
            class="inline-flex size-10 -rotate-3 items-center justify-center rounded-2xl border-2 border-foreground bg-violet-200 shadow-2xs"
        >
            <IconInbox class="size-5 text-foreground" stroke-width="2" />
        </div>
        <p class="text-sm font-bold text-foreground">
            {{ $t('sidebar.no_notifications') }}
        </p>
    </div>
</template>
