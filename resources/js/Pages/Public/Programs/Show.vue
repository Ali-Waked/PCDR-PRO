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

const { locale, direction, alternateUrl, localPath, site, t } = useI18n()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.record?.title || '')
const description = computed(() => props.meta?.description || props.record?.summary || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))

const sections = computed(() => [
  { key: 'objectives', label: ar.value ? 'الأهداف' : 'Objectives', value: props.record?.objectives },
  { key: 'targetGroups', label: ar.value ? 'الفئات المستهدفة' : 'Target groups', value: props.record?.targetGroups },
  { key: 'activities', label: ar.value ? 'الأنشطة' : 'Activities', value: props.record?.activities },
  { key: 'expectedResults', label: ar.value ? 'النتائج المتوقعة' : 'Expected results', value: props.record?.expectedResults },
].filter((section) => section.value))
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
      <PageHero :title="record.title" :eyebrow="record.pillar || (ar ? 'برامجنا' : 'Our Programs')">
        <template #description>{{ record.summary }}</template>
      </PageHero>

      <section class="sec">
        <div class="wrap" style="display:grid;gap:1.5rem;">
          <nav :aria-label="ar ? 'مسار التنقل' : 'Breadcrumb'" style="font-size:.9rem;color:var(--ink-soft,#6b7280);">
            <Link :href="localPath('programs')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'البرامج' : 'Programs' }}</Link>
            <span aria-hidden="true"> / </span>
            <span>{{ record.title }}</span>
          </nav>

          <img v-if="record.coverUrl" :src="record.coverUrl" :alt="record.coverAlt || record.title" style="width:100%;max-height:420px;object-fit:cover;border-radius:16px;border:1px solid #e6e2da;">

          <p v-if="record.summary" style="margin:0;color:#374151;line-height:1.9;font-size:1.05rem;">{{ record.summary }}</p>

          <div v-if="sections.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
            <article v-for="section in sections" :key="section.key" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.25rem;">
              <h2 style="margin:0 0 .6rem;color:var(--ink,#3E5172);font-size:1.05rem;">{{ section.label }}</h2>
              <p style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.85;white-space:pre-line;">{{ section.value }}</p>
            </article>
          </div>

          <p v-if="!sections.length" style="color:var(--ink-soft,#6b7280);background:var(--surface,#fff);border:1px dashed var(--line,#d8d2c8);border-radius:12px;padding:1rem;">
            {{ ar ? 'سيتم نشر تفاصيل هذا البرنامج عند اعتمادها.' : 'Detailed information for this program will be published once approved.' }}
          </p>

          <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <Link :href="localPath('programs')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'كل البرامج' : 'All programs' }}</Link>
            <Link :href="localPath('contact')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
          </div>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
