<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    href: { type: String, default: '' },
    label: { type: String, default: '' },
    external: { type: Boolean, default: false },
    variant: { type: String, default: 'link' }, // link | button
    size: { type: String, default: 'md' },
})

const isLink = computed(() => !!props.href)
const isInternal = computed(() => isLink.value && !props.external && !/^https?:\/\//i.test(props.href))
const arrowPath = computed(() => {
    const dir = typeof document !== 'undefined' ? (document.documentElement.dir || 'rtl') : 'rtl'
    return dir === 'rtl' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6'
})
</script>

<template>
    <component
        :is="isInternal ? Link : (isLink ? 'a' : 'span')"
        v-if="label"
        class="card-action"
        :class="[`card-action--${variant}`, `card-action--${size}`]"
        :href="isLink ? href : undefined"
        :target="isLink && external ? '_blank' : undefined"
        :rel="isLink && external ? 'noopener noreferrer' : undefined"
    >
        <span class="card-action__label">{{ label }}</span>
        <svg class="card-action__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path :d="arrowPath" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </component>
</template>

<style scoped>
.card-action {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    min-block-size: 44px;
    color: var(--accent, #71BCB7);
    font-weight: 700;
    text-decoration: none;
    width: fit-content;
}
.card-action:hover { text-decoration: underline; text-underline-offset: 4px; }
.card-action:focus-visible {
    outline: 3px solid var(--sand, #D7C5A1);
    outline-offset: 3px;
    border-radius: 0.5rem;
}
.card-action__icon { inline-size: 1rem; block-size: 1rem; flex: none; }
.card-action--button {
    padding: 0.8rem 1.25rem;
    border-radius: 999px;
    background: #3E5172;
    color: #fff;
    border: 1px solid #3E5172;
}
.card-action--button:hover { text-decoration: none; filter: brightness(1.05); }
</style>
