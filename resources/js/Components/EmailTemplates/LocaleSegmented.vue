<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    modelValue: { type: String, default: '' },
    locales: { type: Array, default: () => [] },
    label: { type: String, default: 'Language' },
})

const emit = defineEmits(['update:modelValue'])

const root = ref(null)

const options = computed(() => props.locales.map((code) => ({
    value: code,
    label: String(code).toUpperCase(),
})))

const activeIndex = computed(() => {
    const index = options.value.findIndex((option) => option.value === props.modelValue)

    return index === -1 ? 0 : index
})

function select(value) {
    if (value && value !== props.modelValue) {
        emit('update:modelValue', value)
    }
}

function onKeydown(event) {
    if (! ['ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
        return
    }

    if (! options.value.length) {
        return
    }

    event.preventDefault()

    const rtl = getComputedStyle(root.value).direction === 'rtl'
    let index = activeIndex.value

    if (event.key === 'Home') {
        index = 0
    } else if (event.key === 'End') {
        index = options.value.length - 1
    } else {
        const forward = event.key === 'ArrowDown'
            || (event.key === 'ArrowRight' && ! rtl)
            || (event.key === 'ArrowLeft' && rtl)

        index = (index + (forward ? 1 : -1) + options.value.length) % options.value.length
    }

    select(options.value[index].value)
    requestAnimationFrame(() => {
        root.value?.querySelectorAll('[role="radio"]')[index]?.focus()
    })
}
</script>

<template>
    <div
        ref="root"
        class="locale-segmented"
        role="radiogroup"
        :aria-label="label"
        @keydown="onKeydown"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="radio"
            class="locale-segmented__option"
            :class="{ 'is-active': option.value === modelValue }"
            :aria-checked="option.value === modelValue"
            :tabindex="option.value === modelValue ? 0 : -1"
            @click="select(option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>

<style scoped>
.locale-segmented {
    display: inline-flex;
    gap: 3px;
    padding: 3px;
    border: 1px solid var(--pc-border);
    border-radius: 999px;
    background: var(--pc-surface);
}

.locale-segmented__option {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-inline-size: 44px;
    min-block-size: 40px;
    padding: 6px 12px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: var(--pc-muted);
    font: inherit;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.locale-segmented__option:hover {
    color: var(--pc-text);
}

.locale-segmented__option.is-active {
    background: var(--pc-teal);
    color: var(--pc-on-primary, #fff);
}

.locale-segmented__option:focus-visible {
    outline: 3px solid var(--pc-teal);
    outline-offset: 2px;
}

@media (prefers-reduced-motion: reduce) {
    .locale-segmented__option {
        transition: none;
    }
}
</style>
