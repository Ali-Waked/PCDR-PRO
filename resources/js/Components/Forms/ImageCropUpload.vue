<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Cropper from 'cropperjs'
import UiIcon from '../Dashboard/UiIcon.vue'
import { useLocale } from '../../Composables/useLocale'

const props = defineProps({
    modelValue: { type: [File, Object, String], default: null },
    label: { type: String, default: '' },
    aspectRatio: { type: Number, default: 1 },
    circle: { type: Boolean, default: false },
    outputWidth: { type: Number, default: 512 },
    outputHeight: { type: Number, default: 512 },
    maxSizeMb: { type: Number, default: 2 },
    accept: { type: String, default: 'image/jpeg,image/png,image/webp' },
    previewUrl: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    hint: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue', 'cropped', 'cleared', 'error'])

const { t } = useLocale()

const input = ref(null)
const cropImage = ref(null)
const modalOpen = ref(false)
const processing = ref(false)
const localError = ref('')
const sourceUrl = ref('')
const preview = ref('')
const rotation = ref(0)

let cropper = null
let previousBodyOverflow = ''

const displayUrl = computed(() => preview.value || props.previewUrl || '')

watch(() => props.previewUrl, (next, prev) => {
    // When server avatar URL changes after a successful upload, drop the local
    // blob preview so the actual stored image is displayed.
    if (next && next !== prev && preview.value) {
        cleanupUrl(preview.value)
        preview.value = ''
    }
})
const hintText = computed(() => {
    if (props.hint) {
        return props.hint
    }

    return String(t('image_crop.hint') || '').replace(':size', String(props.maxSizeMb))
})
const roundedClass = computed(() => (props.circle ? 'pc-image-crop__preview--circle' : ''))

const acceptedTypes = computed(() => props.accept
    .split(',')
    .map((value) => value.trim())
    .filter(Boolean))

function supportsWebp() {
    if (typeof document === 'undefined') {
        return false
    }

    const canvas = document.createElement('canvas')
    return canvas.toDataURL('image/webp').startsWith('data:image/webp')
}

function cleanupUrl(url) {
    if (url && url.startsWith('blob:') && typeof URL !== 'undefined') {
        URL.revokeObjectURL(url)
    }
}

function destroyCropper() {
    if (cropper && typeof cropper.destroy === 'function') {
        cropper.destroy()
    }
    cropper = null
    rotation.value = 0
}

function closeModal() {
    modalOpen.value = false
    destroyCropper()
    cleanupUrl(sourceUrl.value)
    sourceUrl.value = ''
    processing.value = false
}

function openFilePicker() {
    if (props.disabled) {
        return
    }
    input.value?.click()
}

function validate(file) {
    if (! acceptedTypes.value.includes(file.type)) {
        localError.value = String(t('image_crop.invalid_type') || '')
        return false
    }

    if (file.size > props.maxSizeMb * 1024 * 1024) {
        localError.value = String(t('image_crop.too_large') || '').replace(':size', String(props.maxSizeMb))
        return false
    }

    return true
}

function buildTemplate() {
    const radius = props.circle ? ' border-radius="50%"' : ''

    return '<cropper-canvas background>'
        + '<cropper-image rotatable scalable translatable></cropper-image>'
        + '<cropper-shade hidden></cropper-shade>'
        + '<cropper-handle action="select" plain></cropper-handle>'
        + `<cropper-selection initial-coverage="0.9" aspect-ratio="${props.aspectRatio}" movable resizable${radius}>`
        + '<cropper-grid role="grid" bordered covered></cropper-grid>'
        + '<cropper-crosshair centered></cropper-crosshair>'
        + '<cropper-handle action="move" theme-color="rgba(255, 255, 255, 0.35)"></cropper-handle>'
        + '<cropper-handle action="n-resize"></cropper-handle>'
        + '<cropper-handle action="e-resize"></cropper-handle>'
        + '<cropper-handle action="s-resize"></cropper-handle>'
        + '<cropper-handle action="w-resize"></cropper-handle>'
        + '<cropper-handle action="ne-resize"></cropper-handle>'
        + '<cropper-handle action="nw-resize"></cropper-handle>'
        + '<cropper-handle action="se-resize"></cropper-handle>'
        + '<cropper-handle action="sw-resize"></cropper-handle>'
        + '</cropper-selection>'
        + '</cropper-canvas>'
}

async function initCropper() {
    destroyCropper()

    if (! cropImage.value) {
        return
    }

    cropper = new Cropper(cropImage.value, { template: buildTemplate() })

    const selection = cropper.getCropperSelection()
    if (selection) {
        selection.aspectRatio = props.aspectRatio
        selection.initialAspectRatio = props.aspectRatio
        selection.initialCoverage = 0.9
        if (props.circle) {
            selection.borderRadius = '50%'
        }
    }

    // Wait for cropper image to be ready, then center/reset selection so the
    // exported crop matches the visible selection (CropperJS v2 async init).
    try {
        const image = cropper.getCropperImage()
        if (image && typeof image.$ready === 'function') {
            await image.$ready()
        }
        image?.$center('contain')
        if (selection && typeof selection.$reset === 'function') {
            selection.$reset()
        }
        if (selection && typeof selection.$render === 'function') {
            selection.$render()
        }
    } catch (e) {
        // Keep modal usable; confirmCrop() will validate selection bounds.
    }
}

async function onFileChange(event) {
    const file = event.target.files?.[0] ?? null
    event.target.value = ''

    if (! file) {
        return
    }

    localError.value = ''
    if (! validate(file)) {
        emit('error', localError.value)
        return
    }

    cleanupUrl(sourceUrl.value)
    sourceUrl.value = URL.createObjectURL(file)
    modalOpen.value = true
    await nextTick()

    previousBodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
}

function zoom(factor) {
    cropper?.getCropperImage()?.$zoom(factor)
}

function rotate() {
    rotation.value = (rotation.value + 90) % 360
    cropper?.getCropperImage()?.$rotate(90)
}

function resetCrop() {
    const image = cropper?.getCropperImage()
    image?.$resetTransform()
    image?.$center('contain')
    const selection = cropper?.getCropperSelection()
    selection?.$reset()
    selection?.$render()
    rotation.value = 0
}

function toBlob(canvas, mime, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob)
            } else {
                reject(new Error('blob'))
            }
        }, mime, quality)
    })
}

async function confirmCrop() {
    const selection = cropper?.getCropperSelection()

    if (! selection) {
        return
    }

    processing.value = true

    try {
        // Ensure selection is initialized and not empty/full-invalid.
        if (typeof selection.$ready === 'function') {
            await selection.$ready()
        }

        const width = Number(selection.width || 0)
        const height = Number(selection.height || 0)
        if (width <= 1 || height <= 1) {
            throw new Error('invalid-selection')
        }

        const canvas = await selection.$toCanvas({
            width: props.outputWidth,
            height: props.outputHeight,
            beforeDraw: (context, target) => {
                if (! props.circle) {
                    return
                }

                context.beginPath()
                context.arc(target.width / 2, target.height / 2, Math.min(target.width, target.height) / 2, 0, Math.PI * 2)
                context.closePath()
                context.clip()
            },
        })

        const mime = supportsWebp() ? 'image/webp' : 'image/jpeg'
        const blob = await toBlob(canvas, mime, 0.85)
        const extension = mime === 'image/webp' ? 'webp' : 'jpg'
        const file = new File([blob], `crop-${Date.now()}.${extension}`, {
            type: mime,
            lastModified: Date.now(),
        })

        cleanupUrl(preview.value)
        preview.value = URL.createObjectURL(file)
        localError.value = ''

        emit('update:modelValue', file)
        emit('cropped', file)
        closeModal()
    } catch (error) {
        processing.value = false
        localError.value = String(t('image_crop.output_failed') || '')
        emit('error', localError.value)
    }
}

function clear() {
    cleanupUrl(preview.value)
    preview.value = ''
    localError.value = ''
    emit('update:modelValue', null)
    emit('cleared')
}

function onKeydown(event) {
    if (event.key === 'Escape' && modalOpen.value && ! processing.value) {
        closeModal()
    }
}

watch(modalOpen, (open) => {
    if (typeof document === 'undefined') {
        return
    }

    if (open) {
        document.addEventListener('keydown', onKeydown)
    } else {
        document.removeEventListener('keydown', onKeydown)
        document.body.style.overflow = previousBodyOverflow
    }
})

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown)
    if (typeof document !== 'undefined') {
        document.body.style.overflow = previousBodyOverflow
    }
    closeModal()
    cleanupUrl(preview.value)
})
</script>

<template>
    <div class="pc-image-crop">
        <span v-if="props.label" class="pc-label">{{ props.label }}</span>

        <div class="pc-image-crop__row">
            <span class="pc-image-crop__preview" :class="roundedClass">
                <img v-if="displayUrl" :src="displayUrl" alt="">
                <UiIcon v-else name="image" :size="26" />
            </span>

            <div class="pc-image-crop__actions">
                <input
                    ref="input"
                    type="file"
                    class="sr-only"
                    :accept="props.accept"
                    :aria-label="props.label || t('image_crop.choose')"
                    :disabled="props.disabled"
                    @change="onFileChange"
                >
                <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" :disabled="props.disabled" @click="openFilePicker">
                    <UiIcon name="image" :size="14" />
                    {{ displayUrl ? t('image_crop.change') : t('image_crop.choose') }}
                </button>
                <button v-if="displayUrl" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="props.disabled" @click="clear">
                    <UiIcon name="trash" :size="14" />
                    {{ t('image_crop.remove') }}
                </button>
                <p v-if="hintText" class="pc-hint">{{ hintText }}</p>
            </div>
        </div>

        <p v-if="localError" class="pc-error" role="alert">{{ localError }}</p>

        <Teleport to="body">
            <div v-if="modalOpen" class="pc-image-crop__backdrop" role="presentation" @click.self="closeModal">
                <div
                    class="pc-image-crop__dialog"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="t('image_crop.title')"
                >
                    <header class="pc-image-crop__head">
                        <div>
                            <h2 class="pc-image-crop__title">{{ t('image_crop.title') }}</h2>
                            <p class="pc-image-crop__subtitle">{{ t('image_crop.subtitle') }}</p>
                        </div>
                        <button type="button" class="pc-icon-btn" :aria-label="t('image_crop.close')" @click="closeModal">
                            <UiIcon name="close" :size="18" />
                        </button>
                    </header>

                    <div class="pc-image-crop__stage">
                        <img ref="cropImage" :src="sourceUrl" alt="" @load="initCropper">
                    </div>

                    <div class="pc-image-crop__tools" role="group" :aria-label="t('image_crop.title')">
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('image_crop.zoom_in')" @click="zoom(1.15)">
                            <UiIcon name="plus" :size="15" />
                            {{ t('image_crop.zoom_in') }}
                        </button>
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('image_crop.zoom_out')" @click="zoom(0.87)">
                            <UiIcon name="minus" :size="15" />
                            {{ t('image_crop.zoom_out') }}
                        </button>
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="rotate">
                            <UiIcon name="refresh" :size="15" />
                            {{ t('image_crop.rotate') }}
                        </button>
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="resetCrop">
                            <UiIcon name="history" :size="15" />
                            {{ t('image_crop.reset') }}
                        </button>
                    </div>

                    <footer class="pc-image-crop__foot">
                        <button type="button" class="pc-btn pc-btn--ghost" :disabled="processing" @click="closeModal">
                            {{ t('image_crop.cancel') }}
                        </button>
                        <button type="button" class="pc-btn pc-btn--primary" :disabled="processing" @click="confirmCrop">
                            {{ processing ? t('image_crop.processing') : t('image_crop.confirm') }}
                        </button>
                    </footer>
                </div>
            </div>
        </Teleport>
    </div>
</template>
