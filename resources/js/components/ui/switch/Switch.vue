<script setup lang="ts">
import type { SwitchRootEmits, SwitchRootProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import {
  SwitchRoot,
  SwitchThumb,
  useForwardPropsEmits,
} from "reka-ui"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<SwitchRootProps & { class?: HTMLAttributes["class"], size?: "default" | "sm" }>(),
  { size: "default" },
)

const emits = defineEmits<SwitchRootEmits>()

const delegatedProps = reactiveOmit(props, "class", "size")

const forwarded = useForwardPropsEmits(delegatedProps, emits)
</script>

<template>
  <SwitchRoot
    v-slot="slotProps"
    data-slot="switch"
    :data-size="size"
    v-bind="forwarded"
    :class="cn(
      'peer relative data-[state=checked]:bg-primary data-[state=unchecked]:bg-muted inline-flex shrink-0 cursor-pointer items-center rounded-full border-2 border-foreground shadow-xs transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50',
      size === 'sm' ? 'h-4 w-[30px] p-px' : 'h-6 w-11 p-0.5',
      props.class,
    )"
  >
    <SwitchThumb
      data-slot="switch-thumb"
      :class="cn(
        'bg-card border-2 border-foreground pointer-events-none relative block rounded-full ring-0 transition-transform data-[state=unchecked]:translate-x-0',
        size === 'sm' ? 'size-2.5 data-[state=checked]:translate-x-3.5 rtl:data-[state=checked]:-translate-x-3.5' : 'size-4 data-[state=checked]:translate-x-5 rtl:data-[state=checked]:-translate-x-5',
      )"
    >
      <slot name="thumb" v-bind="slotProps" />
    </SwitchThumb>
  </SwitchRoot>
</template>
