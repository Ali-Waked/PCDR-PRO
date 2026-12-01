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
    <section class="sec" id="impact">
        <div class="wrap">
            <div class="imprint-head" :class="{ 'is-intro': introStarted }">
                <FingerprintMark class="impact-fingerprint" @intro-start="introStarted = true" />
                <h2 v-if="heading"><span>{{ heading }}</span></h2>
            </div>
            <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>

            <p class="impact-lead">{{ intro }}</p>

            <div id="targets" class="impact-context">
                <strong>{{ contextLabel }}</strong>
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
            <ContentEmptyState
                v-else
                :title="emptyCopy.title"
                :message="year ? emptyCopy.noMetrics : emptyCopy.noYear"
                icon="grid"
            />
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
    font-size: 15px;
    line-height: 1.8;
}

.impact-context {
    display: block;
    margin-block-start: 18px;
    padding: 0;
    border: 0;
    background: transparent;
}

.impact-context strong {
    color: var(--rule);
    font: 700 15px/1.5 var(--f-head);
}

.pcdr-prototype .impact-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-block-start: 18px;
    border: 0;
}

.pcdr-prototype .impact-stat {
    min-inline-size: 0;
    padding: 16px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #FFFFFF;
    box-shadow: 0 2px 10px rgba(19, 39, 74, 0.06);
}

.pcdr-prototype .impact-stat + .impact-stat {
    border-inline-start: 1px solid var(--line);
}

.impact-stat h3 {
    margin: 0;
    color: var(--ink-soft);
    font: 700 13px/1.4 var(--f-head);
    overflow-wrap: anywhere;
}

.impact-stat .num {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0 8px;
    margin-block-start: 8px;
}

.impact-stat .num b {
    color: var(--rule);
    font: 800 clamp(24px, 3vw, 34px)/1.1 var(--f-head);
    font-variant-numeric: tabular-nums;
}

.impact-stat .num span {
    color: var(--ink-soft);
    font: 700 12px/1.4 var(--f-head);
}

.impact-stat p {
    margin-block-start: 8px;
    color: var(--ink-soft);
    font-size: 12px;
    line-height: 1.6;
}

@media (max-width: 900px) {
    .pcdr-prototype .impact-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 420px) {
    .pcdr-prototype .impact-stats { gap: 8px; }
    .pcdr-prototype .impact-stat { padding: 12px; }
    .impact-stat h3 { font-size: 12px; }
    .impact-stat .num b { font-size: 24px; }
}
</style>
