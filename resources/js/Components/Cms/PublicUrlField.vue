<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue'
import { useI18n } from '../../composables/useI18n'
import { generateSlug, normalizeSlug } from '../../Support/slug'

const props = defineProps({
    modelValue: { type: String, default: '' },
    titles: { type: Object, default: () => ({ ar: '', en: '' }) },
    pathPrefix: { type: String, required: true },
    locales: { type: Array, default: () => ['ar', 'en'] },
    activeLocale: { type: String, default: '' },
    errors: { type: Object, default: () => ({}) },
    disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const { t, locale } = useI18n()
const generatedId = useId()
const inputId = computed(() => `public-url-${generatedId}`)
const input = ref(null)

const generated = computed(() => generateSlug(props.titles?.en, props.titles?.ar))

function isCustomValue(value) {
    const normalized = normalizeSlug(value)
    return normalized !== '' && normalized !== generated.value
}

const isCustom = ref(isCustomValue(props.modelValue))
const draft = ref(normalizeSlug(props.modelValue) || generated.value)

const previewSlug = computed(() => normalizeSlug(draft.value) || normalizeSlug(props.modelValue) || generated.value)

const pathFor = (code) => `/${code}/${props.pathPrefix}/${previewSlug.value || '…'}`

const errorFor = (code) => props.errors?.[code] || ''

watch(() => props.modelValue, (value) => {
    if (! isCustom.value) {
        draft.value = normalizeSlug(value) || generated.value
    }
})

watch(generated, (value) => {
    if (! isCustom.value && value !== normalizeSlug(props.modelValue)) {
        draft.value = value
        emit('update:modelValue', value)
    }
})

function emitValue(value) {
    if (value !== normalizeSlug(props.modelValue)) {
        emit('update:modelValue', value)
    }
}

function startCustomizing() {
    isCustom.value = true
    draft.value = normalizeSlug(props.modelValue) || generated.value
    nextTick(() => input.value?.focus())
}

function regenerate() {
    isCustom.value = false
    draft.value = generated.value
    emitValue(generated.value)
}

function onInput(event) {
    const normalized = normalizeSlug(event.target.value)
    draft.value = normalized
    emitValue(normalized)
}
</script>

<template>
    <div class="public-url" :class="{ 'is-disabled': disabled }">
        <div class="public-url__head">
            <span class="pc-field__label">{{ t('ui.public_url') }}</span>
            <span class="public-url__mode" :class="isCustom ? 'is-custom' : 'is-auto'">
                {{ isCustom ? t('ui.public_url_custom') : t('ui.public_url_auto') }}
            </span>
        </div>

        <p class="pc-field__hint">
            {{ isCustom ? t('ui.public_url_customizing_help') : t('ui.public_url_help') }}
        </p>

        <div v-if="isCustom" class="public-url__editor">
            <input
                :id="inputId"
                ref="input"
                class="pc-input"
                type="text"
                dir="ltr"
                autocomplete="off"
                spellcheck="false"
                :value="draft"
                :disabled="disabled"
                :aria-invalid="Object.values(errors).some(Boolean) ? 'true' : undefined"
                @input="onInput"
            >
            <button
                type="button"
                class="pc-btn pc-btn--secondary pc-btn--sm"
                :disabled="disabled"
                @click="regenerate"
            >
                {{ t('ui.public_url_regenerate') }}
            </button>
        </div>

        <div v-else class="public-url__actions">
            <button
                type="button"
                class="pc-btn pc-btn--secondary pc-btn--sm"
                :disabled="disabled"
                @click="startCustomizing"
            >
                {{ t('ui.public_url_edit') }}
            </button>
        </div>

        <div class="public-url__previews" :aria-label="t('ui.public_url_preview')">
            <div
                v-for="code in locales"
                :key="`url-${code}`"
                class="public-url__preview"
                :class="{ 'is-current': code === (activeLocale || locale) }"
            >
                <span class="public-url__locale">{{ code.toUpperCase() }}</span>
                <code class="public-url__path" dir="ltr">{{ pathFor(code) }}</code>
            </div>
        </div>

        <template v-for="code in locales" :key="`url-error-${code}`">
            <span v-if="errorFor(code)" class="pc-error" role="alert">{{ errorFor(code) }}</span>
        </template>
    </div>
</template>

<style scoped>
.public-url {
    display: grid;
    gap: 8px;
}

.public-url__head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.public-url__mode {
    display: inline-flex;
    align-items: center;
    min-block-size: 24px;
    padding-inline: 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    line-height: 1;
    white-space: nowrap;
}

.public-url__mode.is-auto {
    background: var(--pc-primary-soft, #e6eef6);
    color: var(--pc-primary, #1f3a5f);
}

.public-url__mode.is-custom {
    background: var(--pc-info-soft, #e7f2fb);
    color: var(--pc-info-ink, #15506f);
}

.public-url__editor {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.public-url__editor .pc-input {
    flex: 1 1 220px;
    min-inline-size: 0;
}

.public-url__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.public-url__previews {
    display: grid;
    gap: 6px;
}

.public-url__preview {
    display: flex;
    align-items: center;
    gap: 8px;
    min-inline-size: 0;
    padding: 8px 10px;
    border: 1px solid var(--pc-border, #dbe3ec);
    border-radius: 10px;
    background: var(--pc-bg, #f7f9fc);
}

.public-url__preview.is-current {
    border-color: var(--pc-primary, #1f3a5f);
}

.public-url__locale {
    flex: 0 0 auto;
    min-inline-size: 34px;
    padding: 2px 6px;
    border-radius: 6px;
    background: var(--pc-navy-soft, #e6eef6);
    color: var(--pc-navy, #1f3a5f);
    font-size: 11px;
    font-weight: 800;
    text-align: center;
}

.public-url__path {
    min-inline-size: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 13px;
    color: var(--pc-ink, #1a2433);
}

.public-url.is-disabled {
    opacity: .7;
}
</style>
