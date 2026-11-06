<script setup lang="ts">
import { reactiveOmit } from "@vueuse/core"
import { onBeforeUnmount, ref, watch } from "vue"
import type { Component } from "vue"

import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'

import type { SidebarMenuButtonProps } from "./SidebarMenuButtonChild.vue"
import SidebarMenuButtonChild from "./SidebarMenuButtonChild.vue"
import { useSidebar } from "./utils"

defineOptions({
  inheritAttrs: false,
})

const props = withDefaults(defineProps<SidebarMenuButtonProps & {
  tooltip?: string | Component
}>(), {
  as: "button",
  variant: "default",
  size: "default",
})

const { isMobile, state } = useSidebar()

const delegatedProps = reactiveOmit(props, "tooltip")
const hasMountedTooltip = ref(
  Boolean(props.tooltip) && state.value === "collapsed" && !isMobile.value,
)

let tooltipTimer: ReturnType<typeof setTimeout> | undefined

watch([state, isMobile, () => props.tooltip], ([sidebarState, mobile, tooltip]) => {
  clearTimeout(tooltipTimer)

  if (
    hasMountedTooltip.value ||
    !tooltip ||
    sidebarState !== "collapsed" ||
    mobile
  ) {
    return
  }

  tooltipTimer = setTimeout(() => {
    hasMountedTooltip.value = true
  }, 225)
})

onBeforeUnmount(() => clearTimeout(tooltipTimer))
</script>

<template>
  <SidebarMenuButtonChild
    v-if="!tooltip || !hasMountedTooltip"
    v-bind="{ ...delegatedProps, ...$attrs }"
  >
    <slot />
  </SidebarMenuButtonChild>

  <Tooltip v-else>
    <TooltipTrigger as-child>
      <SidebarMenuButtonChild v-bind="{ ...delegatedProps, ...$attrs }">
        <slot />
      </SidebarMenuButtonChild>
    </TooltipTrigger>
    <TooltipContent
      side="right"
      align="center"
      :hidden="state !== 'collapsed' || isMobile"
    >
      <template v-if="typeof tooltip === 'string'">
        {{ tooltip }}
      </template>
      <component :is="tooltip" v-else />
    </TooltipContent>
  </Tooltip>
</template>
