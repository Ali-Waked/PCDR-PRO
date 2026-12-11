<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    section: { type: Object, default: null },
    sectionNumber: { type: String, default: '' },
})

const { locale, direction, localPath, t, formatDate } = useI18n()
const isAr = computed(() => locale.value === 'ar')

const featured = computed(() => props.data?.featured && props.data.featured.title ? props.data.featured : null)
const latest = computed(() => Array.isArray(props.data?.latest) ? props.data.latest.filter((i) => i && i.title) : [])
const indicators = computed(() => Array.isArray(props.data?.indicators) ? props.data.indicators.filter((i) => i && (i.label || i.title) && (i.value !== null && i.value !== undefined && i.value !== '')) : [])
const counts = computed(() => props.data?.counts || {})

const hasReports = computed(() => !!featured.value || latest.value.length > 0 || Number(counts.value.reports || 0) > 0)
const hasIndicators = computed(() => indicators.value.length > 0 || Number(counts.value.indicators || 0) > 0)
const hasMaps = computed(() => Number(counts.value.maps || 0) > 0)
const hasAny = computed(() => hasReports.value || hasIndicators.value || hasMaps.value || Number(counts.value.publications || 0) > 0)

const categoryMeta = {
    reports: {
        title: () => t('ui.knowledge_center.reports_title', isAr.value ? 'الدراسات والتقارير' : 'Reports & Studies'),
        description: () => t('ui.knowledge_center.reports_desc', ''),
        icon: 'doc',
        defaultHref: () => localPath('reports'),
    },
    publications: {
        title: () => t('ui.knowledge_center.publications_title', isAr.value ? 'المنشورات' : 'Publications'),
        description: () => t('ui.knowledge_center.publications_desc', ''),
        icon: 'book',
        defaultHref: () => localPath('reports'),
    },
    indicators: {
        title: () => t('ui.knowledge_center.indicators_title', isAr.value ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators'),
        description: () => t('ui.knowledge_center.indicators_desc', ''),
        icon: 'chart',
        defaultHref: () => localPath('information-center') + '#center-indicators',
    },
    maps: {
        title: () => t('ui.knowledge_center.maps_title', isAr.value ? 'الخرائط التفاعلية' : 'Interactive Maps'),
        description: () => t('ui.knowledge_center.maps_desc', ''),
        icon: 'map',
        defaultHref: () => localPath('information-center') + '#center-maps',
    },
}

const categories = computed(() => {
    const backendCards = Array.isArray(props.data?.cards) ? props.data.cards : null
    const source = backendCards && backendCards.length
        ? backendCards
        : [
            { key: 'reports', href: localPath('reports'), count: Number(counts.value.reports || 0) },
            { key: 'publications', href: localPath('reports'), count: Number(counts.value.publications || 0) },
            { key: 'indicators', href: localPath('information-center') + '#center-indicators', count: Number(counts.value.indicators || 0) },
            { key: 'maps', href: localPath('information-center') + '#center-maps', count: Number(counts.value.maps || 0) },
        ]

    return source
        .map((card) => {
            const meta = categoryMeta[card.key]
            if (!meta) return null
            return {
                key: card.key,
                title: meta.title(),
                description: meta.description(),
                count: Number(card.count ?? counts.value[card.key] ?? 0),
                href: card.href || meta.defaultHref(),
                icon: meta.icon,
            }
        })
        .filter(Boolean)
})

const visibleCategories = computed(() => categories.value)

const heading = computed(() => {
    const v = props.section && typeof props.section.title === 'string' ? props.section.title.trim() : ''
    return v || t('ui.knowledge_center.title', isAr.value ? 'مركز المعرفة الإنسانية' : 'Humanitarian Knowledge Center')
})
const eyebrowLabel = computed(() => {
    const v = props.section && typeof props.section.eyebrow === 'string' ? props.section.eyebrow.trim() : ''
    return v || t('ui.knowledge_center.eyebrow', isAr.value ? 'المعرفة والبيانات' : 'Knowledge & data')
})

function formatCount(n) {
    const num = Number(n || 0)
    try {
        return new Intl.NumberFormat(locale.value === 'ar' ? 'ar' : 'en', { maximumFractionDigits: 0 }).format(num)
    } catch (e) {
        return String(num)
    }
}

function itemDate(item) {
    return formatDate(item?.publicationDate || item?.publishedAt || item?.asOfDate || null)
}

function indicatorDate(item) {
    return formatDate(item?.asOfDate || null)
}

function numericValue(raw) {
    if (raw === null || raw === undefined || raw === '') return null
    const n = Number(String(raw).replace(/,/g, ''))
    return Number.isFinite(n) ? n : null
}

/* Count-up (subtle), respects reduced motion */
const animated = ref({})
const sectionRef = ref(null)
let observer = null

function animateIndicators() {
    if (typeof window === 'undefined') return
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    indicators.value.forEach((item, idx) => {
        const target = numericValue(item.value)
        if (target === null) {
            animated.value[idx] = String(item.value)
            return
        }
        if (reduce) {
            animated.value[idx] = formatCount(target)
            return
        }
        const duration = 900
        const start = performance.now()
        const from = 0
        const step = (now) => {
            const p = Math.min(1, (now - start) / duration)
            const eased = 1 - Math.pow(1 - p, 3)
            const current = from + (target - from) * eased
            animated.value[idx] = formatCount(Math.round(current * 100) / 100)
            if (p < 1) requestAnimationFrame(step)
            else animated.value[idx] = formatCount(target)
        }
        requestAnimationFrame(step)
    })
}

onMounted(() => {
    // initialize display values
    indicators.value.forEach((item, idx) => {
        const target = numericValue(item.value)
        animated.value[idx] = target === null ? String(item.value ?? '') : formatCount(0)
    })
    if (typeof IntersectionObserver === 'undefined') {
        animateIndicators()
        return
    }
    observer = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) {
            animateIndicators()
            observer?.disconnect()
            observer = null
        }
    }, { threshold: 0.2 })
    if (sectionRef.value) observer.observe(sectionRef.value)
})

onBeforeUnmount(() => {
    if (observer) { observer.disconnect(); observer = null }
})

function displayIndicatorValue(item, idx) {
    const target = numericValue(item.value)
    if (target === null) return String(item.value ?? '')
    return animated.value[idx] ?? formatCount(target)
}

const arrowPath = computed(() => direction.value === 'rtl' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6')
</script>

<template>
    <section
        v-if="hasAny"
        ref="sectionRef"
        class="sec kc-home"
        aria-labelledby="home-info-center-title"
    >
        <div class="wrap kc-home__inner">
            <header class="kc-home__header">
                <div class="kc-home__heading">
                    <div v-if="sectionNumber || eyebrowLabel" class="eyebrow"><b>{{ sectionNumber || eyebrowLabel }}</b></div>
                    <p v-if="sectionNumber && eyebrowLabel" class="kc-home__eyebrow-text">{{ eyebrowLabel }}</p>
                    <h2 id="home-info-center-title" class="h2 kc-home__title">
                        {{ heading }}
                    </h2>
                    <p class="kc-home__desc">
                        {{ t('ui.knowledge_center.description', '') }}
                    </p>
                </div>
                <div class="kc-home__cta">
                    <Link class="btn btn-gold kc-home__explore" :href="localPath('information-center')">
                        <span>{{ t('ui.knowledge_center.explore', isAr ? 'استكشف مركز المعلومات' : 'Explore the Information Center') }}</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" class="kc-home__arrow">
                            <path :d="arrowPath" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </Link>
                </div>
            </header>

            <div v-if="indicators.length" class="kc-home__block" aria-labelledby="kc-indicators-label">
                <p id="kc-indicators-label" class="kc-home__label">{{ t('ui.knowledge_center.indicators_eyebrow', isAr ? 'مؤشرات مختارة' : 'Selected indicators') }}</p>
                <div class="kc-home__indicators" role="list">
                    <article v-for="(item, idx) in indicators" :key="item.id || idx" class="kc-stat" role="listitem">
                        <div class="kc-stat__value">
                            <span class="kc-stat__number">{{ displayIndicatorValue(item, idx) }}</span>
                            <span v-if="item.unit" class="kc-stat__unit">{{ item.unit }}</span>
                        </div>
                        <p class="kc-stat__label">{{ item.label || item.title }}</p>
                        <p v-if="indicatorDate(item)" class="kc-stat__meta">
                            <span class="kc-stat__meta-key">{{ t('ui.knowledge_center.updated', isAr ? 'آخر تحديث' : 'Last updated') }}:</span>
                            <time :datetime="item.asOfDate || undefined">{{ indicatorDate(item) }}</time>
                        </p>
                    </article>
                </div>
            </div>

            <div class="kc-home__block" aria-labelledby="kc-categories-label">
                <p id="kc-categories-label" class="kc-home__label">{{ t('ui.knowledge_center.categories_eyebrow', isAr ? 'موارد المركز' : 'Knowledge resources') }}</p>
                <div class="kc-home__categories">
                    <Link
                        v-for="card in visibleCategories"
                        :key="card.key"
                        :href="card.href"
                        class="kc-cat"
                    >
                        <div class="kc-cat__top">
                            <span class="kc-cat__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <path v-if="card.icon === 'doc'" d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path v-else-if="card.icon === 'book'" d="M5 5.5A2.5 2.5 0 0 1 7.5 3H20v16H7.5A2.5 2.5 0 0 0 5 21zM5 5.5V21A2.5 2.5 0 0 1 7.5 18H20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path v-else-if="card.icon === 'chart'" d="M4 20h16M7 16V9m5 7V5m5 11v-7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path v-else d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6zm6-3v15m6-12v15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span v-if="card.count > 0" class="kc-cat__count">{{ formatCount(card.count) }}</span>
                        </div>
                        <h3 class="kc-cat__title">{{ card.title }}</h3>
                        <p class="kc-cat__desc">{{ card.description }}</p>
                        <span class="kc-cat__action">
                            <span>{{ t('ui.knowledge_center.open', isAr ? 'فتح' : 'Open') }}</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path :d="arrowPath" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </Link>
                </div>
            </div>

            <div v-if="featured || latest.length" class="kc-home__block" aria-labelledby="kc-latest-label">
                <p id="kc-latest-label" class="kc-home__label">{{ t('ui.knowledge_center.latest_eyebrow', isAr ? 'أحدث المواد' : 'Latest resources') }}</p>
                <div class="kc-home__latest">
                    <article v-if="featured" class="kc-feature">
                        <Link class="kc-feature__media" :href="featured.url || localPath('reports')" :aria-label="featured.title">
                            <img
                                v-if="featured.coverUrl"
                                :src="featured.coverUrl"
                                :alt="featured.coverAlt || featured.title"
                                class="kc-feature__img"
                                loading="lazy"
                                decoding="async"
                                width="1200"
                                height="750"
                            >
                            <div v-else class="kc-feature__placeholder" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
                                <span>{{ t('ui.knowledge_center.no_cover', isAr ? 'لا توجد صورة غلاف' : 'No cover image') }}</span>
                            </div>
                        </Link>
                        <div class="kc-feature__body">
                            <div class="kc-feature__meta">
                                <span class="kc-feature__badge">{{ featured.typeLabel || t('ui.knowledge_center.featured', isAr ? 'مادة مميزة' : 'Featured resource') }}</span>
                                <time v-if="itemDate(featured)" class="kc-feature__date" :datetime="featured.publicationDate || featured.publishedAt || undefined">{{ itemDate(featured) }}</time>
                            </div>
                            <h3 class="kc-feature__title">
                                <Link class="kc-feature__title-link" :href="featured.url || localPath('reports')">{{ featured.title }}</Link>
                            </h3>
                            <p v-if="featured.summary" class="kc-feature__summary">{{ featured.summary }}</p>
                            <div class="kc-feature__actions">
                                <Link class="btn btn-sand" :href="featured.url || localPath('reports')">
                                    {{ t('ui.knowledge_center.view', isAr ? 'عرض' : 'View') }}
                                </Link>
                                <a
                                    v-if="featured.fileUrl"
                                    class="btn btn-ghost kc-feature__download"
                                    :href="featured.fileUrl"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <span>{{ t('ui.knowledge_center.download_pdf', isAr ? 'تحميل PDF' : 'Download PDF') }}</span>
                                </a>
                            </div>
                        </div>
                    </article>

                    <div v-if="latest.length" class="kc-latest-list">
                        <article v-for="item in latest" :key="item.id || item.slug || item.title" class="kc-latest-item">
                            <Link class="kc-latest-item__media" :href="item.url || localPath('reports')" :aria-label="item.title">
                                <img
                                    v-if="item.coverUrl"
                                    :src="item.coverUrl"
                                    :alt="item.coverAlt || item.title"
                                    class="kc-latest-item__img"
                                    loading="lazy"
                                    decoding="async"
                                    width="800"
                                    height="500"
                                >
                                <div v-else class="kc-latest-item__placeholder" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" focusable="false"><path d="M7 3h7l5 5v13H7zM14 3v5h5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
                                </div>
                            </Link>
                            <div class="kc-latest-item__body">
                                <div class="kc-latest-item__meta">
                                    <span v-if="item.typeLabel" class="kc-latest-item__type">{{ item.typeLabel }}</span>
                                    <time v-if="itemDate(item)" class="kc-latest-item__date" :datetime="item.publicationDate || item.publishedAt || undefined">{{ itemDate(item) }}</time>
                                </div>
                                <h3 class="kc-latest-item__title">
                                    <Link :href="item.url || localPath('reports')">{{ item.title }}</Link>
                                </h3>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
<style scoped>
.kc-home {
    background: var(--surface, #f8f6f2);
    color: var(--ink, #1f2937);
}
.kc-home__inner {
    display: grid;
    gap: clamp(1.25rem, 3vw, 2rem);
}
.kc-home__header {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
    justify-content: space-between;
}
.kc-home__heading {
    max-inline-size: 52rem;
}
.kc-home__title {
    margin-block-start: 0.25rem;
}
.kc-home__eyebrow-text {
    margin: 0.35rem 0 0;
    color: var(--ink-soft, #5b6575);
    font-size: 0.95rem;
    font-weight: 700;
}
.kc-home__desc {
    margin: 0.85rem 0 0;
    color: var(--ink-soft, #4b5563);
    font-size: 1rem;
    line-height: 1.85;
    max-inline-size: 46rem;
}
.kc-home__cta {
    flex-shrink: 0;
}
.kc-home__explore {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    min-block-size: 44px;
}
.kc-home__arrow {
    inline-size: 1.1rem;
    block-size: 1.1rem;
    flex: none;
}
:dir(rtl) .kc-home__arrow { transform: none; }
.kc-home__label {
    margin: 0 0 0.9rem;
    color: var(--ink-soft, #5b6575);
    font-size: 0.875rem;
    font-weight: 700;
    letter-spacing: 0.01em;
}
.kc-home__block {
    min-inline-size: 0;
}

/* Indicators */
.kc-home__indicators {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}
.kc-stat {
    background: var(--bg, #ffffff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 1rem;
    padding: 1.1rem 1.1rem 1rem;
    min-inline-size: 0;
    box-shadow: 0 1px 2px rgba(0,0,0,.03);
}
.kc-stat__value {
    display: flex;
    align-items: baseline;
    gap: 0.4rem;
    flex-wrap: wrap;
    color: var(--navy, #3E5172);
}
.kc-stat__number {
    font-size: clamp(1.8rem, 4vw, 2.4rem);
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.kc-stat__unit {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--ink-soft, #5b6575);
}
.kc-stat__label {
    margin: 0.65rem 0 0;
    font-size: 1rem;
    line-height: 1.7;
    color: var(--ink, #1f2937);
    font-weight: 600;
}
.kc-stat__meta {
    margin: 0.6rem 0 0;
    font-size: 0.8125rem;
    line-height: 1.6;
    color: var(--ink-soft, #6b7280);
    display: flex;
    gap: 0.35rem;
    flex-wrap: wrap;
}
.kc-stat__meta-key { color: var(--ink-soft, #6b7280); }

/* Categories */
.kc-home__categories {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.9rem;
}
.kc-cat {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    min-inline-size: 0;
    padding: 1rem;
    background: var(--bg, #ffffff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 1rem;
    text-decoration: none;
    color: inherit;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    min-block-size: 100%;
}
.kc-cat:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(0,0,0,.06);
    border-color: color-mix(in srgb, var(--sand, #D7C5A1) 55%, var(--line, #e5e7eb));
}
.kc-cat:focus-visible,
.kc-feature__media:focus-visible,
.kc-feature__title-link:focus-visible,
.kc-feature__download:focus-visible,
.kc-latest-item__media:focus-visible,
.kc-latest-item__title a:focus-visible,
.kc-home__explore:focus-visible {
    outline: 3px solid var(--sand, #D7C5A1);
    outline-offset: 3px;
}
.kc-cat__top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}
.kc-cat__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 2.75rem;
    block-size: 2.75rem;
    border-radius: 0.8rem;
    background: color-mix(in srgb, var(--sand, #D7C5A1) 18%, transparent);
    color: var(--navy, #3E5172);
    flex: none;
}
.kc-cat__icon svg {
    inline-size: 1.35rem;
    block-size: 1.35rem;
}
.kc-cat__count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-inline-size: 2rem;
    min-block-size: 2rem;
    padding-inline: 0.55rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--navy, #3E5172) 8%, transparent);
    color: var(--navy, #3E5172);
    font-size: 0.875rem;
    font-weight: 800;
    line-height: 1;
    font-variant-numeric: tabular-nums;
}
.kc-cat__title {
    margin: 0;
    font-size: 1rem;
    line-height: 1.5;
    font-weight: 800;
    color: var(--navy, #3E5172);
}
.kc-cat__desc {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.75;
    color: var(--ink-soft, #4b5563);
}
.kc-cat__action {
    margin-block-start: auto;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    color: var(--accent, #71BCB7);
    font-size: 0.9375rem;
    font-weight: 700;
}
.kc-cat__action svg { inline-size: 1rem; block-size: 1rem; flex: none; }

/* Latest */
.kc-home__latest {
    display: grid;
    gap: 1rem;
}
.kc-feature {
    display: grid;
    gap: 0;
    background: var(--bg, #ffffff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 1.1rem;
    overflow: hidden;
    min-inline-size: 0;
}
.kc-feature__media {
    display: block;
    background: color-mix(in srgb, var(--navy, #3E5172) 7%, var(--bg, #fff));
    aspect-ratio: 16 / 10;
    overflow: hidden;
}
.kc-feature__img,
.kc-latest-item__img {
    inline-size: 100%;
    block-size: 100%;
    object-fit: cover;
    display: block;
}
.kc-feature__placeholder,
.kc-latest-item__placeholder {
    inline-size: 100%;
    block-size: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    color: var(--ink-soft, #6b7280);
    font-size: 0.875rem;
    padding: 1rem;
    text-align: center;
}
.kc-feature__placeholder svg,
.kc-latest-item__placeholder svg { inline-size: 2.2rem; block-size: 2.2rem; opacity: .7; }
.kc-feature__body {
    padding: 1.1rem;
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
    min-inline-size: 0;
}
.kc-feature__meta,
.kc-latest-item__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem 0.8rem;
    font-size: 0.8125rem;
    line-height: 1.5;
}
.kc-feature__badge {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.7rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--sand, #D7C5A1) 24%, transparent);
    color: var(--navy, #3E5172);
    font-weight: 700;
}
.kc-feature__date,
.kc-latest-item__date,
.kc-latest-item__type { color: var(--ink-soft, #6b7280); }
.kc-latest-item__type { font-weight: 700; }
.kc-feature__title {
    margin: 0;
    font-size: clamp(1.2rem, 2.5vw, 1.65rem);
    line-height: 1.5;
    font-weight: 800;
    color: var(--navy, #3E5172);
}
.kc-feature__title-link,
.kc-latest-item__title a {
    color: inherit;
    text-decoration: none;
}
.kc-feature__title-link:hover,
.kc-latest-item__title a:hover { text-decoration: underline; text-underline-offset: 4px; }
.kc-feature__summary {
    margin: 0;
    color: var(--ink-soft, #4b5563);
    font-size: 1rem;
    line-height: 1.85;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.kc-feature__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-block-start: 0.2rem;
}
.kc-feature__download {
    border: 1px solid var(--line, #d8dde5);
    min-block-size: 44px;
}

.kc-latest-list {
    display: grid;
    gap: 0.85rem;
}
.kc-latest-item {
    display: grid;
    grid-template-columns: 6.5rem minmax(0, 1fr);
    gap: 0.9rem;
    align-items: center;
    padding: 0.75rem;
    background: var(--bg, #ffffff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 1rem;
    min-inline-size: 0;
}
.kc-latest-item__media {
    display: block;
    aspect-ratio: 16 / 10;
    border-radius: 0.7rem;
    overflow: hidden;
    background: color-mix(in srgb, var(--navy, #3E5172) 7%, var(--bg, #fff));
}
.kc-latest-item__body { min-inline-size: 0; }
.kc-latest-item__title {
    margin: 0.35rem 0 0;
    font-size: 1rem;
    line-height: 1.6;
    font-weight: 700;
    color: var(--navy, #3E5172);
}

@media (min-width: 768px) {
    .kc-home__header {
        flex-direction: row;
        align-items: flex-end;
    }
    .kc-home__indicators {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .kc-home__categories {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .kc-home__latest {
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
        align-items: stretch;
    }
    .kc-feature { grid-template-rows: auto 1fr; }
    .kc-feature__body { padding: 1.35rem; }
    .kc-latest-item { grid-template-columns: 7.5rem minmax(0, 1fr); }
}
@media (max-width: 420px) {
    .kc-home__categories { grid-template-columns: 1fr; }
    .kc-latest-item { grid-template-columns: 5.5rem minmax(0, 1fr); }
}

@media (prefers-reduced-motion: no-preference) {
    .kc-stat,
    .kc-cat,
    .kc-feature,
    .kc-latest-item {
        animation: kc-fade-up .45s ease both;
    }
    .kc-cat:nth-child(2) { animation-delay: .04s; }
    .kc-cat:nth-child(3) { animation-delay: .08s; }
    .kc-cat:nth-child(4) { animation-delay: .12s; }
}
@keyframes kc-fade-up {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
@media (prefers-reduced-motion: reduce) {
    .kc-cat,
    .kc-stat,
    .kc-feature,
    .kc-latest-item { transition: none; animation: none; }
}
</style>
