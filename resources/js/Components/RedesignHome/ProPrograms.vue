<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const content = useHomepageContent(() => props.sections)
const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')

const section = computed(() => content.section('programs'))
const items = computed(() => {
    const list = [...(section.value?.items || [])]
        .filter((item) => item && item.type === 'program' && (item.title || item.summary))
        .sort((a, b) => (Number(a?.sortOrder ?? a?.display_order ?? 0) - Number(b?.sortOrder ?? b?.display_order ?? 0)) || (Number(a?.id || 0) - Number(b?.id || 0)))
        .slice(0, 6)

    return list.map((item, index) => {
        const slug = item?.slug || item?.translation?.slug || item?.key || ''
        const url = content.safeUrl(item?.url) || (slug ? localPath(`programs/${slug}`) : localPath('programs'))
        return {
            id: item?.id ?? index,
            number: String(index + 1).padStart(2, '0'),
            title: content.text(item, 'title') || item?.title || '',
            summary: content.text(item, 'summary') || item?.summary || '',
            url,
        }
    })
})

const eyebrow = computed(() => content.text(section.value, 'eyebrow') || (isAr.value ? 'محاور عملنا' : 'Our Work Axes'))
const title = computed(() => content.text(section.value, 'title') || (isAr.value ? 'برامجنا' : 'Our Programs'))
const description = computed(() => content.text(section.value, 'description') || (isAr.value ? 'برامج تعمل على تعزيز الصمود المجتمعي ودعم الفئات الأكثر احتياجاً عبر تدخلات منسقة.' : 'Programs that strengthen community resilience and support those most in need through coordinated action.'))
const sectionNumber = computed(() => content.sectionNumber('programs'))
const viewAll = computed(() => isAr.value ? 'عرض كل البرامج' : 'View all programs')
const detailsLabel = computed(() => isAr.value ? 'تفاصيل البرنامج' : 'Program details')
const arrowPath = computed(() => isAr.value ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6')
</script>

<template>
    <section
        v-if="section && items.length"
        id="programs"
        class="sec pro-programs"
        aria-labelledby="home-programs-heading"
    >
        <div class="wrap">
            <div class="pro-programs__header">
                <div class="pro-programs__heading">
                    <div v-if="eyebrow || sectionNumber" class="eyebrow">
                        <b v-if="sectionNumber" class="pro-programs__section-no">{{ sectionNumber }}</b>
                        <b v-else>{{ eyebrow }}</b>
                    </div>
                    <p v-if="sectionNumber && eyebrow" class="pro-programs__eyebrow-text">{{ eyebrow }}</p>
                    <h2 id="home-programs-heading" class="h2 pro-programs__title-main">{{ title }}</h2>
                    <p v-if="description" class="pro-programs__lead">{{ description }}</p>
                </div>
                <div class="pro-programs__cta">
                    <Link class="btn btn-gold pro-programs__view-all" :href="localPath('programs')">
                        <span>{{ viewAll }}</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" class="pro-programs__arrow">
                            <path :d="arrowPath" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </Link>
                </div>
            </div>

            <ul class="pro-programs__grid" role="list">
                <li v-for="item in items" :key="item.id" class="pro-programs__item">
                    <Link :href="item.url" class="pro-programs__card">
                        <div class="pro-programs__card-top">
                            <span class="pro-programs__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <path d="M12 3 4 7l8 4 8-4-8-4Zm-8 8 8 4 8-4M4 15l8 4 8-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span class="pro-programs__num">{{ item.number }}</span>
                        </div>
                        <h3 class="pro-programs__name">{{ item.title }}</h3>
                        <p v-if="item.summary" class="pro-programs__desc">{{ item.summary }}</p>
                        <span class="pro-programs__action">
                            <span>{{ detailsLabel }}</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path :d="arrowPath" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>
<style scoped>
.pro-programs {
    background: var(--bg, #f7f6f2);
    color: var(--ink, #1f2937);
}
.pro-programs__header {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
    justify-content: space-between;
    margin-block-end: 1.5rem;
}
.pro-programs__heading { max-inline-size: 52rem; }
.pro-programs__section-no { color: var(--sand, #D7C5A1); }
.pro-programs__eyebrow-text {
    margin: 0.35rem 0 0;
    color: var(--ink-soft, #5b6575);
    font-size: 0.95rem;
    font-weight: 700;
}
.pro-programs__title-main { margin-block-start: 0.25rem; }
.pro-programs__lead {
    margin: 0.85rem 0 0;
    color: var(--ink-soft, #4b5563);
    font-size: 1rem;
    line-height: 1.85;
    max-inline-size: 46rem;
}
.pro-programs__view-all {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    min-block-size: 44px;
}
.pro-programs__arrow { inline-size: 1.1rem; block-size: 1.1rem; flex: none; }
.pro-programs__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1rem;
    margin: 0;
    padding: 0;
    list-style: none;
}
.pro-programs__item { min-width: 0; display: flex; }
.pro-programs__card {
    width: 100%;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
    padding: 1.25rem;
    background: var(--surface, #ffffff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 1rem;
    text-decoration: none;
    color: inherit;
    min-block-size: 100%;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}
.pro-programs__card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(0,0,0,.06);
    border-color: color-mix(in srgb, var(--sand, #D7C5A1) 55%, var(--line, #e5e7eb));
}
.pro-programs__card:focus-visible,
.pro-programs__view-all:focus-visible {
    outline: 3px solid var(--sand, #D7C5A1);
    outline-offset: 3px;
}
.pro-programs__card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}
.pro-programs__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 2.75rem;
    block-size: 2.75rem;
    border-radius: 0.8rem;
    background: color-mix(in srgb, var(--accent, #71BCB7) 16%, transparent);
    color: var(--navy, #3E5172);
    flex: none;
}
.pro-programs__icon svg { inline-size: 1.35rem; block-size: 1.35rem; }
.pro-programs__num {
    color: var(--sand, #D7C5A1);
    font-size: 0.95rem;
    font-weight: 800;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}
.pro-programs__name {
    margin: 0;
    color: var(--navy, #3E5172);
    font-size: 1.1rem;
    font-weight: 800;
    line-height: 1.5;
}
.pro-programs__desc {
    margin: 0;
    color: var(--ink-soft, #4b5563);
    font-size: 0.96rem;
    line-height: 1.85;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pro-programs__action {
    margin-block-start: auto;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    min-block-size: 44px;
    color: var(--accent, #71BCB7);
    font-size: 0.9375rem;
    font-weight: 700;
}
.pro-programs__action svg { inline-size: 1rem; block-size: 1rem; flex: none; }

@media (min-width: 640px) {
    .pro-programs__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (min-width: 768px) {
    .pro-programs__header { flex-direction: row; align-items: flex-end; }
}
@media (min-width: 1024px) {
    .pro-programs__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
}
@media (prefers-reduced-motion: reduce) {
    .pro-programs__card { transition: none; }
}
</style>
