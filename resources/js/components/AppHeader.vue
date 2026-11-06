<script setup lang="ts">
import { SidebarTrigger } from '@/components/ui/sidebar';
</script>

<template>
    <header
        class="aither-product-header flex h-14 shrink-0 items-center justify-between gap-3 border-b-2 border-foreground bg-card px-4 sm:px-5"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger
                class="-ml-1 rounded-lg hover:bg-candy-blush hover:text-foreground"
            />
            <slot name="left" />
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <div id="app-header-actions" class="contents" />
            <slot name="right" />
        </div>
    </header>
</template>
