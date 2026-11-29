<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import Pagination from '../../../Components/Pagination.vue'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
    albums: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    content: { type: Object, default: () => ({}) },
    meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate, t } = useI18n()
const navigating = ref(false)
let stopStart = null
let stopFinish = null

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : t('ui.gallery_page_title', 'Photo albums'))
const description = computed(() => props.meta?.description || site.value?.description || '')
const albums = computed(() => (Array.isArray(props.albums) ? props.albums : []))

function imageCount(album) {
    return String(t('ui.gallery_image_count', ':count photos'))
        .replaceAll(':count', String(album.imageCount ?? 0))
}

onMounted(() => {
    stopStart = router.on('start', () => { navigating.value = true })
    stopFinish = router.on('finish', () => { navigating.value = false })
})

onBeforeUnmount(() => {
    stopStart?.()
    stopFinish?.()
})
</script>

<template>
    <div class="pcdr-prototype public-gallery" :lang="locale" :dir="direction">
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
        <a class="skip" href="#gallery-content">{{ t('ui.gallery_skip', 'Skip to album content') }}</a>
        <ProTopStrip />
        <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

        <main id="top">
            <section class="sec public-gallery__hero" aria-labelledby="public-gallery-title">
                <div class="wrap">
                    <p class="eyebrow"><b>{{ String(albums.length).padStart(2, '0') }}</b> {{ t('ui.gallery') }}</p>
                    <h1 id="public-gallery-title" class="h2">{{ title }}</h1>
                    <div class="deco" aria-hidden="true" />
                    <p class="public-gallery__lede">{{ description }}</p>
                </div>
            </section>

            <section id="gallery-content" class="sec public-gallery__body" aria-labelledby="public-gallery-list-title">
                <div class="wrap">
                    <h2 id="public-gallery-list-title" class="sr-only">{{ title }}</h2>

                    <p v-if="navigating" class="panel public-gallery__status" role="status">{{ t('ui.gallery_loading') }}</p>
                    <p v-else-if="!albums.length" class="panel public-gallery__status" role="status">
                        {{ t('ui.gallery_empty_album') }}
                    </p>

                    <div v-else class="public-gallery__grid">
                        <article v-for="album in albums" :key="album.id" class="public-gallery__card">
                            <Link v-if="album.url" :href="album.url" class="public-gallery__link">
                                <span class="public-gallery__media">
                                    <img
                                        v-if="album.cover?.url"
                                        :src="album.cover.url"
                                        :alt="album.cover.alt || album.title"
                                        loading="lazy"
                                    >
                                </span>
                                <span class="public-gallery__card-body">
                                    <strong>{{ album.title }}</strong>
                                    <span class="public-gallery__description">{{ album.description }}</span>
                                    <small>
                                        <template v-if="album.eventDate">{{ formatDate(album.eventDate) }} · </template>
                                        {{ imageCount(album) }}
                                    </small>
                                    <span class="public-gallery__cta">{{ t('ui.gallery_view_album') }} →</span>
                                </span>
                            </Link>
                        </article>
                    </div>

                    <Pagination :pagination="pagination" variant="public" />
                </div>
            </section>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />
    </div>
</template>

<style scoped>
.public-gallery__hero { background: var(--brand-hero); color: var(--on-deep); }
.public-gallery__hero .eyebrow, .public-gallery__hero .h2 { color: var(--on-deep); }
.public-gallery__hero .eyebrow b { color: var(--sand); }
.public-gallery__lede { max-width: 72ch; margin-top: 18px; color: var(--on-deep-soft); font-size: clamp(16px, 2.2vw, 19px); }
.public-gallery__body { background: var(--bg); }
.public-gallery__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 18px; }
.public-gallery__card { overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); box-shadow: var(--shadow); }
.public-gallery__link { display: grid; color: inherit; text-decoration: none; }
.public-gallery__media { display: block; aspect-ratio: 4 / 3; overflow: hidden; background: var(--sand); }
.public-gallery__media img { width: 100%; height: 100%; object-fit: cover; }
.public-gallery__card-body { display: grid; gap: 8px; padding: 18px; }
.public-gallery__card-body strong { font: 800 1.1rem/1.4 var(--f-head); }
.public-gallery__description { color: var(--ink-soft); font-size: .92rem; line-height: 1.7; }
.public-gallery__card-body small { color: var(--ink-soft); }
.public-gallery__cta { color: var(--sand-ink); font-weight: 700; }
.public-gallery__status { padding: 24px; }
</style>
