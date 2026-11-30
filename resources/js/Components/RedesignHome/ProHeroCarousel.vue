<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale } = useI18n()
const content = useHomepageContent(() => props.sections)

const labels = computed(() => (locale.value === 'ar' ? {
    carousel: 'أبرز مشاريع الجمعية',
    pause: 'إيقاف مؤقت للعرض',
    play: 'تشغيل العرض',
    selectSlide: 'اختيار الشريحة',
    slide: 'الشريحة',
    imageUnavailable: 'الصورة غير متاحة',
} : {
    carousel: 'Featured projects',
    pause: 'Pause slideshow',
    play: 'Play slideshow',
    selectSlide: 'Choose a slide',
    slide: 'Slide',
    imageUnavailable: 'Image unavailable',
}))

// The backend decides slide membership from the structure registry. Legacy
// `slide-` keys, CTA controls and duplicated ticker rows are never inferred
// from the public key alone.
const slides = computed(() => content.items('hero').filter((item) => item.slide === true).map((item, index) => ({
    key: content.text(item, 'key', `slide-${index + 1}`),
    label: content.text(item, 'label'),
    title: content.text(item, 'title'),
    body: content.text(item, 'body'),
    motifKey: content.text(item, 'motifKey') || 'm-sun',
    media: content.mediaUrl(item),
    alt: content.mediaAlt(item) || content.text(item, 'title'),
})))

const failedImages = ref({})

function hasImage(slide) {
    return Boolean(slide.media) && failedImages.value[slide.key] !== true
}

function imageFailed(slide) {
    failedImages.value[slide.key] = true
}

const current = ref(0)
const previous = ref(null)
const playing = ref(true)
const reduced = ref(false)
const readyImages = ref({})
let timer = null
let touchStart = null
let transitionToken = 0

function normalizeIndex(index, length = slides.value.length) {
    if (!length) {
        return 0
    }
    return (index + length) % length
}

function imageReady(slide) {
    return !slide?.media || readyImages.value[slide.key] === true || failedImages.value[slide.key] === true
}

function preloadSlide(slide) {
    if (!slide?.media || readyImages.value[slide.key] || failedImages.value[slide.key]) {
        return Promise.resolve()
    }

    return new Promise((resolve) => {
        const img = new Image()
        img.decoding = 'async'

        const finish = (ok) => {
            if (ok) {
                readyImages.value = { ...readyImages.value, [slide.key]: true }
            } else {
                failedImages.value = { ...failedImages.value, [slide.key]: true }
            }
            resolve()
        }

        img.onload = async () => {
            if (typeof img.decode === 'function') {
                try {
                    await img.decode()
                } catch {
                    // A decoded bitmap is preferred, but load success is sufficient.
                }
            }
            finish(true)
        }
        img.onerror = () => finish(false)
        img.src = slide.media

        if (img.complete && img.naturalWidth > 0) {
            finish(true)
        }
    })
}

function preloadUpcoming() {
    const list = slides.value
    if (!list.length) {
        return
    }

    const next = list[normalizeIndex(current.value + 1)]
    const afterNext = list[normalizeIndex(current.value + 2)]
    void preloadSlide(next)
    if (afterNext && afterNext.key !== next?.key) {
        void preloadSlide(afterNext)
    }
}

watch(slides, (value) => {
    failedImages.value = {}
    readyImages.value = {}
    previous.value = null
    current.value = value.length ? Math.min(current.value, value.length - 1) : 0
    if (value[current.value]) {
        void preloadSlide(value[current.value]).then(preloadUpcoming)
    }
}, { immediate: true })

async function show(index) {
    const list = slides.value
    if (!list.length) {
        return
    }

    const nextIndex = normalizeIndex(index, list.length)
    if (nextIndex === current.value) {
        return
    }

    const target = list[nextIndex]
    const token = ++transitionToken
    await preloadSlide(target)
    if (token !== transitionToken || !slides.value.some((slide) => slide.key === target.key)) {
        return
    }

    previous.value = current.value
    current.value = nextIndex
    preloadUpcoming()

    window.setTimeout(() => {
        if (previous.value === nextIndex || current.value !== nextIndex) {
            return
        }
        previous.value = null
    }, reduced.value ? 0 : 950)
}

function stopTimer() {
    if (timer !== null) {
        clearInterval(timer)
        timer = null
    }
}

function startTimer() {
    stopTimer()
    if (!playing.value || reduced.value || slides.value.length < 2) {
        return
    }
    timer = setInterval(() => {
        void show(current.value + 1)
    }, 6500)
}

function toggle() {
    playing.value = !playing.value
    startTimer()
}

function select(index) {
    void show(index)
    if (playing.value) {
        startTimer()
    }
}

function onKeydown(event) {
    if (event.key === 'ArrowLeft') {
        void show(current.value + 1)
    } else if (event.key === 'ArrowRight') {
        void show(current.value - 1)
    }
}

function onTouchStart(event) {
    touchStart = event.touches[0]?.clientX ?? null
}

function onTouchEnd(event) {
    if (touchStart === null) {
        return
    }
    const distance = (event.changedTouches[0]?.clientX ?? touchStart) - touchStart
    touchStart = null
    if (Math.abs(distance) > 50) {
        void show(current.value + (distance < 0 ? 1 : -1))
        if (playing.value) {
            startTimer()
        }
    }
}

onMounted(() => {
    reduced.value = typeof window !== 'undefined'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    playing.value = !reduced.value
    preloadUpcoming()
    startTimer()
})
onBeforeUnmount(() => {
    transitionToken += 1
    stopTimer()
})
</script>

<template>
    <section
        v-if="slides.length"
        class="hero"
        aria-roledescription="carousel"
        :aria-label="labels.carousel"
        tabindex="0"
        @keydown="onKeydown"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <div
            v-for="(slide, index) in slides"
            :key="slide.key || `slide-${index}`"
            class="slide"
            :class="[{ on: current === index, prev: previous === index, ready: imageReady(slide) }, `s${(index % 5) + 1}`]"
            aria-roledescription="slide"
            :aria-hidden="current === index ? 'false' : 'true'"
        >
            <img
                v-if="hasImage(slide)"
                class="hero__image"
                :src="slide.media"
                :alt="slide.alt"
                :loading="index === 0 ? 'eager' : 'lazy'"
                :fetchpriority="index === 0 ? 'high' : 'auto'"
                decoding="async"
                @load="readyImages = { ...readyImages, [slide.key]: true }"
                @error="imageFailed(slide)"
            >
            <span v-else-if="slide.media" class="hero__image-fallback">{{ labels.imageUnavailable }}</span>
            <svg class="motif" aria-hidden="true"><use :href="`#${slide.motifKey}`" /></svg>
            <div class="wrap cap">
                <span v-if="slide.label" class="tag">{{ slide.label }}</span>
                <component :is="index === 0 ? 'h1' : 'h2'" v-if="slide.title">{{ slide.title }}</component>
                <p v-if="slide.body">{{ slide.body }}</p>
            </div>
        </div>

        <div class="ctl">
            <div class="wrap">
                <button
                    class="pp"
                    type="button"
                    :class="{ paused: !playing }"
                    :aria-label="playing ? labels.pause : labels.play"
                    @click="toggle"
                >
                    <svg class="ps" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1" /><rect x="14" y="5" width="4" height="14" rx="1" /></svg>
                    <svg class="pl" aria-hidden="true"><use href="#i-play" /></svg>
                </button>
                <div class="bars" role="group" :aria-label="labels.selectSlide">
                    <button
                        v-for="(slide, index) in slides"
                        :key="slide.key || `bar-${index}`"
                        type="button"
                        :aria-label="`${labels.slide} ${index + 1}`"
                        :aria-current="current === index ? 'true' : 'false'"
                        @click="select(index)"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
