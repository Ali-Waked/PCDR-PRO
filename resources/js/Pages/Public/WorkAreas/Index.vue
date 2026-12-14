<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  items: { type: Array, default: () => [] },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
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
      <meta property="og:type" content="website">
      <meta property="og:title" :content="props.meta?.og?.title || title">
      <meta property="og:description" :content="props.meta?.og?.description || description">
      <meta property="og:url" :content="props.meta?.og?.url || props.meta?.canonical">
    </Head>
    <ProPrototypeSprite />
    <a class="skip" href="#top">{{ skipLabel }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="homeUrl" :anchor-base="homeUrl" />
    <main id="top">
      <PageHero :title="page.title" :eyebrow="page.eyebrow">
        <template #description>{{ page.lead }}</template>
      </PageHero>
      <section class="sec" aria-labelledby="work-areas-title">
        <div class="wrap">
          <h2 id="work-areas-title" class="sr-only">{{ page.title }}</h2>
          <div v-if="items.length" class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1.25rem;">
            <article v-for="item in items" :key="item.id" class="card" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.25rem;">
              <div style="display:flex;gap:.75rem;align-items:flex-start;">
                <span v-if="item.icon" aria-hidden="true" style="font-size:1.5rem;line-height:1;color:var(--ink,#3E5172);">{{ item.icon }}</span>
                <div>
                  <h3 style="margin:0 0 .5rem;font-size:1.1rem;color:var(--ink,#3E5172);">{{ item.title }}</h3>
                  <p v-if="item.summary" style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.75;">{{ item.summary }}</p>
                </div>
              </div>
            </article>
          </div>
          <p v-else style="color:var(--ink-soft,#6b7280);">{{ locale === 'ar' ? 'لا توجد مجالات عمل منشورة حالياً.' : 'No published work areas yet.' }}</p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
