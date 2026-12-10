<script setup>
import { computed } from 'vue'
import { resolvedTheme, toggleTheme } from '../../composables/useTheme'

const props = defineProps({
    locale: { type: String, default: 'ar' },
})

const isDark = computed(() => resolvedTheme.value === 'dark')

const label = computed(() => {
    if (props.locale === 'ar') {
        return isDark.value ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن'
    }
    return isDark.value ? 'Switch to light mode' : 'Switch to dark mode'
})

function onToggle() {
    toggleTheme({ persist: true, transition: true })
}
</script>

<template>
    <button
        type="button"
        class="theme-toggle"
        :aria-label="label"
        :title="label"
        :aria-pressed="isDark ? 'true' : 'false'"
        @click="onToggle"
    >
        <span class="theme-toggle__icon" :class="{ 'is-dark': isDark }" aria-hidden="true">
            <svg class="theme-toggle__svg theme-toggle__svg--sun" viewBox="0 0 24 24" focusable="false">
                <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M12 2.5v2.2M12 19.3v2.2M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <svg class="theme-toggle__svg theme-toggle__svg--moon" viewBox="0 0 24 24" focusable="false">
                <path d="M14.5 3a7.5 7.5 0 1 0 6.5 10.8A6.5 6.5 0 0 1 14.5 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
        </span>
    </button>
</template>

<style scoped>
.theme-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 42px;
    block-size: 42px;
    padding: 0;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,.28);
    background: rgba(255,255,255,.08);
    color: #fff;
    cursor: pointer;
    flex: none;
}
.theme-toggle:hover {
    background: rgba(255,255,255,.16);
}
.theme-toggle:focus-visible {
    outline: 3px solid var(--sand, #D7C5A1);
    outline-offset: 2px;
}
.theme-toggle__icon {
    position: relative;
    inline-size: 20px;
    block-size: 20px;
    display: block;
}
.theme-toggle__svg {
    position: absolute;
    inset: 0;
    inline-size: 20px;
    block-size: 20px;
    transition: opacity .22s ease, transform .28s ease;
}
.theme-toggle__svg--sun {
    opacity: 0;
    transform: scale(.65) rotate(-90deg);
}
.theme-toggle__svg--moon {
    opacity: 1;
    transform: scale(1) rotate(0deg);
}
.theme-toggle__icon.is-dark .theme-toggle__svg--sun {
    opacity: 1;
    transform: scale(1) rotate(0deg);
}
.theme-toggle__icon.is-dark .theme-toggle__svg--moon {
    opacity: 0;
    transform: scale(.65) rotate(90deg);
}
:global(.pcdr-prototype .theme-toggle--mobile) {
    border-color: var(--line, #D3DAE6);
    background: var(--surface, #fff);
    color: var(--ink, #14213B);
}
:global(.pcdr-prototype .theme-toggle--mobile:hover) {
    background: color-mix(in srgb, var(--accent, #237E7A) 8%, var(--surface, #fff));
    border-color: color-mix(in srgb, var(--accent, #237E7A) 35%, var(--line, #D3DAE6));
    color: var(--accent, #237E7A);
}
@media (prefers-reduced-motion: reduce) {
    .theme-toggle__svg {
        transition: none;
    }
}
</style>
