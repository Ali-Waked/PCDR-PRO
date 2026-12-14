<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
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
  opportunities: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  hasOpenOpportunities: { type: Boolean, default: false },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const inertiaPage = usePage()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const flashSuccess = computed(() => inertiaPage.props?.flash?.success || '')

const q = ref(props.filters?.q || '')
const status = ref(props.filters?.status || 'open')
const location = ref(props.filters?.location || '')
const mode = ref(props.filters?.mode || '')
watch(() => props.filters, (f) => {
  q.value = f?.q || ''
  status.value = f?.status || 'open'
  location.value = f?.location || ''
  mode.value = f?.mode || ''
}, { deep: true })

const counts = computed(() => props.filters?.counts || { all: 0, open: 0, closed: 0 })
const locations = computed(() => Array.isArray(props.filters?.locations) ? props.filters.locations : [])

function buildQuery(overrides = {}) {
  const query = {
    q: q.value,
    status: status.value,
    location: location.value,
    mode: mode.value,
    ...overrides,
  }
  Object.keys(query).forEach((k) => { if (!query[k] || query[k] === 'all' && k !== 'status') delete query[k] })
  if (query.status === 'open') delete query.status
  return query
}

function applyFilters(overrides = {}) {
  router.get(localPath('participate'), buildQuery(overrides), { preserveState: true, preserveScroll: true, replace: true })
}

function clearFilters() {
  q.value = ''
  status.value = 'open'
  location.value = ''
  mode.value = ''
  applyFilters({ q: '', status: 'open', location: '', mode: '' })
}

const hasFilters = computed(() => Boolean(q.value || location.value || mode.value || (status.value && status.value !== 'open')))
const steps = computed(() => ar.value ? [
  { n: '1', title: 'اختر الفرصة المناسبة', body: 'استعرض الفرص المتاحة حسب الموقع وطبيعة المشاركة.' },
  { n: '2', title: 'قدّم اهتمامك', body: 'املأ نموذجًا قصيرًا بمعلوماتك الأساسية ودافعك للتطوع.' },
  { n: '3', title: 'سيتواصل معك الفريق', body: 'يراجع الفريق الطلبات ويتواصل مع المرشحين المناسبين.' },
] : [
  { n: '1', title: 'Choose the right opportunity', body: 'Browse available opportunities by location and type of participation.' },
  { n: '2', title: 'Register your interest', body: 'Fill a short form with your basic information and motivation.' },
  { n: '3', title: 'Our team follows up', body: 'The team reviews applications and contacts suitable candidates.' },
])

function deadlineLabel(item) {
  if (!item?.isOpen) return t('ui.public.closed', ar.value ? 'مغلق' : 'Closed')
  if (item?.daysLeft === 0) return ar.value ? 'ينتهي اليوم' : 'Ends today'
  if (item?.daysLeft === 1) return t('ui.public.day_left', ar.value ? 'متبقٍ يوم واحد' : '1 day left')
  if (Number.isFinite(item?.daysLeft)) return t('ui.public.days_left', ar.value ? `متبقٍ ${item.daysLeft} يوم` : `${item.daysLeft} days left`).replace(':count', String(item.daysLeft))
  return t('ui.public.open', ar.value ? 'مفتوح' : 'Open')
}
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
        <template #meta>
          <span class="pt-count-pill">{{ counts.open ?? 0 }} {{ ar ? 'فرصة مفتوحة' : 'open opportunities' }}</span>
        </template>
      </PageHero>

      <section class="sec pt-steps" aria-labelledby="how-it-works-title">
        <div class="wrap">
          <div class="pt-section-head">
            <p class="pt-eyebrow">{{ t('ui.public.how_it_works', ar ? 'كيف تشارك؟' : 'How it works') }}</p>
            <h2 id="how-it-works-title" class="pt-section-title">{{ ar ? 'خطوات بسيطة للمشاركة' : 'Simple steps to participate' }}</h2>
          </div>
          <div class="pt-steps__grid">
            <article v-for="s in steps" :key="s.n" class="pt-step">
              <span class="pt-step__num" aria-hidden="true">{{ s.n }}</span>
              <div>
                <h3 class="pt-step__title">{{ s.title }}</h3>
                <p class="pt-step__body">{{ s.body }}</p>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section class="sec" aria-labelledby="opportunities-title">
        <div class="wrap">
          <div role="status" aria-live="polite">
            <p v-if="flashSuccess" class="pt-flash">{{ flashSuccess }}</p>
          </div>

          <div class="pt-section-head pt-section-head--row">
            <div>
              <p class="pt-eyebrow">{{ ar ? 'فرص التطوع' : 'Volunteer opportunities' }}</p>
              <h2 id="opportunities-title" class="pt-section-title">{{ ar ? 'الفرص المتاحة' : 'Available opportunities' }}</h2>
            </div>
          </div>

          <div class="pt-toolbar">
            <div class="pt-toolbar__row">
              <label class="pt-field pt-field--grow">
                <span class="pt-field__label">{{ t('ui.public.search', ar ? 'بحث' : 'Search') }}</span>
                <div class="pt-field__control">
                  <svg class="pt-field__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/></svg>
                  <input v-model="q" type="search" class="pt-input" :placeholder="t('ui.public.search_opportunities', ar ? 'ابحث عن فرصة...' : 'Search opportunities...')" @keyup.enter="applyFilters()">
                </div>
              </label>

              <label class="pt-field">
                <span class="pt-field__label">{{ t('ui.public.location', ar ? 'الموقع' : 'Location') }}</span>
                <select v-model="location" class="pt-input pt-select" @change="applyFilters()">
                  <option value="">{{ t('ui.public.all_locations', ar ? 'كل المواقع' : 'All locations') }}</option>
                  <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
                </select>
              </label>

              <label class="pt-field">
                <span class="pt-field__label">{{ t('ui.public.category', ar ? 'نوع المشاركة' : 'Participation type') }}</span>
                <select v-model="mode" class="pt-input pt-select" @change="applyFilters()">
                  <option value="">{{ t('ui.public.all', ar ? 'الكل' : 'All') }}</option>
                  <option value="onsite">{{ t('ui.public.onsite', ar ? 'حضوري' : 'On-site') }}</option>
                  <option value="remote">{{ t('ui.public.remote', ar ? 'عن بُعد' : 'Remote') }}</option>
                </select>
              </label>

              <button type="button" class="pt-btn pt-btn--primary pt-toolbar__apply" @click="applyFilters()">{{ t('ui.public.search', ar ? 'بحث' : 'Search') }}</button>
            </div>

            <div class="pt-chips" aria-label="Status filters">
              <button type="button" class="pt-chip" :class="{ 'is-active': status === 'open' }" :aria-pressed="status === 'open'" @click="status='open'; applyFilters({status:'open'})">
                <span>{{ t('ui.public.open', ar ? 'مفتوحة' : 'Open') }}</span>
                <span class="pt-chip__count">{{ counts.open ?? 0 }}</span>
              </button>
              <button type="button" class="pt-chip" :class="{ 'is-active': status === 'all' }" :aria-pressed="status === 'all'" @click="status='all'; applyFilters({status:'all'})">
                <span>{{ t('ui.public.all', ar ? 'الكل' : 'All') }}</span>
                <span class="pt-chip__count">{{ counts.all ?? 0 }}</span>
              </button>
              <button type="button" class="pt-chip" :class="{ 'is-active': status === 'closed' }" :aria-pressed="status === 'closed'" @click="status='closed'; applyFilters({status:'closed'})">
                <span>{{ t('ui.public.closed', ar ? 'مغلقة' : 'Closed') }}</span>
                <span class="pt-chip__count">{{ counts.closed ?? 0 }}</span>
              </button>
            </div>
          </div>

          <div class="pt-results-bar">
            <p class="pt-results-bar__text">{{ opportunities.length }} {{ ar ? 'نتيجة' : 'results' }}</p>
            <button v-if="hasFilters" type="button" class="pt-link-btn" @click="clearFilters">{{ t('ui.public.clear_filters', ar ? 'مسح الفلاتر' : 'Clear filters') }}</button>
          </div>

          <div v-if="opportunities.length" class="pt-grid">
            <article v-for="item in opportunities" :key="item.id" class="pt-card" :class="{ 'is-closed': !item.isOpen }">
              <div class="pt-card__top">
                <span class="pt-badge" :class="item.isOpen ? 'pt-badge--open' : 'pt-badge--closed'">{{ item.isOpen ? t('ui.public.open', ar ? 'مفتوحة' : 'Open') : t('ui.public.closed', ar ? 'مغلقة' : 'Closed') }}</span>
                <span v-if="item.isRemote" class="pt-badge pt-badge--neutral">{{ t('ui.public.remote', ar ? 'عن بُعد' : 'Remote') }}</span>
              </div>
              <h3 class="pt-card__title">
                <Link :href="item.url">{{ item.title }}</Link>
              </h3>
              <p v-if="item.summary" class="pt-card__summary">{{ item.summary }}</p>
              <dl class="pt-card__meta">
                <div v-if="item.location" class="pt-card__meta-row">
                  <dt>{{ t('ui.public.location', ar ? 'الموقع' : 'Location') }}</dt>
                  <dd>{{ item.location }}</dd>
                </div>
                <div v-if="item.commitment" class="pt-card__meta-row">
                  <dt>{{ t('ui.public.commitment', ar ? 'الالتزام' : 'Commitment') }}</dt>
                  <dd>{{ item.commitment }}</dd>
                </div>
                <div class="pt-card__meta-row">
                  <dt>{{ t('ui.public.deadline', ar ? 'آخر موعد' : 'Deadline') }}</dt>
                  <dd>
                    <span v-if="item.deadline">{{ formatDate(item.deadline) }}</span>
                    <span v-else>{{ ar ? 'مفتوح بدون موعد نهائي' : 'No deadline' }}</span>
                  </dd>
                </div>
              </dl>
              <div class="pt-card__footer">
                <span class="pt-deadline" :class="{ 'is-closed': !item.isOpen }">{{ deadlineLabel(item) }}</span>
                <Link :href="item.url" class="pt-card__action">{{ t('ui.public.view_details', ar ? 'التفاصيل' : 'Details') }}</Link>
              </div>
            </article>
          </div>

          <PublicEmptyState
            v-else
            :title="hasFilters ? t('ui.public.no_results_title', ar ? 'لا توجد نتائج مطابقة' : 'No matching results') : t('ui.public.no_opportunities', ar ? 'لا توجد فرص متاحة حالياً.' : 'No opportunities available right now.')"
            :body="hasFilters ? t('ui.public.no_results_body', ar ? 'جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.' : 'Try adjusting your search or clearing some filters.') : (ar ? 'يمكنك التواصل معنا لمعرفة فرص المشاركة المستقبلية.' : 'You can contact us to learn about future participation opportunities.')"
          >
            <template #actions>
              <button v-if="hasFilters" type="button" class="pt-btn pt-btn--secondary" @click="clearFilters">{{ t('ui.public.clear_filters', ar ? 'مسح الفلاتر' : 'Clear filters') }}</button>
              <Link :href="localPath('contact')" class="pt-btn pt-btn--primary">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
            </template>
          </PublicEmptyState>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.pt-count-pill{display:inline-flex;align-items:center;padding:.35rem .85rem;border-radius:999px;background:color-mix(in srgb,var(--accent,#237E7A) 12%,var(--surface,#fff));color:var(--accent,#237E7A);font-weight:700;font-size:.88rem;border:1px solid color-mix(in srgb,var(--accent,#237E7A) 25%,transparent)}
.pt-steps{background:var(--surface,#fff);border-bottom:1px solid var(--line,#D3DAE6)}
.pt-section-head{margin-bottom:1.25rem}
.pt-section-head--row{display:flex;justify-content:space-between;gap:1rem;align-items:flex-end;flex-wrap:wrap}
.pt-eyebrow{margin:0 0 .35rem;color:var(--accent,#237E7A);font-size:.84rem;font-weight:800}
.pt-section-title{margin:0;color:var(--ink,#14213B);font-size:clamp(1.4rem,3vw,2rem);line-height:1.35}
.pt-steps__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem}
.pt-step{display:flex;gap:1rem;align-items:flex-start;padding:1rem;border:1px solid var(--line,#D3DAE6);border-radius:16px;background:var(--bg,#F1F4F8)}
.pt-step__num{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:color-mix(in srgb,var(--sand,#D8B77F) 28%,var(--surface,#fff));color:var(--ink,#14213B);font-weight:800;flex:none}
.pt-step__title{margin:0 0 .3rem;color:var(--ink,#14213B);font-size:1rem;line-height:1.5}
.pt-step__body{margin:0;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.93rem}
.pt-flash{margin:0 0 1rem;padding:1rem 1.1rem;background:color-mix(in srgb,#16a34a 14%,var(--surface,#fff));border:1px solid color-mix(in srgb,#16a34a 32%,transparent);border-radius:12px;color:color-mix(in srgb,#16a34a 55%,var(--ink,#14213B));font-weight:700}
.pt-toolbar{display:grid;gap:1rem;margin-bottom:1rem}
.pt-toolbar__row{display:flex;flex-wrap:wrap;gap:.85rem;align-items:end}
.pt-field{display:flex;flex-direction:column;gap:.4rem;min-width:0;flex:0 1 220px}
.pt-field--grow{flex:1 1 260px}
.pt-field__label{font-size:.84rem;font-weight:700;color:var(--ink-soft,#4B5873)}
.pt-field__control{position:relative}
.pt-field__icon{position:absolute;top:50%;inset-inline-start:.85rem;transform:translateY(-50%);color:var(--ink-soft,#7b8798);pointer-events:none}
.pt-input{width:100%;min-height:48px;padding:.75rem .95rem;border:1px solid var(--line,#D3DAE6);border-radius:12px;background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit}
.pt-field__control .pt-input{padding-inline-start:2.5rem}
.pt-input:focus{outline:none;border-color:var(--accent,#237E7A);box-shadow:0 0 0 4px color-mix(in srgb,var(--accent,#237E7A) 12%,transparent)}
.pt-select{appearance:none;background-image:linear-gradient(45deg,transparent 50%,var(--ink-soft,#64748b) 50%),linear-gradient(135deg,var(--ink-soft,#64748b) 50%,transparent 50%);background-position:calc(100% - 18px) calc(50% - 2px),calc(100% - 12px) calc(50% - 2px);background-size:6px 6px,6px 6px;background-repeat:no-repeat;padding-inline-end:2.2rem}
[dir="rtl"] .pt-select{background-position:18px calc(50% - 2px),12px calc(50% - 2px)}
.pt-toolbar__apply{min-height:48px}
.pt-chips{display:flex;flex-wrap:wrap;gap:.6rem}
.pt-chip{display:inline-flex;align-items:center;gap:.55rem;padding:.55rem .9rem;border-radius:999px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-size:.88rem;font-weight:700;cursor:pointer}
.pt-chip.is-active{background:var(--accent,#237E7A);border-color:var(--accent,#237E7A);color:#fff}
.pt-chip__count{min-width:1.4rem;padding:.1rem .4rem;border-radius:999px;background:color-mix(in srgb,currentColor 12%,transparent);font-size:.76rem;line-height:1.4;text-align:center}
.pt-results-bar{display:flex;justify-content:space-between;gap:1rem;align-items:center;margin:0 0 1rem;flex-wrap:wrap}
.pt-results-bar__text{margin:0;color:var(--ink-soft,#4B5873);font-size:.9rem;font-weight:700}
.pt-link-btn{background:none;border:0;padding:0;color:var(--accent,#237E7A);font:inherit;font-weight:700;cursor:pointer;text-decoration:underline;text-underline-offset:3px}
.pt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:1.25rem}
.pt-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:18px;padding:1.2rem;display:flex;flex-direction:column;gap:.85rem;box-shadow:0 6px 20px rgba(20,33,59,.04)}
.pt-card.is-closed{opacity:.82}
.pt-card__top{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center}
.pt-badge{display:inline-flex;align-items:center;padding:.28rem .7rem;border-radius:999px;font-size:.78rem;font-weight:700;border:1px solid transparent}
.pt-badge--open{background:color-mix(in srgb,#16a34a 14%,var(--surface,#fff));color:color-mix(in srgb,#16a34a 55%,var(--ink,#14213B));border-color:color-mix(in srgb,#16a34a 32%,transparent)}
.pt-badge--closed{background:color-mix(in srgb,var(--ink,#14213B) 8%,var(--surface,#fff));color:var(--ink-soft,#4b5563);border-color:var(--line,#e5e7eb)}
.pt-badge--neutral{background:color-mix(in srgb,var(--accent,#237E7A) 10%,var(--surface,#fff));color:var(--accent,#237E7A);border-color:color-mix(in srgb,var(--accent,#237E7A) 18%,transparent)}
.pt-card__title{margin:0;font-size:1.1rem;line-height:1.6;color:var(--ink,#14213B)}
.pt-card__title a{color:inherit;text-decoration:none}
.pt-card__title a:hover{color:var(--accent,#237E7A)}
.pt-card__summary{margin:0;color:var(--ink-soft,#4B5873);line-height:1.85;font-size:.94rem}
.pt-card__meta{margin:0;display:grid;gap:.55rem;padding:.85rem 0;border-top:1px solid var(--line,#edf0f4);border-bottom:1px solid var(--line,#edf0f4)}
.pt-card__meta-row{display:grid;grid-template-columns:minmax(90px,.8fr) minmax(0,1.4fr);gap:.6rem;font-size:.86rem}
.pt-card__meta-row dt{color:var(--ink-soft,#64748b);font-weight:700}
.pt-card__meta-row dd{margin:0;color:var(--ink,#14213B);line-height:1.6}
.pt-card__footer{display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-top:auto}
.pt-deadline{font-size:.84rem;font-weight:700;color:var(--sand-ink,#b45309)}
.pt-deadline.is-closed{color:var(--ink-soft,#6b7280)}
.pt-card__action{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:.6rem 1rem;border-radius:10px;background:var(--accent,#237E7A);color:#fff;text-decoration:none;font-weight:700}
.pt-card__action:hover{filter:brightness(.96)}
.pt-btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:.75rem 1.1rem;border-radius:12px;border:1px solid transparent;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.pt-btn--primary{background:var(--accent,#237E7A);color:#fff}
.pt-btn--secondary{background:transparent;color:var(--ink,#14213B);border-color:var(--line,#D3DAE6)}
.pt-link-btn:focus-visible,.pt-chip:focus-visible,.pt-btn:focus-visible,.pt-input:focus-visible,.pt-card__action:focus-visible{outline:3px solid color-mix(in srgb,var(--accent,#237E7A) 25%,transparent);outline-offset:2px}
@media (max-width: 900px){.pt-steps__grid{grid-template-columns:1fr}}
@media (max-width: 640px){
  .pt-field,.pt-field--grow{flex-basis:100%}
  .pt-toolbar__apply{width:100%}
  .pt-card__meta-row{grid-template-columns:1fr;gap:.15rem}
}
</style>
