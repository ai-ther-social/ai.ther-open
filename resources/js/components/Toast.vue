<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';

import { Toaster } from '@/components/ui/sonner';

interface Flash {
    banner?: string;
    bannerStyle?: 'success' | 'danger' | 'warning' | 'info';
    success?: string;
    error?: string;
    warning?: string;
    info?: string;
}

const page = usePage();

const toastId = (type: string, message: string): string =>
    `flash:${type}:${message}`;

const showFlash = (flash: Flash | undefined) => {
    if (!flash) return;

    if (flash.banner) {
        switch (flash.bannerStyle) {
            case 'danger':
                toast.error(flash.banner, {
                    id: toastId('error', flash.banner),
                });
                break;
            case 'warning':
                toast.warning(flash.banner, {
                    id: toastId('warning', flash.banner),
                });
                break;
            case 'info':
                toast.info(flash.banner, {
                    id: toastId('info', flash.banner),
                });
                break;
            case 'success':
            default:
                toast.success(flash.banner, {
                    id: toastId('success', flash.banner),
                });
        }
    }

    if (flash.success) {
        toast.success(flash.success, {
            id: toastId('success', flash.success),
        });
    }
    if (flash.error) {
        toast.error(flash.error, { id: toastId('error', flash.error) });
    }
    if (flash.warning) {
        toast.warning(flash.warning, {
            id: toastId('warning', flash.warning),
        });
    }
    if (flash.info) {
        toast.info(flash.info, { id: toastId('info', flash.info) });
    }
};

watch(
    () => page.props.flash,
    (flash) => showFlash(flash as Flash | undefined),
    { immediate: true },
);
</script>

<template>
    <Toaster />
</template>
