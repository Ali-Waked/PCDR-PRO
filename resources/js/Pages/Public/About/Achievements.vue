<script setup>
import { computed } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import PageHero from '../../../Components/Public/PageHero.vue'
import ContentEmptyState from '../../../Components/Public/ContentEmptyState.vue'
import DirectionalIcon from '../../../Components/Public/DirectionalIcon.vue'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import { sectionNumbers } from '../../../Support/sectionNumbering'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
    years: { type: Array, default: () => [] },
    selectedYear: { type: Number, default: null },
    requestedYear: { type: Number, default: null },
    reportType: { type: String, default: null },
    metrics: { type: Array, default: () => [] },
    meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t } = useI18n()

const copy = computed(() => locale.value === 'ar' ? {
    eyebrow: 'الإنجازات والأثر',
    title: 'إنجازاتنا بالأرقام',
    lead: 'نستعرض أثر برامج الجمعية ومبادراتها في دعم المجتمع، وتعزيز صمود الأسر، وتحسين سبل العيش.',
    yearLabel: 'السنة',
    yearHint: 'اختر سنة من السنوات المنشورة',
    achieved: (year) => `إنجازات عام ${year}`,
    target: (year) => `مستهدفات عام ${year}`,
    noYearTitle: 'الإنجازات السنوية',
    emptyYears: 'لا توجد سنوات منشورة بعد.',
    emptyMetrics: 'لا توجد مؤشرات مرئية لهذه السنة بعد.',
    unavailable: 'السنة المطلوبة غير متاحة. يتم عرض السنة الافتراضية.',
    viewHome: 'العودة إلى الصفحة الرئيسية',
} : {
    eyebrow: 'Achievements and impact',
    title: 'Our Achievements in Numbers',
    lead: "We showcase the impact of the association's programs and initiatives in supporting the community, strengthening family resilience, and improving livelihoods.",
    yearLabel: 'Year',
    yearHint: 'Choose a published year',
    achieved: (year) => `Achievements for ${year}`,
    target: (year) => `Targets for ${year}`,
    noYearTitle: 'Annual achievements',
    emptyYears: 'No published years are available yet.',
    emptyMetrics: 'No visible indicators are available for this year yet.',
    unavailable: 'The requested year is unavailable. The default year is shown instead.',
    viewHome: 'Back to homepage',
})

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : copy.value.title)
const description = computed(() => props.meta?.description || copy.value.lead)
const achievementsPath = computed(() => localPath('about/achievements'))
const yearLabel = computed(() => {
    if (props.selectedYear === null) {
        return copy.value.noYearTitle
    }

    return props.reportType === 'target'
        ? copy.value.target(props.selectedYear)
        : copy.value.achieved(props.selectedYear)
})
const unavailableYear = computed(() => props.requestedYear !== null
    && props.selectedYear !== null
    && props.requestedYear !== props.selectedYear)
const sectionKeys = ['achievements']
const numbers = sectionNumbers(sectionKeys.map((key) => ({ key })), sectionKeys)
const allowedIcons = ['arrow', 'cal', 'chev', 'clock', 'mail', 'pin', 'play']

function iconHref(icon) {
    const clean = String(icon || '').replace(/^i-/, '')
    return allowedIcons.includes(clean) ? `#i-${clean}` : '#i-cal'
}

function selectYear(event) {
    const year = Number(event.target.value)
    if (!year) {
        return
    }
    router.visit(`${achievementsPath.value}?year=${encodeURIComponent(String(year))}`, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}
</script>

<template>
    <div class="pcdr-prototype achievements-page" :lang="locale" :dir="direction">
        <Head>
            <title>{{ title }}</title>
            <meta name="description" :content="description">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
            <link v-if="meta?.canonical" rel="canonical" :href="meta.canonical">
            <link rel="alternate" hreflang="ar" :href="meta?.alternates?.ar || alternateUrl('ar')">
            <link rel="alternate" hreflang="en" :href="meta?.alternates?.en || alternateUrl('en')">
            <meta name="robots" :content="meta?.robots || 'index,follow'">
            <meta property="og:type" :content="meta?.og?.type || 'website'">
            <meta property="og:title" :content="meta?.og?.title || title">
            <meta property="og:description" :content="meta?.og?.description || description">
            <meta property="og:url" :content="meta?.og?.url || meta?.canonical">
            <meta property="og:locale" :content="meta?.og?.locale || locale">
            <meta property="og:site_name" :content="meta?.og?.site_name || site?.shortName || 'PCDR'">
        </Head>

        <ProPrototypeSprite />
        <a class="skip" href="#achievements-content">{{ t('ui.skip_to_content', locale === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content') }}</a>
        <ProTopStrip />
        <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

        <main id="top">
            <PageHero :title="copy.title" :description="copy.lead" compact>
                <template #meta>
                    <span class="page-hero__tag">{{ copy.eyebrow }}</span>
                </template>
            </PageHero>

            <section id="achievements-content" class="sec achievement-section" aria-labelledby="achievements-year-label">
                <div class="wrap">
                    <div class="achievement-toolbar">
                        <div>
                            <p class="eyebrow"><b>{{ numbers.achievements }}</b> {{ copy.eyebrow }}</p>
                            <h2 id="achievements-year-label" class="achievement-year-title">{{ yearLabel }}</h2>
                        </div>
                        <label v-if="years.length" class="achievement-select">
                            <span>{{ copy.yearLabel }}</span>
                            <select :value="selectedYear ?? ''" :aria-label="copy.yearHint" @change="selectYear">
                                <option v-for="year in years" :key="year.year" :value="year.year">
                                    {{ year.year }}
                                </option>
                            </select>
                        </label>
                    </div>

                    <p v-if="unavailableYear" class="achievement-notice" role="status">{{ copy.unavailable }}</p>

                    <ContentEmptyState
                        v-if="!years.length"
                        :title="copy.emptyYears"
                        icon="inbox"
                    />
                    <ContentEmptyState
                        v-else-if="!metrics.length"
                        :title="copy.emptyMetrics"
                        icon="grid"
                    />

                    <div v-else class="achievement-grid">
                        <article v-for="(metric, index) in metrics" :key="metric.key || metric.id || index" class="panel achievement-card">
                            <span class="achievement-card__icon" aria-hidden="true">
                                <svg><use :href="iconHref(metric.icon)" /></svg>
                            </span>
                            <h3 class="achievement-card__label">{{ metric.label }}</h3>
                            <p class="achievement-card__value">
                                <b>{{ metric.value }}</b>
                                <span v-if="metric.unit">{{ metric.unit }}</span>
                            </p>
                            <p v-if="metric.description" class="achievement-card__description">{{ metric.description }}</p>
                        </article>
                    </div>

                    <a class="achievement-home group" :href="localPath('')" style="display:inline-flex;align-items:center;gap:.45rem;">
                        <DirectionalIcon direction="back" :size="16" />
                        <span>{{ copy.viewHome }}</span>
                    </a>
                </div>
            </section>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />
    </div>
</template>

<style scoped>
.page-hero__tag {
    display: inline-flex;
    align-items: center;
    min-block-size: 32px;
    padding: 5px 12px;
    border-radius: 999px;
    background: var(--sand);
    border: 1px solid var(--sand);
    color: var(--deep);
    font-size: 13px;
    font-weight: 700;
}

.achievement-section { background: var(--bg); }
.achievement-toolbar { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 18px; }
.achievement-year-title { font: 800 clamp(24px, 3.4vw, 34px)/1.35 var(--f-head); color: var(--rule); margin-block-start: 10px; }
.achievement-select { display: grid; gap: 6px; color: var(--ink-soft); font-size: 13px; font-weight: 700; }
.achievement-select select {
    min-inline-size: 150px;
    padding: 10px 38px 10px 14px;
    border: 1px solid var(--line);
    border-radius: 999px;
    background: var(--surface);
    color: var(--ink);
    font: 700 15px var(--f-body);
}
.achievement-select select:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
.achievement-notice {
    margin-block-start: 18px;
    padding: 12px 16px;
    border-inline-start: 3px solid var(--sand);
    background: var(--surface);
    color: var(--ink-soft);
    font-size: 14px;
}
.achievement-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 248px), 1fr));
    gap: 16px;
    margin-block-start: 26px;
}
.achievement-card {
    display: grid;
    align-content: start;
    gap: 10px;
    min-block-size: 210px;
    padding: 22px;
    border-block-start: 0;
    box-shadow: var(--shadow);
}
.achievement-card__icon {
    display: grid;
    place-items: center;
    inline-size: 42px;
    block-size: 42px;
    border-radius: 14px;
    background: var(--accent);
    color: var(--accent-ink);
}
.achievement-card__icon svg { inline-size: 22px; block-size: 22px; fill: none; stroke: currentColor; stroke-width: 1.8; }
.achievement-card__label { font: 700 16px/1.5 var(--f-head); color: var(--ink); }
.achievement-card__value { display: flex; align-items: baseline; gap: 6px; color: var(--rule); }
.achievement-card__value b { font: 800 clamp(32px, 4vw, 44px)/1 var(--f-head); }
.achievement-card__value span { color: var(--ink-soft); font-size: 14px; font-weight: 700; }
.achievement-card__description { color: var(--ink-soft); font-size: 13px; line-height: 1.7; }
.achievement-home { display: inline-block; margin-block-start: 26px; color: var(--accent); font-weight: 700; text-underline-offset: 3px; }

@media (prefers-reduced-motion: no-preference) {
    .achievement-card { transition: transform 160ms ease, box-shadow 160ms ease; }
    .achievement-card:hover { transform: translateY(-2px); }
}
@media (prefers-reduced-motion: reduce) {
    .achievement-card { transition: none; }
}
</style>
