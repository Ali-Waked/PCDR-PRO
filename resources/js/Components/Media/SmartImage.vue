<script setup>
import { computed, ref, watch } from 'vue'
import ImagePlaceholder from './ImagePlaceholder.vue'

const props = defineProps({
    src: { type: String, default: '' },
    alt: { type: String, default: '' },
    ratio: { type: String, default: '16 / 10' },
    eager: { type: Boolean, default: false },
    sizes: { type: String, default: '' },
    imgClass: { type: [String, Array, Object], default: '' },
    label: { type: String, default: '' },
    watermark: { type: Boolean, default: true },
    shimmer: { type: Boolean, default: true },
})

const failed = ref(false)
const loaded = ref(false)

const hasSource = computed(() => String(props.src || '').trim() !== '')
const showImage = computed(() => hasSource.value && ! failed.value)
const showPlaceholder = computed(() => ! showImage.value || ! loaded.value)

watch(() => props.src, () => {
    failed.value = false
    loaded.value = false
})
</script>

<template>
    <div
        class="smart-image"
        :class="{ 'is-ready': showImage && loaded }"
        :style="ratio ? { '--si-ratio': ratio } : undefined"
    >
        <ImagePlaceholder
            v-if="showPlaceholder"
            class="smart-image__placeholder"
            :label="label || alt"
            :watermark="watermark"
            :shimmer="shimmer"
        />

        <img
            v-if="showImage"
            class="smart-image__img"
            :class="imgClass"
            :src="src"
            :alt="alt"
            :sizes="sizes || undefined"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
            @load="loaded = true"
            @error="failed = true"
        >
    </div>
</template>

<style scoped>
.smart-image {
    position: relative;
    display: block;
    inline-size: 100%;
    block-size: 100%;
    overflow: hidden;
    aspect-ratio: var(--si-ratio, auto);
}

.smart-image__placeholder {
    position: absolute;
    inset: 0;
}

.smart-image__img {
    position: absolute;
    inset: 0;
    display: block;
    inline-size: 100%;
    block-size: 100%;
    object-fit: cover;
    opacity: 0;
    transition: opacity .35s ease;
}

.smart-image.is-ready .smart-image__img {
    opacity: 1;
}

@media (prefers-reduced-motion: reduce) {
    .smart-image__img {
        transition: none;
    }
}
</style>
