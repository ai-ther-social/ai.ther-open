import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Button } from "./Button.vue"

export const buttonVariants = cva(
  "inline-flex items-center justify-center gap-1 whitespace-nowrap rounded-md text-sm font-medium cursor-pointer transition-[color,background-color,border-color,box-shadow,transform] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive",
  {
    variants: {
      variant: {
        default:
          "border-2 border-brand-border-strong bg-primary-strong text-primary-strong-foreground shadow-xs hover:bg-primary-text-hover active:translate-x-px active:translate-y-px active:shadow-none disabled:border-border-strong disabled:bg-muted disabled:text-subtle-foreground disabled:shadow-none disabled:opacity-100",
        destructive:
          "border-2 border-brand-border-strong bg-critical text-foreground shadow-xs hover:bg-critical-hover active:translate-x-px active:translate-y-px active:shadow-none disabled:bg-muted disabled:text-subtle-foreground disabled:shadow-none disabled:opacity-100",
        outline:
          "border-2 border-brand-border-strong bg-card text-foreground shadow-xs hover:bg-accent hover:text-accent-foreground active:translate-x-px active:translate-y-px active:shadow-none disabled:shadow-none",
        secondary:
          "border-2 border-brand-border-strong bg-secondary text-secondary-foreground shadow-xs hover:bg-accent active:translate-x-px active:translate-y-px active:shadow-none disabled:shadow-none",
        ghost:
          "text-foreground hover:bg-accent hover:text-accent-foreground disabled:text-subtle-foreground disabled:opacity-100",
        link: "text-primary-text underline-offset-4 hover:text-primary-text-hover hover:underline",
      },
      size: {
        "default": "h-8 px-3",
        "sm": "h-7 px-2 rounded-md",
        "lg": "h-10 gap-2 px-4",
        "icon": "size-8",
        "icon-sm": "size-7 rounded-md",
        "icon-xs": "size-6 rounded-md",
        "icon-lg": "size-10",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>
