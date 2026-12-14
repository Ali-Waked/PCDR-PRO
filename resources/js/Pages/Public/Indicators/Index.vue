<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import PublicEmptyState from '../../../Components/Public/PublicEmptyState.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  categories: { type: Array, default: () => [] },
  total: { type: Number, default: 0 },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate } = useI18n()
const ar = computed(() => locale.value === 'ar')
const title = computed(() => props.meta?.title || props.page?.title || (ar.value ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators'))
const description = computed(() => props.meta?.description || props.page?.lead || site.value?.description || '')
const hasItems = computed(() => props.total > 0 && props.categories.some((group) => Array.isArray(group?.items) && group.items.length > 0))

function hasValue(item) {
  return item && item.value !== null && item.value !== undefined && String(item.value).trim() !== ''
}

function sourceLabel() {
  return ar.value ? 'المصدر' : 'Source'
}

function asOfLabel() {
  return ar.value ? 'آخر تحديث' : 'Last updated'
}

function unavailable() {
  return ar.value ? 'غير متوفر' : 'Not available'
}
</script>

<template>
  <div class="pcdr-prototype indicators-page" :lang="locale" :dir="direction">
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
    </Head>

    <ProPrototypeSprite />
    <a class="skip" href="#indicators-content">{{ ar ? 'تخطَّ إلى المؤشرات' : 'Skip to indicators' }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

    <main id="top">
      <PageHero :title="title">
        <template #description>{{ description }}</template>
        <template #meta>
          <p class="indicators-hero__meta">
            {{ ar ? 'بيانات منشورة ومعتمدة فقط · دون تقديرات أو قيم مُفترضة' : 'Published, approved data only · no estimates or assumed values' }}
          </p>
        </template>
      </PageHero>

      <section id="indicators-content" class="sec indicators-body" aria-labelledby="indicators-list-title">
        <div class="wrap">
          <div class="indicators-head">
            <div>
              <p class="indicators-eyebrow">{{ ar ? 'الأدلة الإنسانية' : 'Humanitarian evidence' }}</p>
              <h2 id="indicators-list-title" class="indicators-title">
                {{ ar ? 'المؤشرات حسب المجال' : 'Indicators by domain' }}
              </h2>
              <p class="indicators-lead">
                {{ ar
                  ? 'تُعرض هنا المؤشرات المنشورة فقط، مع مصدرها وتاريخ آخر تحديث. الحقول غير المتوفرة تبقى فارغة ولا تُقدَّر قيمها.'
                  : 'Only published indicators are shown here, with their source and last update date. Unavailable fields stay empty and are never estimated.' }}
              </p>
            </div>
            <p class="indicators-count" aria-live="polite">
              {{ total }} {{ ar ? 'مؤشر' : 'indicators' }}
            </p>
          </div>

          <template v-if="hasItems">
            <section
              v-for="group in categories.filter((entry) => Array.isArray(entry?.items) && entry.items.length)"
              :key="group.key"
              class="indicators-group"
              :aria-labelledby="`indicator-group-${group.key}`"
            >
              <h3 :id="`indicator-group-${group.key}`" class="indicators-group__title">{{ group.label }}</h3>
              <div class="indicators-grid">
                <article v-for="item in group.items" :key="item.id" class="indicator-card">
                  <div class="indicator-card__value">
                    <template v-if="hasValue(item)">
                      <span class="indicator-card__number">{{ item.value }}</span>
                      <span v-if="item.unit" class="indicator-card__unit">{{ item.unit }}</span>
                    </template>
                    <span v-else class="indicator-card__unavailable">{{ unavailable() }}</span>
                  </div>
                  <h4 class="indicator-card__title">{{ item.title }}</h4>
                  <p v-if="item.summary" class="indicator-card__summary">{{ item.summary }}</p>
                  <dl class="indicator-card__meta">
                    <template v-if="item.period">
                      <dt>{{ ar ? 'الفترة' : 'Period' }}</dt>
                      <dd>{{ item.period }}</dd>
                    </template>
                    <template v-if="item.geographicScope">
                      <dt>{{ ar ? 'النطاق' : 'Scope' }}</dt>
                      <dd>{{ item.geographicScope }}</dd>
                    </template>
                    <dt>{{ sourceLabel() }}</dt>
                    <dd>
                      <a v-if="item.sourceUrl" :href="item.sourceUrl" target="_blank" rel="noopener noreferrer">
                        {{ item.sourceName || item.sourceUrl }}
                      </a>
                      <span v-else>{{ item.sourceName || unavailable() }}</span>
                    </dd>
                    <dt>{{ asOfLabel() }}</dt>
                    <dd>
                      <time v-if="item.asOfDate" :datetime="item.asOfDate">{{ formatDate(item.asOfDate) }}</time>
                      <span v-else>{{ unavailable() }}</span>
                    </dd>
                  </dl>
                  <p v-if="item.methodologyNote" class="indicator-card__note">
                    <span class="indicator-card__note-label">{{ ar ? 'المنهجية' : 'Methodology' }}:</span>
                    {{ item.methodologyNote }}
                  </p>
                </article>
              </div>
            </section>
          </template>

          <PublicEmptyState
            v-else
            :title="ar ? 'لا توجد مؤشرات منشورة بعد' : 'No published indicators yet'"
            :body="ar
              ? 'تظهر المؤشرات هنا فقط بعد اعتمادها للنشر العام من قبل الجمعية. لا تُعرض أي قيم غير موثقة أو مقدّرة.'
              : 'Indicators appear here only after the association approves them for public release. No unverified or estimated values are shown.'"
          />
        </div>
      </section>
    </main>

    <ProPrototypeFooter :anchor-base="localPath('')" />
  </div>
</template>

<style scoped>
.indicators-body { background: var(--bg); }
.indicators-hero__meta { margin: 0; color: var(--ink-soft); font-weight: 700; }
.indicators-head { display: flex; justify-content: space-between; gap: 18px; align-items: flex-end; margin-block-end: 22px; }
.indicators-eyebrow { margin: 0 0 6px; color: var(--sand-ink); font-weight: 800; letter-spacing: .04em; }
.indicators-title { margin: 0; color: var(--ink); font: 800 clamp(1.35rem, 2.4vw, 2rem)/1.35 var(--f-head); }
.indicators-lead { max-width: 72ch; margin: 8px 0 0; color: var(--ink-soft); line-height: 1.85; }
.indicators-count { margin: 0; color: var(--ink-soft); font-weight: 800; white-space: nowrap; }
.indicators-group { margin-block-end: 28px; }
.indicators-group:last-of-type { margin-block-end: 0; }
.indicators-group__title { margin: 0 0 14px; color: var(--ink); font: 800 1.2rem/1.4 var(--f-head); }
.indicators-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 290px), 1fr)); gap: 16px; }
.indicator-card { display: grid; gap: 10px; align-content: start; padding: 18px; border: 1px solid var(--line); border-radius: 18px; background: var(--surface); box-shadow: var(--shadow); color: var(--ink); }
.indicator-card__value { display: flex; align-items: baseline; gap: 6px; flex-wrap: wrap; color: var(--accent); }
.indicator-card__number { font: 800 clamp(1.7rem, 3.4vw, 2.2rem)/1.1 var(--f-head); font-variant-numeric: tabular-nums; }
.indicator-card__unit { font-size: .95rem; font-weight: 700; color: var(--ink-soft); }
.indicator-card__unavailable { color: var(--ink-soft); font: 700 1rem/1.4 var(--f-body); }
.indicator-card__title { margin: 0; color: var(--ink); font: 700 1.05rem/1.55 var(--f-head); }
.indicator-card__summary { margin: 0; color: var(--ink-soft); font-size: .94rem; line-height: 1.75; }
.indicator-card__meta { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 4px 12px; margin: 0; padding-block-start: 10px; border-block-start: 1px solid var(--line); font-size: .84rem; }
.indicator-card__meta dt { color: var(--ink-soft); font-weight: 700; }
.indicator-card__meta dd { margin: 0; color: var(--ink); overflow-wrap: anywhere; }
.indicator-card__meta a { color: var(--accent); text-decoration: underline; text-underline-offset: 3px; }
.indicator-card__note { margin: 0; padding-block-start: 10px; border-block-start: 1px solid var(--line); color: var(--ink-soft); font-size: .82rem; line-height: 1.7; }
.indicator-card__note-label { color: var(--ink); font-weight: 700; }
@media (max-width: 720px) { .indicators-head { align-items: flex-start; flex-direction: column; } }
</style>
