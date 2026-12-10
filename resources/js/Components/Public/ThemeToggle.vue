<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
    locale: { type: String, default: 'ar' },
})

const STORAGE_KEY = 'pcdr-theme'
const choice = ref('system')

const labels = computed(() => props.locale === 'ar' ? {
    group: 'مظهر الموقع',
    light: 'فاتح',
    dark: 'داكن',
    system: 'حسب الجهاز',
} : {
    group: 'Site appearance',
    light: 'Light',
    dark: 'Dark',
    system: 'System',
})

const options = computed(() => ([
    { value: 'light', label: labels.value.light, icon: 'sun' },
    { value: 'dark', label: labels.value.dark, icon: 'moon' },
    { value: 'system', label: labels.value.system, icon: 'monitor' },
]))

function applyTheme(value) {
    if (typeof document === 'undefined') return
    const root = document.documentElement
    if (value === 'light' || value === 'dark') {
        root.setAttribute('data-theme', value)
        root.style.colorScheme = value
    } else {
        root.removeAttribute('data-theme')
        root.style.colorScheme = 'light dark'
    }
}

function setTheme(value) {
    choice.value = value
    applyTheme(value)
    try { localStorage.setItem(STORAGE_KEY, value) } catch (e) {}
}

let media = null
function onSystemChange() {
    if (choice.value === 'system') applyTheme('system')
}

onMounted(() => {
    try {
        const saved = localStorage.getItem(STORAGE_KEY)
        if (saved === 'light' || saved === 'dark' || saved === 'system') {
            choice.value = saved
        }
    } catch (e) {}
    applyTheme(choice.value)
    if (typeof window.matchMedia === 'function') {
        media = window.matchMedia('(prefers-color-scheme: dark)')
        if (typeof media.addEventListener === 'function') media.addEventListener('change', onSystemChange)
        else media.addListener(onSystemChange)
    }
})

onBeforeUnmount(() => {
    if (media) {
        if (typeof media.removeEventListener === 'function') media.removeEventListener('change', onSystemChange)
        else media.removeListener(onSystemChange)
    }
})
</script>

<template>
    <div class="theme-toggle" role="group" :aria-label="labels.group">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            class="theme-toggle__btn"
            :class="{ 'is-active': choice === option.value }"
            :aria-pressed="choice === option.value"
            :aria-label="option.label"
            :title="option.label"
            @click="setTheme(option.value)"
        >
            <svg v-if="option.icon === 'sun'" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M12 2.5v2.2M12 19.3v2.2M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <svg v-else-if="option.icon === 'moon'" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M14.5 3a7.5 7.5 0 1 0 6.5 10.8A6.5 6.5 0 0 1 14.5 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
            <svg v-else viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <rect x="3" y="4" width="18" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M8 20h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <span class="theme-toggle__label">{{ option.label }}</span>
        </button>
    </div>
</template>

<style scoped>
.theme-toggle {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,.22);
    background: rgba(255,255,255,.08);
    color: #fff;
}
.theme-toggle__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-inline-size: 36px;
    min-block-size: 36px;
    padding: 0 8px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: inherit;
    cursor: pointer;
    font: 600 12px/1 inherit;
}
.theme-toggle__btn svg {
    inline-size: 18px;
    block-size: 18px;
    flex: none;
}
.theme-toggle__btn.is-active {
    background: rgba(255,255,255,.2);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.18);
}
.theme-toggle__btn:focus-visible {
    outline: 3px solid var(--sand, #D7C5A1);
    outline-offset: 2px;
}
.theme-toggle__label {
    display: none;
}
@media (min-width: 1200px) {
    .theme-toggle__label { display: inline; }
}
@media (prefers-reduced-motion: no-preference) {
    .theme-toggle__btn { transition: background-color .2s ease, color .2s ease; }
}
</style>
