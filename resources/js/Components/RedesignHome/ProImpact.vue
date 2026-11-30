<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import FingerprintMark from '../Public/FingerprintMark.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
    achievements: { type: Object, default: null },
})

const content = useHomepageContent(() => props.sections)
const { locale, localPath, t } = useI18n()
const impactSection = computed(() => content.section('impact'))
const eyebrow = computed(() => content.sectionNumber('impact') || content.text(impactSection.value, 'eyebrow'))
const introStarted = ref(false)

// Annual achievements are the only source of public figures. The CMS section
// still owns visibility, heading text and the introductory copy.
const heading = computed(() => content.text(impactSection.value, 'title')
    || (locale.value === 'ar' ? 'أثرنا في المجتمع' : 'Our impact in the community'))
const caveat = computed(() => props.achievements?.description || content.text(impactSection.value, 'body'))

const metrics = computed(() => (Array.isArray(props.achievements?.metrics) ? props.achievements.metrics : []).map((metric, index) => ({
    key: metric.key || `metric-${index + 1}`,
    label: metric.label,
    value: formatValue(metric.value),
    unit: metric.unit || '',
    description: metric.description || '',
})))

const year = computed(() => props.achievements?.year ?? null)
const contextLabel = computed(() => {
    if (!year.value) {
        return locale.value === 'ar' ? 'أثرنا في المجتمع' : 'Our community impact'
    }

    return props.achievements?.report_type === 'target'
        ? (locale.value === 'ar' ? `مستهدفات عام ${year.value}` : `Targets for ${year.value}`)
        : (locale.value === 'ar' ? `إنجازات عام ${year.value}` : `Achievements for ${year.value}`)
})

const achievementsUrl = computed(() => {
    const base = localPath('about/achievements')
    return year.value ? `${base}?year=${encodeURIComponent(String(year.value))}` : base
})

const viewAllLabel = computed(() => locale.value === 'ar' ? 'عرض جميع الإنجازات' : 'View all achievements')
const emptyLabel = computed(() => locale.value === 'ar'
    ? 'لا توجد مؤشرات منشورة لهذه السنة بعد.'
    : 'No published indicators are available for this year yet.')

function formatValue(value) {
    const numeric = Number(value)
    if (Number.isFinite(numeric)) {
        return new Intl.NumberFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB').format(numeric)
    }
    return String(value ?? '')
}
</script>

<template>
    <section class="sec" id="impact">
        <div class="wrap">
            <div class="imprint-head" :class="{ 'is-intro': introStarted }">
                <FingerprintMark class="impact-fingerprint" @intro-start="introStarted = true" />
                <h2 v-if="heading"><span>{{ heading }}</span></h2>
            </div>
            <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>

            <p v-if="caveat" class="impact-lead">{{ caveat }}</p>

            <div id="targets" class="impact-context">
                <strong>{{ contextLabel }}</strong>
                <Link v-if="year" :href="achievementsUrl" class="impact-more">
                    {{ viewAllLabel }}
                    <svg class="directional-flip" aria-hidden="true"><use href="#i-arrow" /></svg>
                </Link>
            </div>

            <div v-if="metrics.length" class="stats impact-stats">
                <article v-for="metric in metrics" :key="metric.key" class="stat impact-stat">
                    <h3>{{ metric.label }}</h3>
                    <div class="num">
                        <b>{{ metric.value }}</b>
                        <span v-if="metric.unit">{{ metric.unit }}</span>
                    </div>
                    <p v-if="metric.description">{{ metric.description }}</p>
                </article>
            </div>
            <p v-else class="impact-empty" role="status">{{ t('ui.achievements.no_metrics', emptyLabel) }}</p>
        </div>
    </section>
</template>

<style scoped>
.imprint-head :deep(.impact-fingerprint) {
    inline-size: clamp(96px, 22vw, 150px);
    block-size: auto;
    aspect-ratio: 200 / 260;
}

.impact-lead {
    max-inline-size: 72ch;
    margin-block-start: 12px;
    color: var(--ink-soft);
    font-size: 16px;
    line-height: 1.85;
}
.impact-context {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-block-start: 24px;
    padding: 12px 16px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: var(--surface);
}
.impact-context strong { color: var(--rule); font: 800 15px/1.4 var(--f-head); }
.impact-more {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--accent);
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}
.impact-more:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }
.impact-more svg { inline-size: 18px; block-size: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; }
.impact-stats {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
    border-inline-start: 1px solid var(--line);
}
.impact-stat { min-inline-size: 0; }
.impact-stat + .impact-stat { border-inline-start: 0; border-block-start: 1px solid var(--line); }
.impact-stat .num b { font-size: clamp(38px, 6vw, 64px); }
.impact-stat p { font-size: 13px; line-height: 1.65; }
.impact-empty {
    margin-block-start: 26px;
    padding: 24px;
    border: 1px dashed var(--line);
    border-radius: 14px;
    color: var(--ink-soft);
    text-align: center;
}
@media (prefers-reduced-motion: no-preference) {
    .impact-more svg { transition: transform 160ms ease; }
    .impact-more:hover svg { transform: translateX(4px); }
}
@media (prefers-reduced-motion: reduce) {
    .impact-more svg { transition: none; }
}
</style>
