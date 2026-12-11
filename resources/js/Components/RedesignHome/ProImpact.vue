<script setup>
import { computed, ref } from 'vue'
import FingerprintMark from '../Public/FingerprintMark.vue'
import ContentEmptyState from '../Public/ContentEmptyState.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
    achievements: { type: Object, default: null },
})

const content = useHomepageContent(() => props.sections)
const { locale } = useI18n()
const impactSection = computed(() => content.section('impact'))
const eyebrow = computed(() => content.sectionNumber('impact') || content.text(impactSection.value, 'eyebrow'))
const introStarted = ref(false)

// Annual achievements are the only source of public figures. The CMS section
// still owns visibility and heading text; the lead is fixed institutional copy.
const heading = computed(() => content.text(impactSection.value, 'title')
    || (locale.value === 'ar' ? 'أثرنا في المجتمع' : 'Our impact in the community'))
const intro = computed(() => locale.value === 'ar'
    ? 'نعمل على تحويل أهدافنا إلى أثر ملموس ومستدام في حياة المجتمع.'
    : 'We work to turn our goals into meaningful and sustainable impact for our community.')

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

const emptyCopy = computed(() => (locale.value === 'ar' ? {
    title: 'لا توجد بيانات لعرضها حالياً.',
    noYear: 'لم يتم نشر تقرير سنوي حتى الآن.',
    noMetrics: 'لا توجد مؤشرات منشورة لهذه السنة بعد.',
} : {
    title: 'No data available at the moment.',
    noYear: 'No annual report has been published yet.',
    noMetrics: 'No published indicators are available for this year yet.',
}))

function formatValue(value) {
    const numeric = Number(value)
    if (Number.isFinite(numeric)) {
        return new Intl.NumberFormat(locale.value === 'ar' ? 'ar-EG' : 'en-GB').format(numeric)
    }
    return String(value ?? '')
}
</script>

<template>
    <section class="sec impact-sec" id="impact" aria-labelledby="home-impact-heading">
        <div class="wrap">
            <div class="impact-shell">
                <div class="impact-head">
                    <div class="impact-head__main">
                        <div class="imprint-head" :class="{ 'is-intro': introStarted }">
                            <FingerprintMark class="impact-fingerprint" @intro-start="introStarted = true" />
                            <div class="impact-head__titles">
                                <div v-if="eyebrow" class="eyebrow impact-eyebrow"><b>{{ eyebrow }}</b></div>
                                <h2 v-if="heading" id="home-impact-heading" class="h2 impact-title"><span>{{ heading }}</span></h2>
                                <p class="impact-lead">{{ intro }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="impact-head__aside">
                        <span class="impact-context-badge" id="targets">
                            <span class="impact-context-badge__dot" aria-hidden="true"></span>
                            <strong>{{ contextLabel }}</strong>
                        </span>
                    </div>
                </div>

                <div v-if="metrics.length" class="impact-stats" role="list" :aria-label="heading">
                    <article
                        v-for="(metric, idx) in metrics"
                        :key="metric.key"
                        class="impact-stat"
                        role="listitem"
                    >
                        <div class="impact-stat__top">
                            <span class="impact-stat__index" aria-hidden="true">{{ String(idx + 1).padStart(2, '0') }}</span>
                            <span class="impact-stat__rule" aria-hidden="true"></span>
                        </div>
                        <p class="impact-stat__label">{{ metric.label }}</p>
                        <div class="impact-stat__value">
                            <b class="impact-stat__num">{{ metric.value }}</b>
                            <span v-if="metric.unit" class="impact-stat__unit">{{ metric.unit }}</span>
                        </div>
                        <p v-if="metric.description" class="impact-stat__desc">{{ metric.description }}</p>
                    </article>
                </div>
                <ContentEmptyState
                    v-else
                    :title="emptyCopy.title"
                    :message="year ? emptyCopy.noMetrics : emptyCopy.noYear"
                    icon="grid"
                />
            </div>
        </div>
    </section>
</template>

<style scoped>
.impact-sec {
    background: linear-gradient(180deg, color-mix(in srgb, var(--sand, #D7C5A1) 10%, var(--bg, #F1F4F8)) 0%, var(--bg, #F1F4F8) 100%);
}
.impact-shell {
    padding: clamp(1rem, 2vw, 1.5rem);
    border: 1px solid color-mix(in srgb, var(--navy, #3E5172) 14%, var(--line, #D3DAE6));
    border-radius: 24px;
    background: var(--surface, #ffffff);
    box-shadow: 0 10px 32px rgba(20, 33, 59, 0.06);
}
.impact-head {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    padding-block-end: 1.25rem;
    border-block-end: 1px solid color-mix(in srgb, var(--navy, #3E5172) 12%, var(--line, #D3DAE6));
}
.imprint-head { display: flex; align-items: flex-start; gap: 1rem; }
.imprint-head :deep(.impact-fingerprint) {
    inline-size: clamp(84px, 16vw, 132px);
    block-size: auto;
    aspect-ratio: 200 / 260;
    flex: none;
}
.impact-head__titles { min-width: 0; padding-block-start: 0.25rem; }
.impact-eyebrow { margin-block-end: 0.35rem; }
.impact-eyebrow b { color: var(--navy, #3E5172); }
.impact-title { margin: 0; }
.impact-lead {
    max-inline-size: 68ch;
    margin: 0.85rem 0 0;
    color: var(--ink-soft, #4b5a72);
    font-size: 1rem;
    line-height: 1.85;
}
.impact-head__aside { display: flex; align-items: flex-start; }
.impact-context-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    min-block-size: 42px;
    padding: 0.65rem 1rem;
    border-radius: 999px;
    border: 1px solid color-mix(in srgb, var(--accent, #71BCB7) 28%, var(--line, #D3DAE6));
    background: color-mix(in srgb, var(--accent, #71BCB7) 10%, var(--surface, #ffffff));
    color: var(--navy, #3E5172);
}
.impact-context-badge__dot {
    inline-size: 10px;
    block-size: 10px;
    border-radius: 999px;
    background: var(--accent, #71BCB7);
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent, #71BCB7) 14%, transparent);
    flex: none;
}
.impact-context-badge strong {
    font: 700 0.92rem/1.4 var(--f-head, inherit);
    color: var(--navy, #3E5172);
}
.impact-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
    margin-block-start: 1.25rem;
}
.impact-stat {
    position: relative;
    min-inline-size: 0;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    padding: 1.15rem 1.1rem;
    border: 1px solid color-mix(in srgb, var(--navy, #3E5172) 12%, var(--line, #D3DAE6));
    border-radius: 18px;
    background: linear-gradient(180deg, var(--surface, #ffffff) 0%, color-mix(in srgb, var(--sand, #D7C5A1) 8%, var(--surface, #ffffff)) 100%);
    box-shadow: 0 4px 14px rgba(20, 33, 59, 0.04);
    overflow: hidden;
}
.impact-stat::before {
    content: '';
    position: absolute;
    inset-block-start: 0;
    inset-inline: 0;
    block-size: 4px;
    background: linear-gradient(90deg, var(--navy, #3E5172) 0%, var(--accent, #71BCB7) 100%);
}
.impact-stat__top { display: flex; align-items: center; gap: 0.75rem; }
.impact-stat__index {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-inline-size: 2rem;
    block-size: 2rem;
    padding-inline: 0.35rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--navy, #3E5172) 8%, var(--surface, #ffffff));
    color: var(--navy, #3E5172);
    font: 700 0.78rem/1 var(--f-head, inherit);
    font-variant-numeric: tabular-nums;
}
.impact-stat__rule { flex: 1; block-size: 1px; background: color-mix(in srgb, var(--sand, #DAC3A3) 55%, var(--line, #D3DAE6)); }
.impact-stat__label {
    margin: 0;
    color: var(--navy, #3E5172);
    font: 700 0.95rem/1.7 var(--f-head, inherit);
    overflow-wrap: anywhere;
}
.impact-stat__value { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.35rem 0.6rem; margin-block-start: auto; }
.impact-stat__num {
    color: var(--accent-deep, #237E7A);
    font: 800 clamp(1.8rem, 3vw, 2.5rem)/1.05 var(--f-head, inherit);
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.02em;
}
.impact-stat__unit { color: var(--ink-soft, #5b6b84); font: 700 0.84rem/1.5 var(--f-head, inherit); }
.impact-stat__desc { margin: 0; color: var(--ink-soft, #5b6575); font-size: 0.85rem; line-height: 1.75; overflow-wrap: anywhere; }

@media (min-width: 980px) {
    .impact-head { flex-direction: row; align-items: flex-start; justify-content: space-between; }
    .impact-head__aside { justify-content: flex-end; padding-block-start: 0.5rem; }
}
@media (max-width: 1100px) {
    .impact-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .impact-shell { padding: 1rem; border-radius: 20px; }
    .imprint-head { gap: 0.75rem; }
    .imprint-head :deep(.impact-fingerprint) { inline-size: 76px; }
    .impact-stats { grid-template-columns: 1fr; gap: 0.85rem; }
    .impact-stat { padding: 1rem; }
    .impact-lead { font-size: 0.96rem; }
}
@media (prefers-reduced-motion: reduce) {
    .impact-stat { transition: none; }
}
</style>
