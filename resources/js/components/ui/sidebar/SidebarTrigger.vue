<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { IconLayoutSidebarLeftCollapse, IconLayoutSidebarLeftExpand } from "@tabler/icons-vue"
import { cn } from "@/lib/utils"
import { Button } from '@/components/ui/button'
import { useSidebar } from "./utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()

const { isMobile, openMobile, state, toggleSidebar } = useSidebar()
</script>

<template>
  <Button
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    :data-sidebar-state="isMobile ? (openMobile ? 'open' : 'closed') : state"
    variant="ghost"
    size="icon"
    :aria-label="$t('sidebar.toggle')"
    :title="$t('sidebar.toggle')"
    :class="cn('group/sidebar-trigger h-9 w-9', props.class)"
    @click="toggleSidebar"
  >
    <IconLayoutSidebarLeftExpand
      v-if="(isMobile && !openMobile) || (!isMobile && state === 'collapsed')"
      data-testid="sidebar-expand-icon"
    />
    <IconLayoutSidebarLeftCollapse
      v-else
      data-testid="sidebar-collapse-icon"
    />
    <span class="sr-only">{{ $t('sidebar.toggle') }}</span>
  </Button>
</template>
