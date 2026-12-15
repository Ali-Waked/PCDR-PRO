<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import DirectionalIcon from '../../../Components/Public/DirectionalIcon.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  record: { type: Object, default: () => ({}) },
  related: { type: Array, default: () => [] },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.record?.title || '')
const description = computed(() => props.meta?.description || props.record?.summary || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const ar = computed(() => locale.value === 'ar')
const copied = ref(false)

const typeLabels = computed(() => ({
  humanitarian_need: ar.value ? 'تقرير احتياجات إنسانية' : 'Humanitarian Needs Report',
  needs_assessment: ar.value ? 'تقييم احتياجات' : 'Needs Assessment',
  research: ar.value ? 'دراسة وبحث' : 'Research Study',
  policy_paper: ar.value ? 'ورقة سياسات' : 'Policy Paper',
  periodic_report: ar.value ? 'تقرير دوري' : 'Periodic Report',
  annual_report: ar.value ? 'تقرير سنوي' : 'Annual Report',
  early_recovery: ar.value ? 'تعافي مبكر' : 'Early Recovery',
  reconstruction: ar.value ? 'إعادة إعمار' : 'Reconstruction',
  general: ar.value ? 'تقرير عام' : 'General Report',
}))

const typeLabel = computed(() => typeLabels.value[props.record?.type] || props.record?.type || '')
const fileIsPdf = computed(() => String(props.record?.fileMime || '').includes('pdf') || String(props.record?.fileName || '').toLowerCase().endsWith('.pdf'))
const fileSizeLabel = computed(() => {
  const n = Number(props.record?.fileSize)
  if (!Number.isFinite(n) || n <= 0) return ''
  if (n < 1024 * 1024) return `${Math.max(1, Math.round(n / 1024))} KB`
  return `${(n / (1024 * 1024)).toFixed(1)} MB`
})

const metaRows = computed(() => [
  { label: t('ui.public.type', ar.value ? 'النوع' : 'Type'), value: typeLabel.value },
  { label: t('ui.public.published_on', ar.value ? 'تاريخ النشر' : 'Published'), value: props.record?.publicationDate ? formatDate(props.record.publicationDate) : '' },
  { label: t('ui.public.author', ar.value ? 'الجهة/المؤلف' : 'Author/Entity'), value: props.record?.authorName || props.record?.sourceName || '' },
  { label: t('ui.public.geographic_scope', ar.value ? 'النطاق الجغرافي' : 'Geographic scope'), value: props.record?.geographicScope || '' },
  { label: t('ui.public.language', ar.value ? 'اللغة' : 'Language'), value: ar.value ? 'العربية' : 'English' },
  { label: t('ui.public.file_size', ar.value ? 'حجم الملف' : 'File size'), value: fileSizeLabel.value },
].filter((r) => r.value))

const shareUrl = computed(() => props.meta?.canonical || (typeof window !== 'undefined' ? window.location.href : ''))

async function copyLink() {
  try {
    await navigator.clipboard.writeText(shareUrl.value)
    copied.value = true
    setTimeout(() => { copied.value = false }, 1800)
  } catch {
    copied.value = false
  }
}

function detailUrl(item) {
  return item?.slug ? `${localPath('reports')}/${item.slug}` : null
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
      <meta property="og:type" content="article">
      <meta property="og:title" :content="props.meta?.og?.title || title">
      <meta property="og:description" :content="props.meta?.og?.description || description">
    </Head>
    <ProPrototypeSprite />
    <a class="skip" href="#top">{{ skipLabel }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="homeUrl" :anchor-base="homeUrl" />
    <main id="top">
      <PageHero :title="record.title" :eyebrow="ar ? 'الدراسات والتقارير' : 'Studies & Reports'">
        <template #description>{{ record.summary }}</template>
        <template #meta>
          <span v-if="typeLabel" class="rd-badge">{{ typeLabel }}</span>
          <span v-if="record.publicationDate" class="rd-meta-pill">{{ formatDate(record.publicationDate) }}</span>
          <span v-if="record.authorName || record.sourceName" class="rd-meta-pill">{{ record.authorName || record.sourceName }}</span>
        </template>
      </PageHero>

      <section class="sec rd-sec">
        <div class="wrap">
          <p class="rd-back">
            <Link :href="localPath('reports')" class="group rd-back__link">
              <DirectionalIcon direction="back" :size="16" />
              <span>{{ ar ? 'العودة إلى الدراسات والتقارير' : 'Back to Studies & Reports' }}</span>
            </Link>
          </p>

          <div class="rd-layout">
            <article class="rd-main">
              <figure v-if="record.coverUrl" class="rd-cover">
                <img :src="record.coverUrl" :alt="record.coverAlt || record.title" loading="eager" decoding="async">
              </figure>

              <section v-if="record.summary" class="rd-block" :aria-label="t('ui.public.summary', ar ? 'ملخص تنفيذي' : 'Executive summary')">
                <p class="rd-block__eyebrow">{{ t('ui.public.summary', ar ? 'ملخص تنفيذي' : 'Executive summary') }}</p>
                <p class="rd-summary">{{ record.summary }}</p>
              </section>

              <section v-if="record.body" class="rd-block" :aria-label="t('ui.public.report_body', ar ? 'نص التقرير' : 'Full report')">
                <p class="rd-block__eyebrow">{{ t('ui.public.report_body', ar ? 'نص التقرير' : 'Full report') }}</p>
                <div class="rich-content rd-body" v-html="record.body"></div>
              </section>

              <section v-if="record.fileUrl && fileIsPdf" class="rd-block" aria-labelledby="pdf-preview-title">
                <div class="rd-block__head">
                  <div>
                    <p class="rd-block__eyebrow">{{ t('ui.public.download_file', ar ? 'تحميل الملف' : 'Download file') }}</p>
                    <h2 id="pdf-preview-title" class="rd-block__title">{{ t('ui.public.pdf_preview', ar ? 'معاينة ملف PDF' : 'PDF preview') }}</h2>
                  </div>
                  <a :href="record.fileUrl" target="_blank" rel="noopener" class="rd-btn rd-btn--secondary">{{ t('ui.public.open_pdf', ar ? 'فتح الملف' : 'Open PDF') }}</a>
                </div>
                <div class="rd-pdf-frame">
                  <iframe :src="record.fileUrl" :title="record.title || (ar ? 'معاينة التقرير' : 'Report preview')" loading="lazy"></iframe>
                </div>
              </section>
            </article>

            <aside class="rd-aside" :aria-label="ar ? 'معلومات التقرير' : 'Report information'">
              <div class="rd-card">
                <p class="rd-card__eyebrow">{{ ar ? 'بيانات التقرير' : 'Report details' }}</p>
                <dl class="rd-meta">
                  <div v-for="row in metaRows" :key="row.label" class="rd-meta__row">
                    <dt>{{ row.label }}</dt>
                    <dd>{{ row.value }}</dd>
                  </div>
                </dl>

                <div class="rd-card__actions">
                  <a v-if="record.fileUrl" :href="record.fileUrl" target="_blank" rel="noopener" class="rd-btn rd-btn--primary rd-btn--full">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>{{ record.fileLabel || t('ui.public.download_pdf', ar ? 'تحميل PDF' : 'Download PDF') }}</span>
                  </a>
                  <a v-if="record.externalUrl" :href="record.externalUrl" target="_blank" rel="noopener noreferrer" class="rd-btn rd-btn--secondary rd-btn--full">{{ ar ? 'المصدر الخارجي' : 'External source' }}</a>
                </div>

                <div class="rd-share">
                  <p class="rd-share__label">{{ t('ui.public.share', ar ? 'مشاركة' : 'Share') }}</p>
                  <div class="rd-share__actions">
                    <button type="button" class="rd-share__btn" @click="copyLink">{{ copied ? t('ui.public.copied', ar ? 'تم النسخ' : 'Copied') : t('ui.public.copy_link', ar ? 'نسخ الرابط' : 'Copy link') }}</button>
                    <a class="rd-share__btn" :href="`https://wa.me/?text=${encodeURIComponent((record.title || '') + ' ' + shareUrl)}`" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                    <a class="rd-share__btn" :href="`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`" target="_blank" rel="noopener noreferrer">Facebook</a>
                  </div>
                </div>
              </div>
            </aside>
          </div>

          <section v-if="related.length" class="rd-related" aria-labelledby="related-reports-title">
            <div class="rd-related__head">
              <p class="rd-block__eyebrow">{{ ar ? 'المزيد' : 'More' }}</p>
              <h2 id="related-reports-title" class="rd-block__title">{{ t('ui.public.related_reports', ar ? 'تقارير ذات صلة' : 'Related reports') }}</h2>
            </div>
            <div class="rd-related__grid">
              <article v-for="item in related" :key="item.id" class="rd-related-card">
                <p class="rd-related-card__type">{{ typeLabels[item.type] || item.type }}</p>
                <h3 class="rd-related-card__title">
                  <Link v-if="detailUrl(item)" :href="detailUrl(item)">{{ item.title }}</Link>
                  <span v-else>{{ item.title }}</span>
                </h3>
                <p v-if="item.summary" class="rd-related-card__summary">{{ item.summary }}</p>
                <div class="rd-related-card__meta">
                  <span v-if="item.publicationDate">{{ formatDate(item.publicationDate) }}</span>
                </div>
              </article>
            </div>
          </section>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.rd-sec{background:var(--bg,#F1F4F8)}
.rd-back{margin:0 0 1rem}
.rd-back a{color:var(--accent,#237E7A);font-weight:700;text-decoration:none}
.rd-back a:hover{text-decoration:underline}
.rd-layout{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(280px,.9fr);gap:1.5rem;align-items:start}
.rd-main{display:grid;gap:1.25rem;min-width:0}
.rd-cover{margin:0;background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;overflow:hidden}
.rd-cover img{width:100%;max-height:460px;object-fit:cover;display:block}
.rd-block{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;padding:1.25rem 1.25rem}
.rd-block__head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;flex-wrap:wrap;margin-bottom:1rem}
.rd-block__eyebrow{margin:0 0 .45rem;color:var(--accent,#237E7A);font-size:.82rem;font-weight:800}
.rd-block__title{margin:0;color:var(--ink,#14213B);font-size:1.25rem;line-height:1.5}
.rd-summary{margin:0;color:var(--ink,#14213B);font-size:1.04rem;line-height:2}
.rd-body{color:var(--ink-soft,#4B5873);font-size:1rem;line-height:1.95;max-width:70ch}
.rd-body :deep(p),.rd-body :deep(li),.rd-body :deep(blockquote){line-height:1.95}
.rd-body :deep(h2),.rd-body :deep(h3),.rd-body :deep(h4){color:var(--ink,#14213B);margin:1.25em 0 .55em;line-height:1.5}
.rd-body :deep(ul),.rd-body :deep(ol){padding-inline-start:1.3rem}
.rd-body :deep(blockquote){margin:1rem 0;padding:.9rem 1rem;border-inline-start:4px solid var(--sand,#D8B77F);background:color-mix(in srgb,var(--sand,#D8B77F) 10%,transparent);border-radius:0 10px 10px 0;color:var(--ink,#14213B)}
.rd-body :deep(table){width:100%;border-collapse:collapse;display:block;overflow-x:auto}
.rd-body :deep(th),.rd-body :deep(td){padding:.7rem .75rem;border:1px solid var(--line,#D3DAE6);text-align:start}
.rd-body :deep(img){max-width:100%;height:auto;border-radius:12px}
.rd-pdf-frame{border:1px solid var(--line,#D3DAE6);border-radius:14px;overflow:hidden;background:var(--bg,#f8fafc)}
.rd-pdf-frame iframe{width:100%;min-height:72vh;border:0;display:block;background:#fff}
.rd-aside{position:sticky;top:calc(var(--header-h,68px) + 20px)}
.rd-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;padding:1.2rem;box-shadow:0 10px 30px rgba(20,33,59,.05)}
.rd-card__eyebrow{margin:0 0 .9rem;color:var(--ink,#14213B);font-weight:800;font-size:1rem}
.rd-meta{margin:0;display:grid;gap:0}
.rd-meta__row{display:grid;grid-template-columns:minmax(90px,.9fr) minmax(0,1.3fr);gap:.75rem;padding:.75rem 0;border-top:1px solid var(--line,#edf0f4)}
.rd-meta__row:first-child{border-top:0;padding-top:0}
.rd-meta dt{color:var(--ink-soft,#64748b);font-size:.84rem;font-weight:700}
.rd-meta dd{margin:0;color:var(--ink,#14213B);line-height:1.7;font-size:.92rem;overflow-wrap:anywhere}
.rd-card__actions{display:grid;gap:.75rem;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line,#edf0f4)}
.rd-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:46px;padding:.75rem 1rem;border-radius:12px;border:1px solid transparent;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.rd-btn--full{width:100%}
.rd-btn--primary{background:var(--accent,#237E7A);color:#fff}
.rd-btn--primary:hover{filter:brightness(.96)}
.rd-btn--secondary{background:transparent;color:var(--ink,#14213B);border-color:var(--line,#D3DAE6)}
.rd-btn--secondary:hover{border-color:var(--accent,#237E7A);color:var(--accent,#237E7A)}
.rd-share{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line,#edf0f4)}
.rd-share__label{margin:0 0 .6rem;color:var(--ink-soft,#64748b);font-size:.84rem;font-weight:700}
.rd-share__actions{display:flex;flex-wrap:wrap;gap:.5rem}
.rd-share__btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:.45rem .75rem;border-radius:10px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-size:.82rem;font-weight:700;text-decoration:none;cursor:pointer}
.rd-share__btn:hover{border-color:var(--accent,#237E7A);color:var(--accent,#237E7A)}
.rd-badge{display:inline-flex;align-items:center;padding:.3rem .75rem;border-radius:999px;background:color-mix(in srgb,var(--accent,#237E7A) 12%,var(--surface,#fff));color:var(--accent,#237E7A);font-size:.8rem;font-weight:700;border:1px solid color-mix(in srgb,var(--accent,#237E7A) 18%,transparent)}
.rd-meta-pill{display:inline-flex;align-items:center;padding:.3rem .75rem;border-radius:999px;background:var(--surface,rgba(255,255,255,.7));color:var(--ink-soft,#4B5873);font-size:.82rem;font-weight:600;border:1px solid var(--line,#D3DAE6)}
.rd-related{margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--line,#D3DAE6)}
.rd-related__head{margin-bottom:1rem}
.rd-related__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem}
.rd-related-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:16px;padding:1rem}
.rd-related-card__type{margin:0 0 .4rem;color:var(--accent,#237E7A);font-size:.78rem;font-weight:700}
.rd-related-card__title{margin:0;font-size:1rem;line-height:1.65;color:var(--ink,#14213B)}
.rd-related-card__title a{color:inherit;text-decoration:none}
.rd-related-card__title a:hover{color:var(--accent,#237E7A)}
.rd-related-card__summary{margin:.55rem 0 0;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.9rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.rd-related-card__meta{margin-top:.75rem;color:var(--ink-soft,#64748b);font-size:.8rem}
@media (max-width: 980px){
  .rd-layout{grid-template-columns:1fr}
  .rd-aside{position:static}
}
@media (max-width: 640px){
  .rd-block{padding:1rem}
  .rd-meta__row{grid-template-columns:1fr;gap:.2rem}
  .rd-pdf-frame iframe{min-height:56vh}
}
</style>
