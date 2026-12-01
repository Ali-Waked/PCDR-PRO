<script setup>
import { computed, ref } from 'vue'
import ImageCropUpload from '../../Forms/ImageCropUpload.vue'
import { useLocale } from '../../../Composables/useLocale'

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    options: { type: Array, default: () => [] },
    altText: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue', 'uploaded'])

const { t, localePath } = useLocale()

const processing = ref(false)
const error = ref('')

const selected = computed(() => props.options.find(
    (item) => String(item.id) === String(props.modelValue),
) || null)

const previewUrl = computed(() => selected.value?.url || '')

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
}

async function upload(file) {
    processing.value = true
    error.value = ''

    const body = new FormData()
    body.append('photo', file)
    if (props.altText) {
        body.append('alt_text', props.altText)
    }

    try {
        const response = await fetch(localePath('/admin/board/members/photo'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        })

        if (! response.ok) {
            const payload = await response.json().catch(() => ({}))
            error.value = payload.errors?.photo?.[0]
                || payload.message
                || String(t('image_crop.upload_failed') || '')
            return
        }

        const media = await response.json()
        emit('update:modelValue', media.id)
        emit('uploaded', media)
    } catch (uploadError) {
        error.value = String(t('image_crop.upload_failed') || '')
    } finally {
        processing.value = false
    }
}
</script>

<template>
    <div class="pc-field pc-field--full">
        <ImageCropUpload
            :label="props.label"
            :preview-url="previewUrl"
            :model-value="props.modelValue"
            :aspect-ratio="0.8"
            :output-width="640"
            :output-height="800"
            :max-size-mb="2"
            :disabled="processing"
            @cropped="upload"
            @cleared="$emit('update:modelValue', '')"
        />
        <p v-if="processing" class="pc-hint" role="status">{{ t('image_crop.uploading') }}</p>
        <p v-if="error" class="pc-error" role="alert">{{ error }}</p>
    </div>
</template>
