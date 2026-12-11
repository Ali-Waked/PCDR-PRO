<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import Pagination from '../../../Components/Pagination.vue'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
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
    : t('ui.gallery_page_title', 'Media Library'))
const description = computed(() => props.meta?.description || site.value?.description || '')
const query = ref('')

const albums = computed(() => (Array.isArray(props.albums) ? props.albums : []))
const normalizedQuery = computed(() => query.value.trim().toLocaleLowerCase())
const filteredAlbums = computed(() => {
    if (!normalizedQuery.value) return albums.value
    return albums.value.filter((album) => {
        const hay = [album?.title, album?.description, album?.caption]
            .filter((v) => typeof v === 'string' && v.trim())
            .join(' ')
            .toLocaleLowerCase()
        return hay.includes(normalizedQuery.value)
    })
})
const hasQuery = computed(() => normalizedQuery.value.length > 0)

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
            <PageHero :title="title">
                <template #description>{{ description }}</template>
            </PageHero>

            <section id="gallery-content" class="sec public-gallery__body" aria-labelledby="public-gallery-list-title">
                <div class="wrap">
                    <h2 id="public-gallery-list-title" class="sr-only">{{ title }}</h2>

                    <div class="public-gallery__toolbar">
                        <label class="public-gallery__search">
                            <span class="sr-only">{{ t('ui.search') || (locale === 'ar' ? 'بحث' : 'Search') }}</span>
                            <input
                                v-model="query"
                                type="search"
                                class="public-gallery__search-input"
                                :placeholder="locale === 'ar' ? 'ابحث في المكتبة الإعلامية...' : 'Search the media library...'"
                                :aria-label="locale === 'ar' ? 'بحث في المكتبة الإعلامية' : 'Search the media library'"
                            >
                        </label>
                        <p class="public-gallery__count" aria-live="polite">
                            {{ filteredAlbums.length }} / {{ albums.length }}
                        </p>
                    </div>

                    <p v-if="navigating" class="panel public-gallery__status" role="status">{{ t('ui.gallery_loading') }}</p>
                    <p v-else-if="!albums.length" class="panel public-gallery__status" role="status">
                        {{ t('ui.gallery_empty_album') }}
                    </p>
                    <p v-else-if="hasQuery && !filteredAlbums.length" class="panel public-gallery__status" role="status">
                        {{ locale === 'ar' ? 'لا توجد نتائج مطابقة لبحثك.' : 'No media items match your search.' }}
                    </p>

                    <div v-else class="public-gallery__grid">
                        <article v-for="album in filteredAlbums" :key="album.id" class="public-gallery__card">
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

                    <Pagination v-if="!hasQuery" :pagination="pagination" variant="public" />
                </div>
            </section>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />
    </div>
</template>

<style scoped>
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
.public-gallery__toolbar { display:flex; gap:12px; align-items:center; justify-content:space-between; margin:0 0 16px; flex-wrap:wrap; }
.public-gallery__search { flex:1 1 260px; max-width:520px; }
.public-gallery__search-input { width:100%; min-height:44px; padding:10px 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink); font:inherit; }
.public-gallery__search-input:focus-visible { outline:3px solid var(--sand, #D7C5A1); outline-offset:2px; }
.public-gallery__count { margin:0; color:var(--ink-soft); font-weight:700; }
.public-gallery__link:focus-visible { outline:3px solid var(--sand, #D7C5A1); outline-offset:3px; border-radius:12px; }
@media (prefers-reduced-motion: reduce) { .public-gallery__media img { transition:none; } }
</style>
