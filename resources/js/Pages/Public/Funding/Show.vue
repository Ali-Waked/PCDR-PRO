<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  record: { type: Object, required: true },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.record?.title || '')
const description = computed(() => props.meta?.description || props.record?.summary || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))

const facts = computed(() => [
  { label: ar.value ? 'التصنيف' : 'Category', value: props.record?.category },
  { label: ar.value ? 'الجهة المانحة / الشريكة' : 'Donor / partner', value: props.record?.donorName },
  { label: ar.value ? 'آخر موعد' : 'Deadline', value: props.record?.deadline ? formatDate(props.record.deadline) : null },
  { label: ar.value ? 'النطاق الجغرافي' : 'Geographic scope', value: props.record?.geographicScope },
  { label: ar.value ? 'قيمة التمويل' : 'Funding amount', value: props.record?.amountLabel },
  { label: ar.value ? 'الرمز المرجعي' : 'Reference code', value: props.record?.referenceCode },
].filter((fact) => fact.value !== null && fact.value !== undefined && fact.value !== ''))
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
      <PageHero :title="record.title" :eyebrow="ar ? 'فرصة تمويل وشراكة' : 'Funding & Partnership Opportunity'">
        <template #description>{{ record.summary }}</template>
      </PageHero>

      <section class="sec">
        <div class="wrap" style="display:grid;gap:1.25rem;">
          <nav :aria-label="ar ? 'مسار التنقل' : 'Breadcrumb'" style="font-size:.9rem;color:var(--ink-soft,#6b7280);">
            <Link :href="localPath('funding-opportunities')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'فرص التمويل والشراكة' : 'Funding & Partnership Opportunities' }}</Link>
            <span aria-hidden="true"> / </span>
            <span>{{ record.title }}</span>
          </nav>

          <span :style="{padding:'.25rem .7rem',borderRadius:'999px',fontSize:'.82rem',fontWeight:'700',background: record.isOpen ? '#ecfdf5':'#f3f4f6', color: record.isOpen ? '#065f46':'#374151', justifySelf:'start'}">
            {{ record.isOpen ? (ar ? 'الفرصة مفتوحة' : 'Open') : (ar ? 'الفرصة مغلقة' : 'Closed') }}
          </span>

          <div v-if="facts.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.85rem;background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.15rem;">
            <div v-for="fact in facts" :key="fact.label" style="display:grid;gap:2px;">
              <span style="font-size:.78rem;color:var(--ink-soft,#6b7280);font-weight:700;">{{ fact.label }}</span>
              <span style="color:var(--ink,#3E5172);font-weight:700;">{{ fact.value }}</span>
            </div>
          </div>

          <article v-if="record.description" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.25rem;">
            <h2 style="margin:0 0 .6rem;color:var(--ink,#3E5172);font-size:1.05rem;">{{ ar ? 'الوصف' : 'Description' }}</h2>
            <p style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.85;white-space:pre-line;">{{ record.description }}</p>
          </article>

          <article v-if="record.eligibility" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.25rem;">
            <h2 style="margin:0 0 .6rem;color:var(--ink,#3E5172);font-size:1.05rem;">{{ ar ? 'شروط الأهلية' : 'Eligibility' }}</h2>
            <p style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.85;white-space:pre-line;">{{ record.eligibility }}</p>
          </article>

          <article v-if="record.howToApply" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.25rem;">
            <h2 style="margin:0 0 .6rem;color:var(--ink,#3E5172);font-size:1.05rem;">{{ ar ? 'آلية التقديم' : 'How to apply' }}</h2>
            <p style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.85;white-space:pre-line;">{{ record.howToApply }}</p>
          </article>

          <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <Link :href="localPath('funding-opportunities')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'كل الفرص' : 'All opportunities' }}</Link>
            <Link :href="localPath('contact')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
          </div>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
