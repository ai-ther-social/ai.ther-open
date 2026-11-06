import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import dayjs from '@/dayjs';
import { edit as editPost } from '@/routes/app/posts';

export interface AppNotification {
    id: string;
    type: string;
    title: string;
    body: string;
    data: Record<string, string> | null;
    read_at: string | null;
    archived_at: string | null;
    created_at: string;
}

// The in-app inbox was dropped with the `notifications` table (see
// docs/TAKEOVER-DECISOES.md §7.3): transactional e-mail is the only channel.
// The bell and the workspace menu still call this store, so it keeps its shape
// and simply stays empty instead of hitting routes that no longer exist.
const notifications = ref<AppNotification[]>([]);
const unreadCount = ref(0);
const loading = ref(false);

const formatTime = (date: string): string => dayjs.utc(date).fromNow();

const openNotification = (notification: AppNotification): void => {
    if (notification.data?.post_id) {
        router.visit(editPost.url(notification.data.post_id));
    }
};

export function useNotifications() {
    const unreadLabel = computed(() =>
        unreadCount.value > 9 ? '9+' : String(unreadCount.value),
    );

    return {
        notifications,
        unreadCount,
        unreadLabel,
        loading,
        init: (): void => {},
        fetchNotifications: async (): Promise<void> => {},
        markAsRead: async (_notification: AppNotification): Promise<void> => {
            _notification.read_at = dayjs().toISOString();
        },
        markAllAsRead: async (): Promise<void> => {
            unreadCount.value = 0;
        },
        archiveAll: async (): Promise<void> => {
            notifications.value = [];
            unreadCount.value = 0;
        },
        openNotification,
        formatTime,
    };
}
