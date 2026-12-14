<script setup>
import { computed, ref, useId, watch } from 'vue'
import ModalShell from '../Dashboard/ModalShell.vue'
import UiIcon from '../Dashboard/UiIcon.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    open: { type: Boolean, default: false },
    url: { type: String, default: '' },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
})

const emit = defineEmits(['close'])
const { locale } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)
const generatedId = useId()
const titleId = `pc-map-preview-title-${generatedId}`
const loading = ref(true)

watch(() => [props.open, props.url], () => {
    loading.value = true
}, { deep: true })

function onLoad() {
    loading.value = false
}
</script>

<template>
    <ModalShell
        :open="open"
        :labelledby="titleId"
        panel-class="pc-modal pc-modal--map-preview"
        initial-focus=".pc-map-preview-close"
        @close="emit('close')"
    >
        <div class="pc-modal__head">
            <div class="pc-form-dialog__heading">
                <h2 :id="titleId" class="pc-modal__title">
                    {{ title || tr('معاينة الخريطة', 'Map preview') }}
                </h2>
                <p class="pc-modal__subtitle">
                    {{ subtitle || tr('هذه معاينة للقراءة فقط ولا تفتح نموذج التعديل.', 'This is a read-only preview and does not open the editor.') }}
                </p>
            </div>
            <div class="pc-form-actions">
                <a
                    v-if="url"
                    :href="url"
                    target="_blank"
                    rel="noopener"
                    class="pc-btn pc-btn--ghost pc-btn--sm"
                >
                    <UiIcon name="link" :size="15" />
                    {{ tr('فتح في تبويب جديد', 'Open in a new tab') }}
                </a>
                <button
                    type="button"
                    class="pc-icon-button pc-map-preview-close"
                    :aria-label="tr('إغلاق', 'Close')"
                    @click="emit('close')"
                >
                    <UiIcon name="close" :size="16" />
                </button>
            </div>
        </div>

        <div class="pc-modal__body">
            <div class="pc-map-preview-bar">
                <span class="pc-badge pc-badge--teal">
                    <UiIcon name="eye" :size="13" />
                    {{ tr('معاينة مباشرة', 'Live preview') }}
                </span>
                <p class="pc-map-preview-hint">
                    {{ tr('تشمل المعاينة الطبقات والمرفقات والملف الثابت حسب إعدادات الخريطة.', 'The preview includes layers, attachments, and the static file based on the map settings.') }}
                </p>
            </div>

            <div v-if="loading" class="pc-map-preview-loading" role="status">
                {{ tr('جارٍ تحميل المعاينة…', 'Loading preview…') }}
            </div>
            <iframe
                v-if="url"
                :src="url"
                class="pc-map-preview-frame"
                :title="tr('معاينة الخريطة', 'Map preview')"
                loading="lazy"
                @load="onLoad"
            />
            <p v-else class="pc-empty">{{ tr('لا يتوفر رابط معاينة لهذه الخريطة.', 'No preview URL is available for this map.') }}</p>
        </div>
    </ModalShell>
</template>
