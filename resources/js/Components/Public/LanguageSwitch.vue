<script setup>
import { LANGUAGE_OPTIONS } from '../../Support/languageSwitcher'

defineProps({
    locale: { type: String, required: true },
    alternateUrl: { type: Function, required: true },
    label: { type: String, default: 'Language' },
})

const emit = defineEmits(['navigate'])
</script>

<template>
    <div class="lang-switch" role="group" :aria-label="label">
        <a
            v-for="option in LANGUAGE_OPTIONS"
            :key="option.code"
            :href="alternateUrl(option.code)"
            :lang="option.lang"
            :hreflang="option.lang"
            :aria-label="`${option.label} — ${option.ariaLabel}`"
            :aria-current="locale === option.code ? 'page' : undefined"
            :data-lang="option.code"
            @click="emit('navigate')"
        >{{ option.label }}</a>
    </div>
</template>
