<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import Pagination from '../../../Components/Pagination.vue'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import SmartImage from '../../../Components/Media/SmartImage.vue'
import DirectionalIcon from '../../../Components/Public/DirectionalIcon.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
    albums: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    content: { type: Object, default: () => ({}) },
    meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate, t } = useI18n()
const navigating = ref(false)
const search = ref(String(props.filters?.search || ''))
const category = ref(String(props.filters?.category || ''))
const format = ref(String(props.filters?.format || ''))
let searchTimer = null
let stopStart = null
let stopFinish = null

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : t('ui.gallery_page_title', 'Media Library'))
const description = computed(() => props.meta?.description || site.value?.description || '')

const albums = computed(() => (Array.isArray(props.albums) ? props.albums : []))
const filterOptions = computed(() => props.filters || {})
const categories = computed(() => Array.isArray(filterOptions.value.categories) ? filterOptions.value.categories : [])
const formats = computed(() => Array.isArray(filterOptions.value.formats) ? filterOptions.value.formats : [])
const hasFilters = computed(() => !!(search.value.trim() || category.value || format.value))
const resultCount = computed(() => Number(filterOptions.value.total ?? albums.value.length))

function imageCount(album) {
    return String(t('ui.gallery_image_count', ':count photos'))
        .replaceAll(':count', String(album.imageCount ?? 0))
}

function applyFilters(overrides = {}) {
    const query = {
        q: search.value.trim() || undefined,
        category: category.value || undefined,
        format: format.value || undefined,
        ...overrides,
    }

    Object.keys(query).forEach((key) => {
        if (query[key] === undefined || query[key] === '') delete query[key]
    })

    router.get(localPath('media/albums'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function onSearchInput() {
    if (searchTimer) window.clearTimeout(searchTimer)
    searchTimer = window.setTimeout(() => applyFilters(), 350)
}

function chooseCategory(value) {
    category.value = category.value === value ? '' : value
    applyFilters()
}

function chooseFormat(value) {
    format.value = format.value === value ? '' : value
    applyFilters()
}

function clearFilters() {
    search.value = ''
    category.value = ''
    format.value = ''
    applyFilters({ q: undefined, category: undefined, format: undefined })
}

onMounted(() => {
    stopStart = router.on('start', () => { navigating.value = true })
    stopFinish = router.on('finish', () => { navigating.value = false })
})

onBeforeUnmount(() => {
    if (searchTimer) window.clearTimeout(searchTimer)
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
                                v-model="search"
                                type="search"
                                class="public-gallery__search-input"
                                :placeholder="locale === 'ar' ? 'ابحث في المكتبة الإعلامية...' : 'Search the media library...'"
                                :aria-label="locale === 'ar' ? 'بحث في المكتبة الإعلامية' : 'Search the media library'"
                                @input="onSearchInput"
                                @keydown.enter.prevent="applyFilters()"
                            >
                        </label>
                        <p class="public-gallery__count" aria-live="polite">
                            {{ resultCount }} {{ locale === 'ar' ? 'مادة' : 'items' }}
                        </p>
                        <button
                            v-if="hasFilters"
                            type="button"
                            class="public-gallery__clear"
                            @click="clearFilters"
                        >
                            {{ locale === 'ar' ? 'مسح عوامل التصفية' : 'Clear filters' }}
                        </button>
                    </div>

                    <div v-if="categories.length" class="public-gallery__filters" :aria-label="locale === 'ar' ? 'تصفية حسب الفئة' : 'Filter by category'">
                        <span class="public-gallery__filters-label">{{ locale === 'ar' ? 'الفئة' : 'Category' }}</span>
                        <button
                            v-for="option in categories"
                            :key="`cat-${option.value}`"
                            type="button"
                            class="public-gallery__chip"
                            :class="{ 'is-active': category === option.value }"
                            :aria-pressed="category === option.value"
                            @click="chooseCategory(option.value)"
                        >
                            {{ option.label }}
                            <span class="public-gallery__chip-count">{{ option.count }}</span>
                        </button>
                    </div>

                    <div v-if="formats.length" class="public-gallery__filters" :aria-label="locale === 'ar' ? 'تصفية حسب نوع الوسائط' : 'Filter by media type'">
                        <span class="public-gallery__filters-label">{{ locale === 'ar' ? 'النوع' : 'Type' }}</span>
                        <button
                            v-for="option in formats"
                            :key="`fmt-${option.value}`"
                            type="button"
                            class="public-gallery__chip"
                            :class="{ 'is-active': format === option.value }"
                            :aria-pressed="format === option.value"
                            @click="chooseFormat(option.value)"
                        >
                            {{ option.label }}
                            <span class="public-gallery__chip-count">{{ option.count }}</span>
                        </button>
                    </div>

                    <p v-if="navigating" class="panel public-gallery__status" role="status">{{ t('ui.gallery_loading') }}</p>
                    <p v-else-if="!albums.length && hasFilters" class="panel public-gallery__status" role="status">
                        {{ locale === 'ar' ? 'لا توجد نتائج مطابقة لعوامل التصفية.' : 'No media items match the selected filters.' }}
                    </p>
                    <p v-else-if="!albums.length" class="panel public-gallery__status" role="status">
                        {{ t('ui.gallery_empty_album') }}
                    </p>

                    <div v-else class="public-gallery__grid">
                        <article v-for="album in albums" :key="album.id" class="public-gallery__card">
                            <Link v-if="album.url" :href="album.url" class="public-gallery__link group">
                                <span class="public-gallery__media">
                                    <SmartImage
                                        class="public-gallery__image"
                                        :src="album.cover?.url || ''"
                                        :alt="album.cover?.alt || album.title"
                                        ratio="4 / 3"
                                        :label="album.title"
                                        :watermark="false"
                                    />
                                    <span v-if="album.categoryLabel" class="public-gallery__badge">{{ album.categoryLabel }}</span>
                                    <span v-if="album.isDemo" class="public-gallery__demo">{{ locale === 'ar' ? 'بيانات تجريبية' : 'Demo data' }}</span>
                                </span>
                                <span class="public-gallery__card-body">
                                    <strong>{{ album.title }}</strong>
                                    <span class="public-gallery__description">{{ album.description }}</span>
                                    <small>
                                        <template v-if="album.eventDate">{{ formatDate(album.eventDate) }} · </template>
                                        {{ imageCount(album) }}
                                        <template v-if="album.formatLabel"> · {{ album.formatLabel }}</template>
                                    </small>
                                    <span class="public-gallery__cta">
                                        {{ t('ui.gallery_view_album') }}
                                        <DirectionalIcon :size="15" class="public-gallery__cta-arrow" />
                                    </span>
                                </span>
                            </Link>
                        </article>
                    </div>

                    <Pagination v-if="pagination && Number(pagination.lastPage || 1) > 1" :pagination="pagination" variant="public" />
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
.public-gallery__media { position:relative; display: block; aspect-ratio: 4 / 3; overflow: hidden; background: var(--stage, #16233e); }
.public-gallery__image { block-size: 100%; }
.public-gallery__badge { position:absolute; inset-inline-start:10px; inset-block-start:10px; padding:4px 10px; border-radius:999px; background:rgba(15,23,42,.72); color:#fff; font-size:.74rem; font-weight:700; backdrop-filter:blur(4px); }
.public-gallery__demo { position:absolute; inset-inline-end:10px; inset-block-start:10px; padding:4px 10px; border-radius:999px; background:#b45309; color:#fff; font-size:.72rem; font-weight:800; }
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
.public-gallery__clear { min-height:40px; padding:8px 14px; border:1px solid var(--line); border-radius:999px; background:var(--surface); color:var(--ink); font:inherit; font-weight:700; cursor:pointer; }
.public-gallery__clear:hover { border-color:var(--sand-ink); }
.public-gallery__filters { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:0 0 12px; }
.public-gallery__filters-label { color:var(--ink-soft); font-size:.82rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; }
.public-gallery__chip { display:inline-flex; gap:6px; align-items:center; min-height:36px; padding:6px 12px; border:1px solid var(--line); border-radius:999px; background:var(--surface); color:var(--ink); font:inherit; font-size:.86rem; font-weight:700; cursor:pointer; }
.public-gallery__chip:hover { border-color:var(--sand-ink); }
.public-gallery__chip.is-active { border-color:var(--sand-ink); background:var(--sand-ink); color:#fff; }
.public-gallery__chip-count { display:inline-flex; align-items:center; justify-content:center; min-width:20px; height:20px; padding:0 5px; border-radius:999px; background:color-mix(in srgb,var(--ink) 12%,transparent); font-size:.72rem; }
.public-gallery__chip.is-active .public-gallery__chip-count { background:rgba(255,255,255,.25); }
.public-gallery__link:focus-visible { outline:3px solid var(--sand, #D7C5A1); outline-offset:3px; border-radius:12px; }
</style>
