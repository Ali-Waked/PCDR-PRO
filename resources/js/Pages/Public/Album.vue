<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../Components/Public/PageHero.vue'
import ImagePlaceholder from '../../Components/Media/ImagePlaceholder.vue'
import DirectionalIcon from '../../Components/Public/DirectionalIcon.vue'
import { useI18n } from '../../composables/useI18n'
import '../../../css/pcdr-prototype.css'

const props = defineProps({
    album: { type: Object, required: true },
    relatedAlbums: { type: Array, default: () => [] },
    meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate, t } = useI18n()

const copy = computed(() => ({
    skip: t('ui.gallery_skip', 'Skip to album content'),
    eyebrow: t('ui.gallery', 'Media Library'),
    back: t('ui.gallery_back', 'Back to photo albums'),
    images: t('ui.gallery_photos', 'photos'),
    empty: t('ui.gallery_empty_album', 'No published photos are available in this album yet.'),
    related: t('ui.gallery_related', 'Other albums'),
    open: t('ui.gallery_open_photo', 'Open photo'),
    close: t('ui.gallery_close', 'Close viewer'),
    previous: t('ui.gallery_previous', 'Previous photo'),
    next: t('ui.gallery_next', 'Next photo'),
    counter: t('ui.gallery_counter', 'of'),
    hint: t('ui.gallery_hint', 'Use the arrow keys or swipe to browse the album.'),
    eventDate: t('ui.gallery_event_date', 'Event date'),
    demoWarning: t('ui.gallery_demo_warning', 'Demo data — not verified field data'),
    category: t('ui.gallery_category', 'Category'),
    format: t('ui.gallery_media_format', 'Media type'),
}))
const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : (props.album.title || props.album.caption || copy.value.eyebrow))
const description = computed(() => props.meta?.description || site.value?.description || '')
const eventDate = computed(() => {
    const stored = props.album?.eventDate
    return stored ? formatDate(stored) : (props.album?.dateLabel || '')
})
const bodyHtml = computed(() => (typeof props.album?.body === 'string' ? props.album.body : ''))

const images = computed(() => {
    if (Array.isArray(props.album?.images) && props.album.images.length > 0) {
        return props.album.images
    }

    return props.album?.media?.url
        ? [{
            id: 'cover',
            title: props.album.title,
            caption: props.album.caption,
            media: props.album.media,
        }]
        : []
})

const lightboxIndex = ref(-1)
const touchStartX = ref(0)
const currentImage = computed(() => images.value[lightboxIndex.value] ?? null)

function imageUrl(image) {
    return typeof image?.media?.url === 'string' ? image.media.url : ''
}

function imageAlt(image) {
    return image?.media?.alt || image?.title || image?.caption || props.album.title || ''
}

function imageCaption(image) {
    return image?.caption || image?.title || ''
}

function openLightbox(index) {
    if (index >= 0 && index < images.value.length) {
        lightboxIndex.value = index
    }
}

function closeLightbox() {
    lightboxIndex.value = -1
}

function step(delta) {
    if (images.value.length === 0) {
        return
    }

    const next = lightboxIndex.value + delta
    lightboxIndex.value = (next + images.value.length) % images.value.length
}

function onKeydown(event) {
    if (lightboxIndex.value < 0) {
        return
    }

    if (event.key === 'Escape') {
        closeLightbox()
        return
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault()
        step(direction.value === 'rtl' ? 1 : -1)
    }

    if (event.key === 'ArrowRight') {
        event.preventDefault()
        step(direction.value === 'rtl' ? -1 : 1)
    }
}

function onTouchStart(event) {
    touchStartX.value = event.changedTouches[0]?.clientX ?? 0
}

function onTouchEnd(event) {
    const delta = (event.changedTouches[0]?.clientX ?? 0) - touchStartX.value
    if (Math.abs(delta) > 40) {
        const visualStep = delta < 0 ? 1 : -1
        step(visualStep * (direction.value === 'rtl' ? -1 : 1))
    }
}

watch(lightboxIndex, (index) => {
    if (typeof document === 'undefined') {
        return
    }

    document.body.style.overflow = index >= 0 ? 'hidden' : ''
})

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown)
    if (typeof document !== 'undefined') {
        document.body.style.overflow = ''
    }
})
</script>

<template>
    <div class="pcdr-prototype album-page" :lang="locale" :dir="direction">
        <Head>
            <title>{{ title }}</title>
            <meta name="description" :content="description">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
            <link v-if="props.meta?.canonical" rel="canonical" :href="props.meta.canonical">
            <link rel="alternate" hreflang="ar" :href="props.meta?.alternates?.ar || alternateUrl('ar')">
            <link rel="alternate" hreflang="en" :href="props.meta?.alternates?.en || alternateUrl('en')">
            <link v-if="props.meta?.alternates?.['x-default']" rel="alternate" hreflang="x-default" :href="props.meta.alternates['x-default']">
            <meta name="robots" :content="props.meta?.robots || 'index,follow'">
            <meta property="og:type" :content="props.meta?.og?.type || 'website'">
            <meta property="og:title" :content="props.meta?.og?.title || title">
            <meta property="og:description" :content="props.meta?.og?.description || description">
            <meta property="og:url" :content="props.meta?.og?.url || props.meta?.canonical">
            <meta property="og:locale" :content="props.meta?.og?.locale || locale">
            <meta property="og:site_name" :content="props.meta?.og?.site_name || site?.shortName || 'PCDR'">
            <meta v-if="props.meta?.og?.image" property="og:image" :content="props.meta.og.image">
            <meta v-if="props.meta?.twitter?.card" name="twitter:card" :content="props.meta.twitter.card">
            <meta v-if="props.meta?.twitter?.title" name="twitter:title" :content="props.meta.twitter.title">
            <meta v-if="props.meta?.twitter?.description" name="twitter:description" :content="props.meta.twitter.description">
            <meta v-if="props.meta?.twitter?.image" name="twitter:image" :content="props.meta.twitter.image">
        </Head>

        <ProPrototypeSprite />
        <a class="skip" href="#album-content">{{ copy.skip }}</a>
        <ProTopStrip />
        <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

        <main id="top">
            <PageHero :title="title" compact>
                <template v-if="props.album.description || props.album.shortDescription || props.album.caption" #description>
                    {{ props.album.description || props.album.shortDescription || props.album.caption }}
                </template>
                <template #meta>
                    <p class="album-meta">
                        <span>{{ images.length }} {{ copy.images }}</span>
                        <span v-if="eventDate">· {{ copy.eventDate }}: {{ eventDate }}</span>
                        <span v-if="props.album.categoryLabel">· {{ copy.category }}: {{ props.album.categoryLabel }}</span>
                        <span v-if="props.album.formatLabel">· {{ copy.format }}: {{ props.album.formatLabel }}</span>
                    </p>
                    <p v-if="props.album.isDemo" class="album-demo-badge" role="note">{{ copy.demoWarning }}</p>
                    <Link class="programs-button group" :href="localPath('media/albums')" style="display:inline-flex;align-items:center;gap:.45rem;">
                        <DirectionalIcon direction="back" :size="16" />
                        <span>{{ copy.back }}</span>
                    </Link>
                </template>
            </PageHero>

            <section id="album-content" class="sec album-body" aria-labelledby="album-gallery-title">
                <div class="wrap">
                    <h2 id="album-gallery-title" class="sr-only">{{ title }}</h2>
                    <div v-if="bodyHtml" class="album-body__text" v-html="bodyHtml" />

                    <div v-if="images.length" class="album-grid">
                        <button
                            v-for="(image, index) in images"
                            :key="image.id || index"
                            type="button"
                            class="album-grid__item ph"
                            :class="{ big: index === 0 }"
                            :aria-label="`${copy.open}: ${imageAlt(image)}`"
                            @click="openLightbox(index)"
                        >
                            <img
                                v-if="imageUrl(image)"
                                class="album-grid__image"
                                :src="imageUrl(image)"
                                :alt="imageAlt(image)"
                                loading="lazy"
                                decoding="async"
                            >
                            <ImagePlaceholder
                                v-else
                                class="album-grid__image album-grid__image--empty"
                                :label="imageAlt(image)"
                                compact
                                :watermark="false"
                            />
                            <span class="album-grid__caption">{{ imageCaption(image) || imageAlt(image) }}</span>
                        </button>
                    </div>
                    <p v-else class="panel media-empty" role="status">{{ copy.empty }}</p>
                </div>
            </section>

            <section v-if="relatedAlbums.length" class="sec album-related" aria-labelledby="album-related-title">
                <div class="wrap">
                    <h2 id="album-related-title" class="h2">{{ copy.related }}</h2>
                    <ul class="album-related__list">
                        <li v-for="item in relatedAlbums" :key="item.id || item.key">
                            <Link v-if="item.url" :href="item.url" class="album-related__link">
                                <img
                                    v-if="item.media?.url"
                                    class="album-related__thumb"
                                    :src="item.media.url"
                                    :alt="item.title || item.caption || item.label || ''"
                                    loading="lazy"
                                >
                                <span>{{ item.title || item.caption || item.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />

        <div
            v-if="currentImage"
            class="album-lightbox"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
            @click.self="closeLightbox"
        >
            <button type="button" class="album-lightbox__close" :aria-label="copy.close" @click="closeLightbox">×</button>
            <button type="button" class="album-lightbox__nav album-lightbox__nav--prev" :aria-label="copy.previous" @click="step(-1)">‹</button>

            <figure
                class="album-lightbox__figure"
                @touchstart.passive="onTouchStart"
                @touchend.passive="onTouchEnd"
            >
                <img :src="imageUrl(currentImage)" :alt="imageAlt(currentImage)">
                <figcaption v-if="imageCaption(currentImage)">
                    {{ imageCaption(currentImage) }}
                    <small>{{ lightboxIndex + 1 }} {{ copy.counter }} {{ images.length }}</small>
                </figcaption>
            </figure>

            <button type="button" class="album-lightbox__nav album-lightbox__nav--next" :aria-label="copy.next" @click="step(1)">›</button>
            <p class="album-lightbox__hint">{{ copy.hint }}</p>
        </div>
    </div>
</template>

<style scoped>
.album-meta { display: flex; flex-wrap: wrap; gap: 6px; color: var(--ink-soft); font-size: .9rem; }
.album-demo-badge { display: inline-flex; align-items: center; gap: 6px; margin: 10px 0 0; padding: 6px 12px; border: 1px dashed var(--line); border-radius: 999px; background: var(--sand); color: var(--ink-soft); font-size: .82rem; font-weight: 700; }
.album-body { background: var(--bg); }
.album-body__text { max-width: 76ch; margin-bottom: 22px; line-height: 1.9; }
.album-body__text :deep(img), .album-body__text :deep(iframe) { max-width: 100%; }
.album-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 8px; }
.album-grid__item { position: relative; overflow: hidden; aspect-ratio: 4 / 3; border: 0; padding: 0; cursor: zoom-in; font: inherit; color: #fff; }
.album-grid__item.big { grid-column: span 2; aspect-ratio: 16 / 10; }
.album-grid__image { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.album-grid__image--empty { border-radius: 0; }
.album-grid__caption { position: absolute; inset-block-end: 0; inset-inline: 0; z-index: 2; display: block; padding: 24px 14px 14px; background: linear-gradient(transparent, rgba(8, 13, 26, .72)); font-weight: 700; text-align: start; }
.album-related { background: var(--surface); }
.album-related__list { display: flex; flex-wrap: wrap; gap: 10px; margin: 18px 0 0; padding: 0; list-style: none; }
.album-related__link { display: inline-flex; align-items: center; gap: 10px; padding: 8px 14px; border: 1px solid var(--line); border-radius: 999px; color: inherit; text-decoration: none; }
.album-related__thumb { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }

.album-lightbox {
    position: fixed;
    inset: 0;
    z-index: 100;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    padding: clamp(12px, 3vw, 32px);
    background: rgba(8, 13, 26, .94);
    color: #fff;
}

.album-lightbox__figure { display: grid; gap: 10px; justify-items: center; min-width: 0; margin: 0; max-height: 100%; }
.album-lightbox__figure img { max-width: 100%; max-height: min(76vh, 900px); object-fit: contain; border-radius: 10px; }
.album-lightbox__figure figcaption { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; font-size: .92rem; }
.album-lightbox__figure figcaption small { opacity: .75; }
.album-lightbox__close,
.album-lightbox__nav { width: 44px; height: 44px; border: 1px solid rgba(255, 255, 255, .35); border-radius: 50%; background: transparent; color: #fff; font-size: 1.8rem; line-height: 1; cursor: pointer; }
.album-lightbox__close { position: absolute; inset-block-start: 14px; inset-inline-end: 14px; font-size: 1.5rem; }
.album-lightbox__hint { position: absolute; inset-block-end: 10px; inset-inline: 0; margin: 0; text-align: center; font-size: .78rem; opacity: .7; }

@media (max-width: 700px) {
    .album-grid { grid-template-columns: 1fr 1fr; }
    .album-grid__item.big { grid-column: 1 / -1; }
    .album-lightbox { grid-template-columns: minmax(0, 1fr); }
    .album-lightbox__nav { position: absolute; inset-block-end: 44px; width: 40px; height: 40px; }
    .album-lightbox__nav--prev { inset-inline-start: 18px; }
    .album-lightbox__nav--next { inset-inline-end: 18px; }
    .album-lightbox__figure img { max-height: 70vh; }
}
</style>
