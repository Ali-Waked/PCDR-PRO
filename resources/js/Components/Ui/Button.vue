<script setup>
import { computed } from 'vue'

const props = defineProps({
    type: { type: String, default: 'button' },
    variant: { type: String, default: 'primary' },
    processing: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
})

const variants = {
    primary: 'bg-navy-700 text-white hover:bg-navy-800 focus-visible:ring-navy-700',
    secondary: 'bg-surface text-ink border border-subtle hover:bg-surface-alt',
    accent: 'bg-teal-700 text-white hover:bg-teal-800 focus-visible:ring-teal-700',
    destructive: 'bg-danger text-white hover:opacity-90',
    ghost: 'bg-transparent text-ink hover:bg-surface-alt',
}

const classes = computed(() => [
    'focus-ring inline-flex min-h-12 items-center justify-center gap-2 rounded-md px-5 py-2.5 text-base font-semibold transition-colors duration-[140ms]',
    variants[props.variant] ?? variants.primary,
    props.block ? 'w-full' : '',
    (props.disabled || props.processing) && 'cursor-not-allowed opacity-65',
])
</script>

<template>
    <button :type="type" :class="classes" :disabled="disabled || processing" :aria-busy="processing">
        <svg
            v-if="processing"
            class="h-5 w-5 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.35" stroke-width="2" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
        <slot />
    </button>
</template>
