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
  page: { type: Object, default: () => ({}) },
  items: { type: Array, default: () => [] },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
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

      <section class="sec" aria-labelledby="funding-list-title">
        <div class="wrap">
          <div style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
              <p style="margin:0 0 .35rem;color:var(--accent,#71BCB7);font-weight:700;">{{ ar ? 'فرص معتمدة' : 'Approved opportunities' }}</p>
              <h2 id="funding-list-title" style="margin:0;color:var(--ink,#3E5172);">{{ ar ? 'الفرص المتاحة' : 'Available opportunities' }}</h2>
            </div>
            <Link :href="localPath('information-center')" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'مركز المعلومات' : 'Information center' }}</Link>
          </div>

          <div v-if="items.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;">
            <article v-for="item in items" :key="item.id" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;padding:1.15rem;display:flex;flex-direction:column;gap:.55rem;">
              <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;align-items:center;">
                <span style="font-size:.8rem;color:var(--accent,#71BCB7);font-weight:700;">{{ item.category }}</span>
                <span :style="{padding:'.2rem .6rem',borderRadius:'999px',fontSize:'.76rem',fontWeight:'700',background: item.isOpen ? '#ecfdf5':'#f3f4f6', color: item.isOpen ? '#065f46':'#374151'}">{{ item.isOpen ? (ar ? 'مفتوحة' : 'Open') : (ar ? 'مغلقة' : 'Closed') }}</span>
              </div>
              <h3 style="margin:0;color:var(--ink,#3E5172);font-size:1.05rem;line-height:1.6;">
                <Link v-if="item.url" :href="item.url" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
                <span v-else>{{ item.title }}</span>
              </h3>
              <p v-if="item.summary" style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.75;font-size:.94rem;">{{ item.summary }}</p>
              <div style="margin-top:auto;display:flex;gap:.6rem;flex-wrap:wrap;font-size:.82rem;color:var(--ink-soft,#6b7280);">
                <span v-if="item.donorName">{{ item.donorName }}</span>
                <span v-if="item.deadline">{{ ar ? 'آخر موعد:' : 'Deadline:' }} {{ formatDate(item.deadline) }}</span>
                <span v-if="item.amountLabel">{{ item.amountLabel }}</span>
              </div>
              <Link v-if="item.url" :href="item.url" style="color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ ar ? 'التفاصيل' : 'Details' }}</Link>
            </article>
          </div>

          <p v-else style="color:var(--ink-soft,#6b7280);background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">{{ ar ? 'لا توجد فرص منشورة حالياً. تُعرض هنا فقط الفرص المعتمدة للنشر العام.' : 'No opportunities published yet. Only opportunities approved for public display appear here.' }}</p>

          <p style="margin-top:1.25rem;color:var(--ink-soft,#6b7280);font-size:.88rem;line-height:1.7;">{{ ar ? 'ملاحظة: لا تُعرض بيانات مالية أو تعاقدية غير معتمدة للنشر. للاستفسار، تواصل مع الجمعية عبر القنوات الرسمية.' : 'Note: Unapproved financial or contractual data is not displayed. For inquiries, contact the association through official channels.' }}</p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
