<script setup>
import { computed } from 'vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    direction: {
        type: String,
        default: 'forward', // forward | back
        validator: (value) => ['forward', 'back'].includes(value),
    },
    size: {
        type: [Number, String],
        default: 16,
    },
})

const { locale } = useI18n()
const isRtl = computed(() => locale.value === 'ar')

// Base glyph points right (LTR forward). Mirror for RTL or for "back".
const mirrored = computed(() => {
    const back = props.direction === 'back'
    return isRtl.value ? !back : back
})
</script>

<template>
    <span
        class="directional-icon"
        :class="mirrored ? 'is-mirrored' : 'is-default'"
        aria-hidden="true"
    >
        <svg
            :width="size"
            :height="size"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="directional-icon__svg"
            :class="{ 'directional-icon__svg--mirrored': mirrored }"
        >
            <path
                d="M5 12h14m-7-5 5 5-5 5"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
    </span>
</template>

<style scoped>
.directional-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
    flex: none;
    transition: transform var(--motion-duration-fast, 160ms) var(--motion-ease-standard, ease);
}

.directional-icon__svg {
    display: block;
}

.directional-icon__svg--mirrored {
    transform: scaleX(-1);
}

/* Hover moves in the arrow's pointing direction (forward = reading direction). */
:global(.group:hover) .directional-icon.is-default,
:global(.group:focus-visible) .directional-icon.is-default {
    transform: translateX(0.2rem);
}

:global(.group:hover) .directional-icon.is-mirrored,
:global(.group:focus-visible) .directional-icon.is-mirrored {
    transform: translateX(-0.2rem);
}
</style>
