<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { ChevronDown, ChevronUp } from "@lucide/vue"
import { useVModel } from "@vueuse/core"
import { computed, ref, useAttrs } from "vue"
import { cn } from "@shared/lib/utils"

defineOptions({
  inheritAttrs: false,
})

const props = defineProps<{
  defaultValue?: string | number
  modelValue?: string | number
  class?: HTMLAttributes["class"]
}>()

const emits = defineEmits<{
  (e: "update:modelValue", payload: string | number): void
}>()

const modelValue = useVModel(props, "modelValue", emits, {
  passive: true,
  defaultValue: props.defaultValue,
})

const attrs = useAttrs()
const inputRef = ref<HTMLInputElement | null>(null)

const isNumberInput = computed(() => attrs.type === "number")
const isDisabledOrReadonly = computed(() => {
  const disabled = attrs.disabled
  const readonly = attrs.readonly
  return (
    (disabled !== undefined && disabled !== false) ||
    (readonly !== undefined && readonly !== false)
  )
})

const baseInputClasses =
  "file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground dark:bg-input/30 border-input h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive"

function stepNumber(direction: 1 | -1): void {
  const el = inputRef.value
  if (!el || isDisabledOrReadonly.value) {
    return
  }

  if (direction === 1) {
    el.stepUp()
  } else {
    el.stepDown()
  }

  el.dispatchEvent(new Event("input", { bubbles: true }))
  el.dispatchEvent(new Event("change", { bubbles: true }))
  el.focus({ preventScroll: true })
}
</script>

<template>
  <div v-if="isNumberInput" class="relative flex w-full items-center">
    <input
      ref="inputRef"
      v-model="modelValue"
      data-slot="input"
      v-bind="$attrs"
      :class="cn(baseInputClasses, 'pr-9', props.class)"
    >
    <div
      class="border-border/80 bg-muted/75 dark:bg-secondary/80 absolute top-1 right-1 bottom-1 flex w-6 flex-col overflow-hidden rounded-[5px] border shadow-2xs"
    >
      <button
        type="button"
        tabindex="-1"
        aria-label="Increment value"
        :disabled="isDisabledOrReadonly"
        class="text-muted-foreground hover:bg-accent hover:text-accent-foreground active:bg-primary/15 border-border/70 flex flex-1 cursor-pointer items-center justify-center border-b transition-colors disabled:pointer-events-none disabled:opacity-40"
        @click="stepNumber(1)"
      >
        <ChevronUp class="size-3" aria-hidden="true" />
      </button>
      <button
        type="button"
        tabindex="-1"
        aria-label="Decrement value"
        :disabled="isDisabledOrReadonly"
        class="text-muted-foreground hover:bg-accent hover:text-accent-foreground active:bg-primary/15 flex flex-1 cursor-pointer items-center justify-center transition-colors disabled:pointer-events-none disabled:opacity-40"
        @click="stepNumber(-1)"
      >
        <ChevronDown class="size-3" aria-hidden="true" />
      </button>
    </div>
  </div>
  <input
    v-else
    ref="inputRef"
    v-model="modelValue"
    data-slot="input"
    v-bind="$attrs"
    :class="cn(baseInputClasses, props.class)"
  >
</template>
