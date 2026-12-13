<script setup>
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import GeoJsonMap from '../../../Components/Public/GeoJsonMap.vue'
import PublicEmptyState from '../../../Components/Public/PublicEmptyState.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  sections: { type: Array, default: () => [] },
  resourceCards: { type: Array, default: () => [] },
  reportsEnabled: { type: Boolean, default: true },
  reportsUrl: { type: String, default: '' },
  mapsUrl: { type: String, default: '' },
  reports: { type: Array, default: () => [] },
  reportsMeta: { type: Object, default: () => ({}) },
  indicators: { type: Array, default: () => [] },
  mapItems: { type: Array, default: () => [] },
  fundingOpportunities: { type: Array, default: () => [] },
  projects: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const ar = computed(() => locale.value === 'ar')
const activeType = computed(() => props.filters?.type || '')

function filterByType(type) {
  const query = {}
  if (type) query.type = type
  router.get(localPath('information-center'), query, { preserveState: true, preserveScroll: true, replace: true })
}

function typeLabel(value) {
  return (props.filters?.types || []).find((o) => o.value === value)?.label || value
}

const resourceCards = computed(() => {
  if (Array.isArray(props.resourceCards) && props.resourceCards.length) {
    return props.resourceCards
  }
  // Fallback only when backend did not provide cards.
  return [
    {
      key: 'reports',
      title: ar.value ? 'الدراسات والتقارير' : 'Studies & Reports',
      body: ar.value ? 'تقارير ودراسات وأوراق سياسات منشورة جاهزة للتحميل.' : 'Published reports, studies, and policy papers ready to download.',
      count: props.reportsMeta.total ?? props.reports.length,
      href: localPath('reports'),
      icon: 'doc',
    },
    {
      key: 'publications',
      title: ar.value ? 'المنشورات' : 'Publications',
      body: ar.value ? 'منشورات ومعارف مؤسسية منشورة ضمن مركز المعرفة.' : 'Published institutional publications within the knowledge center.',
      count: props.reportsMeta.total ?? props.reports.length,
      href: localPath('reports'),
      icon: 'book',
    },
    {
      key: 'indicators',
      title: ar.value ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators',
      body: ar.value ? 'مؤشرات منشورة مع المصدر وتاريخ آخر تحديث.' : 'Published indicators with source and last update date.',
      count: props.indicators.length,
      href: '#center-indicators',
      icon: 'chart',
    },
    ...(props.mapsUrl ? [{
      key: 'maps',
      title: ar.value ? 'الخرائط والبيانات المكانية' : 'Maps & Spatial Data',
      body: ar.value ? 'خرائط معتمدة للنشر العام دون كشف بيانات حساسة.' : 'Publicly approved maps without exposing sensitive data.',
      count: props.mapItems.length,
      href: props.mapsUrl,
      icon: 'map',
    }] : []),
    {
      key: 'projects',
      title: ar.value ? 'قاعدة المشروعات' : 'Projects Database',
      body: ar.value ? 'مشروعات منشورة واحتياجات تمويلية معتمدة للعرض.' : 'Published projects and approved funding needs.',
      count: props.projects.length,
      href: localPath('projects'),
      icon: 'folder',
    },
    {
      key: 'funding',
      title: ar.value ? 'فرص التمويل والشراكة' : 'Funding & Partnerships',
      body: ar.value ? 'فرص تمويل وشراكة منشورة للجهات والمانحين.' : 'Published funding and partnership opportunities.',
      count: props.fundingOpportunities.length,
      href: localPath('partners'),
      icon: 'hand',
    },
  ]
})

const keyNumbers = computed(() => props.indicators.slice(0, 4))
const latestReports = computed(() => props.reports.slice(0, 3))
</script>

<template>
  <div class="pcdr-prototype" :lang="locale" :dir="direction">
    <Head>
      <title>{{ title }}</title>
      <meta name="description" :content="description">
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
      <link v-if="props.meta?.canonical" rel="canonical" :href="props.meta.canonical">
      <link rel="alternate" hreflang="ar" :href="props.meta?.alternates?.ar || alternateUrl('ar')">
      <link rel="alternate" hreflang="en" :href="props.meta?.alternates?.en || alternateUrl('en')">
      <meta name="robots" :content="props.meta?.robots || 'index,follow'">
    </Head>
    <ProPrototypeSprite />
    <a class="skip" href="#top">{{ skipLabel }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="homeUrl" :anchor-base="homeUrl" />
    <main id="top">
      <PageHero :title="page.title" :eyebrow="page.eyebrow">
        <template #description>{{ page.lead }}</template>
      </PageHero>

      <section class="sec" aria-labelledby="resources-title">
        <div class="wrap">
          <div class="ic-head">
            <p class="ic-eyebrow">{{ t('ui.public.browse_resources', ar ? 'تصفح الموارد' : 'Browse resources') }}</p>
            <h2 id="resources-title" class="ic-title">{{ ar ? 'موارد المعرفة والتنسيق' : 'Knowledge and coordination resources' }}</h2>
            <p class="ic-lead">{{ ar ? 'ادخل إلى القسم الذي تحتاجه بسرعة، من التقارير والمؤشرات إلى الخرائط وفرص الشراكة.' : 'Jump quickly to the resource you need, from reports and indicators to maps and partnership opportunities.' }}</p>
          </div>
          <div class="ic-resource-grid">
            <component :is="card.href.startsWith('#') ? 'a' : Link" v-for="card in resourceCards" :key="card.key" :href="card.href" class="ic-resource-card">
              <div class="ic-resource-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path v-if="card.icon==='doc'" d="M7 3.75h7L19.25 9v11.25H7zM14 3.75V9h5.25M9.5 13h5M9.5 16.5h5"/>
                  <path v-else-if="card.icon==='chart'" d="M4 19h16M7 16V9m5 7V5m5 11v-7" stroke-linecap="round"/>
                  <path v-else-if="card.icon==='map'" d="M9 18 3.75 20V6L9 4l6 2 5.25-2v14L15 20zM9 4v14M15 6v14"/>
                  <path v-else-if="card.icon==='folder'" d="M3.75 7.5A1.75 1.75 0 0 1 5.5 5.75h4l1.5 2h7.5a1.75 1.75 0 0 1 1.75 1.75v7A1.75 1.75 0 0 1 18.5 18.25h-13a1.75 1.75 0 0 1-1.75-1.75z"/>
                  <path v-else d="M8 8h.01M12 8h.01M16 8h.01M7 12l2 2 3-3 5 5M5 5h14v14H5z" stroke-linecap="round"/>
                </svg>
              </div>
              <div class="ic-resource-card__body">
                <div class="ic-resource-card__top">
                  <h3 class="ic-resource-card__title">{{ card.title }}</h3>
                  <span class="ic-resource-card__count">{{ card.count }}</span>
                </div>
                <p class="ic-resource-card__text">{{ card.body }}</p>
                <span class="ic-resource-card__link">{{ ar ? 'فتح القسم' : 'Open section' }} <span aria-hidden="true">{{ ar ? '←' : '→' }}</span></span>
              </div>
            </component>
          </div>
        </div>
      </section>

      <section v-if="keyNumbers.length" class="sec ic-stats" aria-labelledby="key-numbers-title">
        <div class="wrap">
          <div class="ic-head">
            <p class="ic-eyebrow">{{ t('ui.public.key_numbers', ar ? 'أرقام رئيسية' : 'Key numbers') }}</p>
            <h2 id="key-numbers-title" class="ic-title">{{ ar ? 'مؤشرات سريعة من آخر البيانات المنشورة' : 'Quick indicators from latest published data' }}</h2>
          </div>
          <div class="ic-stats__grid">
            <article v-for="ind in keyNumbers" :key="ind.id" class="ic-stat">
              <p class="ic-stat__label">{{ ind.title }}</p>
              <p class="ic-stat__value">{{ ind.value || '—' }} <span v-if="ind.unit" class="ic-stat__unit">{{ ind.unit }}</span></p>
              <p class="ic-stat__meta">
                <span v-if="ind.asOfDate">{{ ar ? 'آخر تحديث:' : 'Updated:' }} {{ formatDate(ind.asOfDate) }}</span>
                <span v-else-if="ind.period">{{ ind.period }}</span>
              </p>
            </article>
          </div>
        </div>
      </section>

      <section v-if="reportsEnabled" class="sec" aria-labelledby="latest-title">
        <div class="wrap">
          <div class="ic-head ic-head--row">
            <div>
              <p class="ic-eyebrow">{{ t('ui.public.latest_additions', ar ? 'أحدث الإضافات' : 'Latest additions') }}</p>
              <h2 id="latest-title" class="ic-title">{{ ar ? 'آخر التقارير والموارد المنشورة' : 'Latest published reports and resources' }}</h2>
            </div>
            <Link :href="reportsUrl || localPath('reports')" class="ic-top-link">{{ ar ? 'كل الدراسات والتقارير' : 'All studies & reports' }}</Link>
          </div>

          <div class="ic-filter-row">
            <button type="button" class="ic-chip" :class="{ 'is-active': activeType === '' }" @click="filterByType('')">{{ ar ? 'الكل' : 'All' }}</button>
            <button v-for="opt in (filters.types || [])" :key="opt.value" type="button" class="ic-chip" :class="{ 'is-active': activeType === opt.value }" @click="filterByType(opt.value)">{{ opt.label }}</button>
          </div>

          <div v-if="latestReports.length" class="ic-latest-grid">
            <article v-for="item in latestReports" :key="item.id" class="ic-latest-card">
              <p class="ic-latest-card__type">{{ typeLabel(item.type) }}</p>
              <h3 class="ic-latest-card__title">
                <Link v-if="item.slug && reportsEnabled" :href="`${reportsUrl || localPath('reports')}/${item.slug}`">{{ item.title }}</Link>
                <span v-else>{{ item.title }}</span>
              </h3>
              <p v-if="item.summary" class="ic-latest-card__summary">{{ item.summary }}</p>
              <div class="ic-latest-card__meta">
                <span v-if="item.publicationDate">{{ formatDate(item.publicationDate) }}</span>
                <span v-if="item.sourceName">{{ item.sourceName }}</span>
              </div>
              <div class="ic-latest-card__actions">
                <Link v-if="item.slug && reportsEnabled" :href="`${reportsUrl || localPath('reports')}/${item.slug}`" class="ic-card-link">{{ t('ui.public.view_details', ar ? 'عرض التفاصيل' : 'View details') }}</Link>
                <a v-if="item.fileUrl" :href="item.fileUrl" target="_blank" rel="noopener" class="ic-card-link ic-card-link--muted">{{ t('ui.public.download_pdf', ar ? 'تحميل PDF' : 'Download PDF') }}</a>
              </div>
            </article>
          </div>
          <PublicEmptyState v-else :title="t('ui.public.no_reports', ar ? 'لا توجد تقارير منشورة حالياً.' : 'No published reports yet.')" :body="ar ? 'ستظهر المواد المعتمدة هنا فور نشرها.' : 'Approved materials will appear here once published.'" />
        </div>
      </section>

      <section class="sec ic-surface" id="center-maps" aria-labelledby="center-maps-title">
        <div class="wrap">
          <div class="ic-head">
            <p class="ic-eyebrow">{{ ar ? 'الخرائط والبيانات المكانية' : 'Maps & Spatial Data' }}</p>
            <h2 id="center-maps-title" class="ic-title">{{ ar ? 'خرائط التدخلات والمناطق المتضررة' : 'Intervention and affected-area maps' }}</h2>
            <p class="ic-lead">{{ ar ? 'طبقات جغرافية معتمدة للنشر العام فقط، مع ذكر المصدر وتاريخ آخر تحديث، دون كشف مواقع حساسة.' : 'Publicly approved geographic layers only, with source and last update date, without exposing sensitive locations.' }}</p>
          </div>
          <div v-if="mapItems.length" class="ic-map-grid">
            <GeoJsonMap v-for="layer in mapItems" :key="layer.id" :layer="layer" :locale="locale" />
          </div>
          <PublicEmptyState v-else :title="ar ? 'لا توجد خرائط منشورة حالياً' : 'No maps published yet'" :body="ar ? 'يتم عرض الخرائط والبيانات الجغرافية هنا فقط بعد التحقق من مصدرها واعتمادها للنشر، وبما لا يكشف مواقع حساسة.' : 'Maps and geographic data are shown here only after source verification and publication approval, without exposing sensitive locations.'" />
        </div>
      </section>

      <section class="sec" id="center-indicators" aria-labelledby="center-indicators-title">
        <div class="wrap">
          <div class="ic-head">
            <p class="ic-eyebrow">{{ ar ? 'المؤشرات' : 'Indicators' }}</p>
            <h2 id="center-indicators-title" class="ic-title">{{ ar ? 'مؤشرات الحماية الاجتماعية والفئات الأكثر هشاشة' : 'Social protection and vulnerable-groups indicators' }}</h2>
          </div>
          <div v-if="indicators.length" class="ic-indicators-grid">
            <article v-for="ind in indicators" :key="ind.id" class="ic-indicator">
              <p class="ic-indicator__period">{{ ind.period || (ar ? 'فترة غير محددة' : 'Period not specified') }}</p>
              <h3 class="ic-indicator__title">{{ ind.title }}</h3>
              <p class="ic-indicator__value">{{ ind.value || '—' }} <span v-if="ind.unit" class="ic-indicator__unit">{{ ind.unit }}</span></p>
              <p v-if="ind.summary" class="ic-indicator__summary">{{ ind.summary }}</p>
              <dl class="ic-indicator__meta">
                <div v-if="ind.geographicScope"><dt>{{ ar ? 'النطاق' : 'Scope' }}</dt><dd>{{ ind.geographicScope }}</dd></div>
                <div v-if="ind.sourceName"><dt>{{ ar ? 'المصدر' : 'Source' }}</dt><dd>{{ ind.sourceName }}</dd></div>
                <div v-if="ind.asOfDate"><dt>{{ ar ? 'آخر تحديث' : 'Updated' }}</dt><dd>{{ formatDate(ind.asOfDate) }}</dd></div>
              </dl>
            </article>
          </div>
          <PublicEmptyState v-else :title="ar ? 'لا توجد مؤشرات منشورة حالياً' : 'No published indicators yet'" :body="ar ? 'عند النشر، سيظهر كل مؤشر مع قيمته ومصدره وتاريخ آخر تحديث.' : 'When published, each indicator will show its value, source, and last update date.'" />
        </div>
      </section>

      <section v-if="projects.length" class="sec ic-surface" id="center-projects" aria-labelledby="center-projects-title">
        <div class="wrap">
          <div class="ic-head ic-head--row">
            <div>
              <p class="ic-eyebrow">{{ ar ? 'المشروعات' : 'Projects' }}</p>
              <h2 id="center-projects-title" class="ic-title">{{ ar ? 'قاعدة المشروعات والاحتياجات التمويلية' : 'Projects and funding needs database' }}</h2>
              <p class="ic-lead">{{ ar ? 'مشروعات منشورة معتمدة للعرض العام. تُعرض معلومات التمويل فقط عندما تكون معتمدة للنشر.' : 'Published projects approved for public display. Funding information is shown only when approved for publication.' }}</p>
            </div>
            <Link :href="localPath('projects')" class="ic-top-link">{{ ar ? 'كل المشروعات' : 'All projects' }}</Link>
          </div>
          <div class="ic-latest-grid">
            <article v-for="project in projects.slice(0, 6)" :key="project.id" class="ic-latest-card">
              <p class="ic-latest-card__type">{{ project.status || (ar ? 'مشروع' : 'Project') }}</p>
              <h3 class="ic-latest-card__title">
                <Link v-if="project.slug" :href="localPath(`projects/${project.slug}`)">{{ project.title }}</Link>
                <span v-else>{{ project.title }}</span>
              </h3>
              <p v-if="project.summary" class="ic-latest-card__summary">{{ project.summary }}</p>
              <div class="ic-latest-card__meta">
                <span v-if="project.location">{{ project.location }}</span>
                <span v-if="project.startDate">{{ formatDate(project.startDate) }}</span>
              </div>
              <div class="ic-latest-card__actions">
                <Link v-if="project.slug" :href="localPath(`projects/${project.slug}`)" class="ic-card-link">{{ t('ui.public.view_details', ar ? 'عرض التفاصيل' : 'View details') }}</Link>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section v-if="fundingOpportunities.length" class="sec" id="center-funding" aria-labelledby="center-funding-title">
        <div class="wrap">
          <div class="ic-head ic-head--row">
            <div>
              <p class="ic-eyebrow">{{ ar ? 'التمويل والشراكات' : 'Funding & partnerships' }}</p>
              <h2 id="center-funding-title" class="ic-title">{{ ar ? 'فرص التمويل والشراكة' : 'Funding and partnership opportunities' }}</h2>
            </div>
            <Link :href="localPath('funding-opportunities')" class="ic-top-link">{{ ar ? 'كل الفرص' : 'All opportunities' }}</Link>
          </div>
          <div class="ic-latest-grid">
            <article v-for="item in fundingOpportunities.slice(0, 6)" :key="item.id" class="ic-latest-card">
              <p class="ic-latest-card__type">{{ item.typeLabel || (ar ? 'فرصة' : 'Opportunity') }}</p>
              <h3 class="ic-latest-card__title">
                <Link v-if="item.url" :href="item.url">{{ item.title }}</Link>
                <span v-else>{{ item.title }}</span>
              </h3>
              <p v-if="item.summary" class="ic-latest-card__summary">{{ item.summary }}</p>
              <div class="ic-latest-card__meta">
                <span v-if="item.deadline">{{ ar ? 'الموعد النهائي:' : 'Deadline:' }} {{ formatDate(item.deadline) }}</span>
                <span v-if="item.statusLabel">{{ item.statusLabel }}</span>
              </div>
              <div class="ic-latest-card__actions">
                <Link v-if="item.url" :href="item.url" class="ic-card-link">{{ t('ui.public.view_details', ar ? 'عرض التفاصيل' : 'View details') }}</Link>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section class="sec ic-cta" aria-labelledby="center-data-policy-title">
        <div class="wrap ic-cta__inner">
          <div>
            <p class="ic-eyebrow ic-eyebrow--light">{{ ar ? 'المنهجية وسياسة البيانات' : 'Methodology & data policy' }}</p>
            <h2 id="center-data-policy-title" class="ic-title ic-title--light">{{ ar ? 'بيانات موثقة مع حماية للمعلومات الحساسة' : 'Trusted data with protection for sensitive information' }}</h2>
            <p class="ic-cta__text">{{ ar ? 'تُنشر المواد بعد مراجعة المصدر والتحقق من سلامة البيانات. لا تُعرض مواقع حساسة أو بيانات شخصية. لطلب بيانات أو توضيح منهجي، تواصل معنا عبر القناة الرسمية.' : 'Materials are published after source review and data-safety checks. Sensitive locations and personal data are not exposed. For data requests or methodology clarification, contact us through the official channel.' }}</p>
          </div>
          <Link :href="localPath('contact')" class="ic-cta__btn">{{ ar ? 'طلب بيانات / تواصل' : 'Data request / Contact' }}</Link>
        </div>
      </section>

    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.ic-head{margin-bottom:1.25rem;max-width:760px}
.ic-head--row{display:flex;justify-content:space-between;gap:1rem;align-items:flex-end;flex-wrap:wrap;max-width:none}
.ic-eyebrow{margin:0 0 .35rem;color:var(--accent,#237E7A);font-size:.84rem;font-weight:800}
.ic-eyebrow--light{color:#9fd7d2}
.ic-title{margin:0;color:var(--ink,#14213B);font-size:clamp(1.45rem,3vw,2rem);line-height:1.35}
.ic-title--light{color:#fff}
.ic-lead{margin:.75rem 0 0;color:var(--ink-soft,#4B5873);line-height:1.9}
.ic-resource-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem}
.ic-resource-card{display:flex;gap:1rem;align-items:flex-start;padding:1.15rem;background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:18px;text-decoration:none;color:inherit;box-shadow:0 6px 20px rgba(20,33,59,.04);transition:transform .18s ease,border-color .18s ease}
.ic-resource-card:hover{transform:translateY(-2px);border-color:color-mix(in srgb,var(--accent,#237E7A) 35%,var(--line,#D3DAE6))}
.ic-resource-card:focus-visible,.ic-chip:focus-visible,.ic-card-link:focus-visible,.ic-top-link:focus-visible,.ic-cta__btn:focus-visible{outline:3px solid color-mix(in srgb,var(--accent,#237E7A) 25%,transparent);outline-offset:2px}
.ic-resource-card__icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;background:color-mix(in srgb,var(--accent,#237E7A) 10%,#fff);color:var(--accent,#237E7A);flex:none}
.ic-resource-card__body{min-width:0;flex:1}
.ic-resource-card__top{display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start}
.ic-resource-card__title{margin:0;color:var(--ink,#14213B);font-size:1rem;line-height:1.6}
.ic-resource-card__count{min-width:1.8rem;padding:.15rem .45rem;border-radius:999px;background:color-mix(in srgb,var(--sand,#D8B77F) 20%,#fff);color:var(--ink,#14213B);font-size:.78rem;font-weight:800;text-align:center}
.ic-resource-card__text{margin:.45rem 0 0;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.92rem}
.ic-resource-card__link{display:inline-block;margin-top:.85rem;color:var(--accent,#237E7A);font-weight:700;font-size:.9rem}
.ic-stats{background:var(--surface,#fff);border-block:1px solid var(--line,#D3DAE6)}
.ic-stats__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem}
.ic-stat{padding:1.1rem;border-radius:16px;background:var(--bg,#F1F4F8);border:1px solid var(--line,#D3DAE6)}
.ic-stat__label{margin:0;color:var(--ink-soft,#4B5873);font-size:.9rem;line-height:1.7;min-height:3.2em}
.ic-stat__value{margin:.5rem 0 0;color:var(--ink,#14213B);font-size:clamp(1.5rem,3vw,2rem);font-weight:800;line-height:1.2}
.ic-stat__unit{font-size:.9rem;font-weight:700;color:var(--ink-soft,#4B5873)}
.ic-stat__meta{margin:.6rem 0 0;color:#64748b;font-size:.8rem;line-height:1.7}
.ic-top-link{color:var(--accent,#237E7A);font-weight:700;text-decoration:none}
.ic-filter-row{display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem}
.ic-chip{display:inline-flex;align-items:center;padding:.55rem .9rem;border-radius:999px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-size:.88rem;font-weight:700;cursor:pointer}
.ic-chip.is-active{background:var(--accent,#237E7A);border-color:var(--accent,#237E7A);color:#fff}
.ic-latest-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem}
.ic-latest-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:18px;padding:1.1rem;display:flex;flex-direction:column;gap:.65rem}
.ic-latest-card__type{margin:0;color:var(--accent,#237E7A);font-size:.78rem;font-weight:700}
.ic-latest-card__title{margin:0;color:var(--ink,#14213B);font-size:1.02rem;line-height:1.65}
.ic-latest-card__title a{color:inherit;text-decoration:none}
.ic-latest-card__title a:hover{color:var(--accent,#237E7A)}
.ic-latest-card__summary{margin:0;color:var(--ink-soft,#4B5873);line-height:1.85;font-size:.93rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.ic-latest-card__meta{display:flex;flex-wrap:wrap;gap:.5rem 1rem;color:#64748b;font-size:.8rem}
.ic-latest-card__actions{margin-top:auto;padding-top:.75rem;border-top:1px solid #edf0f4;display:flex;flex-wrap:wrap;gap:.9rem}
.ic-card-link{color:var(--ink,#14213B);font-weight:700;text-decoration:none;font-size:.9rem}
.ic-card-link:hover{color:var(--accent,#237E7A)}
.ic-card-link--muted{color:var(--accent,#237E7A)}
.ic-surface{background:var(--surface,#fff);border-block:1px solid var(--line,#D3DAE6)}
.ic-map-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem}
.ic-indicators-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem}
.ic-indicator{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:18px;padding:1.1rem}
.ic-indicator__period{margin:0;color:#64748b;font-size:.8rem}
.ic-indicator__title{margin:.4rem 0 .55rem;color:var(--ink,#14213B);font-size:1rem;line-height:1.65}
.ic-indicator__value{margin:0;color:var(--ink,#14213B);font-size:1.8rem;font-weight:800;line-height:1.2}
.ic-indicator__unit{font-size:.9rem;font-weight:700;color:var(--ink-soft,#4B5873)}
.ic-indicator__summary{margin:.7rem 0 0;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.9rem}
.ic-indicator__meta{margin:.85rem 0 0;display:grid;gap:.35rem}
.ic-indicator__meta div{display:grid;grid-template-columns:72px 1fr;gap:.5rem;font-size:.8rem}
.ic-indicator__meta dt{color:#64748b;font-weight:700}
.ic-indicator__meta dd{margin:0;color:var(--ink,#14213B);line-height:1.6}
.ic-cta{background:linear-gradient(135deg,#1B2B4B 0%,#1D5055 100%);color:#fff}
.ic-cta__inner{display:flex;justify-content:space-between;gap:1.25rem;align-items:center;flex-wrap:wrap}
.ic-cta__text{margin:.8rem 0 0;color:rgba(255,255,255,.88);max-width:700px;line-height:1.9}
.ic-cta__btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:.8rem 1.25rem;border-radius:999px;background:var(--sand,#D8B77F);color:#1B2B4B;text-decoration:none;font-weight:800;flex:none}
.ic-cta__btn:hover{filter:brightness(1.03)}
@media (max-width: 640px){
  .ic-map-grid{grid-template-columns:1fr}
  .ic-indicator__meta div{grid-template-columns:1fr;gap:.1rem}
}
</style>
