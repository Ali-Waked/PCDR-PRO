<script setup>
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import GeoJsonMap from '../../../Components/Public/GeoJsonMap.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  sections: { type: Array, default: () => [] },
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
    </Head>
    <ProPrototypeSprite />
    <a class="skip" href="#top">{{ skipLabel }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="homeUrl" :anchor-base="homeUrl" />
    <main id="top">
      <PageHero :title="page.title" :eyebrow="page.eyebrow">
        <template #description>{{ page.lead }}</template>
      </PageHero>

      <section class="sec" aria-labelledby="center-sections-title">
        <div class="wrap">
          <div class="section-head" style="margin-bottom:1.25rem;">
            <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'مكونات المركز' : 'Center Components' }}</p>
            <h2 id="center-sections-title" style="margin:0;color:#3E5172;">{{ ar ? 'معلومات وتحليل وتوثيق لدعم القرار الإنساني' : 'Information, analysis and documentation for humanitarian decision-making' }}</h2>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
            <article v-for="s in sections" :key="s.key" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.1rem;">
              <h3 style="margin:0 0 .5rem;color:#3E5172;font-size:1rem;line-height:1.6;">{{ s.title }}</h3>
              <p style="margin:0;color:#4b5563;line-height:1.75;font-size:.95rem;">{{ s.description }}</p>
            </article>
          </div>
        </div>
      </section>

      <section class="sec" style="background:#f8f6f2;" aria-labelledby="center-reports-title">
        <div class="wrap">
          <div style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
              <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'التقارير والأوراق' : 'Reports & Papers' }}</p>
              <h2 id="center-reports-title" style="margin:0;color:#3E5172;">{{ ar ? 'تقارير الاحتياجات والسياسات والتعافي' : 'Needs, Policy and Recovery Reports' }}</h2>
            </div>
            <Link :href="localPath('reports')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'كل الدراسات والتقارير' : 'All studies & reports' }}</Link>
          </div>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem;">
            <button type="button" @click="filterByType('')" :style="{padding:'.5rem .9rem',borderRadius:'999px',border:'1px solid #d8d2c8',cursor:'pointer',fontWeight:'700',background: activeType==='' ? '#3E5172':'#fff', color: activeType==='' ? '#fff':'#3E5172'}">{{ ar ? 'الكل' : 'All' }}</button>
            <button v-for="opt in (filters.types || [])" :key="opt.value" type="button" @click="filterByType(opt.value)" :style="{padding:'.5rem .9rem',borderRadius:'999px',border:'1px solid #d8d2c8',cursor:'pointer',fontWeight:'700',background: activeType===opt.value ? '#3E5172':'#fff', color: activeType===opt.value ? '#fff':'#3E5172'}">{{ opt.label }}</button>
          </div>
          <div v-if="reports.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;">
            <article v-for="item in reports" :key="item.id" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1rem;">
              <p style="margin:0 0 .4rem;font-size:.8rem;color:#71BCB7;font-weight:700;">{{ typeLabel(item.type) }}</p>
              <h3 style="margin:0 0 .5rem;color:#3E5172;font-size:1.02rem;line-height:1.6;">
                <Link v-if="item.slug" :href="`${localPath('reports')}/${item.slug}`" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
                <span v-else>{{ item.title }}</span>
              </h3>
              <p v-if="item.summary" style="margin:0 0 .75rem;color:#4b5563;line-height:1.75;font-size:.94rem;">{{ item.summary }}</p>
              <div style="display:flex;gap:.75rem;flex-wrap:wrap;font-size:.8rem;color:#6b7280;">
                <span v-if="item.publicationDate">{{ formatDate(item.publicationDate) }}</span>
                <span v-if="item.sourceName">{{ item.sourceName }}</span>
              </div>
              <a v-if="item.fileUrl" :href="item.fileUrl" target="_blank" rel="noopener" style="display:inline-block;margin-top:.75rem;color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'تحميل الملف' : 'Download' }}</a>
            </article>
          </div>
          <p v-else style="color:#6b7280;background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">{{ ar ? 'لا توجد تقارير منشورة ضمن هذا التصنيف حالياً. سيتم نشر التقارير المعتمدة هنا عند توفرها.' : 'No published reports in this category yet. Approved reports will be published here when available.' }}</p>
        </div>
      </section>

      <section class="sec" aria-labelledby="center-maps-title">
        <div class="wrap">
          <div style="margin-bottom:1rem;">
            <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'الخرائط والبيانات المكانية' : 'Maps & Spatial Data' }}</p>
            <h2 id="center-maps-title" style="margin:0;color:#3E5172;">{{ ar ? 'خرائط التدخلات والمناطق المتضررة' : 'Intervention and Affected-Areas Maps' }}</h2>
          </div>
          <div v-if="mapItems.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem;">
            <GeoJsonMap v-for="layer in mapItems" :key="layer.id" :layer="layer" :locale="locale" />
          </div>
          <div v-else style="background:#fff;border:1px dashed #d8d2c8;border-radius:16px;padding:1.25rem;color:#4b5563;line-height:1.8;">
            <p style="margin:0 0 .5rem;font-weight:700;color:#3E5172;">{{ ar ? 'لا توجد خرائط منشورة حالياً' : 'No maps published yet' }}</p>
            <p style="margin:0;">{{ ar ? 'يتم عرض الخرائط والبيانات الجغرافية هنا فقط بعد التحقق من مصدرها واعتمادها للنشر، وبما لا يكشف مواقع حساسة أو بيانات تعرض الأفراد أو العمليات للخطر.' : 'Maps and geographic data are displayed here only after source verification and publication approval, and without exposing sensitive locations or data that could put people or operations at risk.' }}</p>
          </div>
        </div>
      </section>

      <section class="sec" style="background:#f8f6f2;" aria-labelledby="center-projects-title">
        <div class="wrap">
          <div style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
              <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'قاعدة المشروعات' : 'Projects Database' }}</p>
              <h2 id="center-projects-title" style="margin:0;color:#3E5172;">{{ ar ? 'قاعدة بيانات المشروعات والاحتياجات التمويلية' : 'Projects and Funding Needs Database' }}</h2>
            </div>
            <Link :href="localPath('projects')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'كل المشروعات' : 'All projects' }}</Link>
          </div>
          <div v-if="projects.length" style="overflow:auto;background:#fff;border:1px solid #e6e2da;border-radius:16px;">
            <table style="width:100%;border-collapse:collapse;min-width:640px;">
              <thead>
                <tr style="background:#fbfaf7;color:#3E5172;text-align:inherit;">
                  <th style="padding:.9rem;border-bottom:1px solid #e6e2da;">{{ ar ? 'المشروع' : 'Project' }}</th>
                  <th style="padding:.9rem;border-bottom:1px solid #e6e2da;">{{ ar ? 'مجال العمل' : 'Work area' }}</th>
                  <th style="padding:.9rem;border-bottom:1px solid #e6e2da;">{{ ar ? 'الحالة' : 'Status' }}</th>
                  <th style="padding:.9rem;border-bottom:1px solid #e6e2da;">{{ ar ? 'رابط' : 'Link' }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in projects" :key="p.id">
                  <td style="padding:.9rem;border-bottom:1px solid #f0ece5;vertical-align:top;">
                    <strong style="color:#3E5172;display:block;">{{ p.title }}</strong>
                    <span v-if="p.summary" style="color:#6b7280;font-size:.9rem;line-height:1.6;">{{ p.summary }}</span>
                  </td>
                  <td style="padding:.9rem;border-bottom:1px solid #f0ece5;vertical-align:top;color:#4b5563;">{{ p.pillar || '—' }}</td>
                  <td style="padding:.9rem;border-bottom:1px solid #f0ece5;vertical-align:top;color:#4b5563;">{{ p.status || '—' }}</td>
                  <td style="padding:.9rem;border-bottom:1px solid #f0ece5;vertical-align:top;"><Link :href="p.url" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'عرض' : 'View' }}</Link></td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-else style="color:#6b7280;background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">{{ ar ? 'لا توجد مشروعات منشورة للعرض العام حالياً. تعرض هنا المشروعات والاحتياجات التمويلية المعتمدة للنشر فقط.' : 'No publicly published projects available right now. Only projects and funding needs approved for publication are shown here.' }}</p>
          <p style="margin-top:.75rem;color:#6b7280;font-size:.88rem;">{{ ar ? 'ملاحظة: لا تُعرض بيانات حساسة أو مالية غير معتمدة للنشر.' : 'Note: Sensitive or unpublished financial data is not displayed.' }}</p>
        </div>
      </section>

      <section class="sec" aria-labelledby="center-funding-title">
        <div class="wrap">
          <div style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
              <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'الشراكات والتمويل' : 'Partnerships & Funding' }}</p>
              <h2 id="center-funding-title" style="margin:0;color:#3E5172;">{{ ar ? 'فرص التمويل والشراكة' : 'Funding and Partnership Opportunities' }}</h2>
            </div>
            <Link :href="localPath('funding-opportunities')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'كل الفرص' : 'All opportunities' }}</Link>
          </div>

          <div v-if="fundingOpportunities.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
            <article v-for="item in fundingOpportunities" :key="item.id" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1rem;display:flex;flex-direction:column;gap:.5rem;">
              <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;flex-wrap:wrap;">
                <span style="font-size:.78rem;color:#71BCB7;font-weight:700;">{{ item.category }}</span>
                <span :style="{padding:'.2rem .6rem',borderRadius:'999px',fontSize:'.76rem',fontWeight:'700',background: item.isOpen ? '#ecfdf5':'#f3f4f6', color: item.isOpen ? '#065f46':'#374151'}">{{ item.isOpen ? (ar ? 'مفتوحة' : 'Open') : (ar ? 'مغلقة' : 'Closed') }}</span>
              </div>
              <h3 style="margin:0;color:#3E5172;font-size:1rem;line-height:1.6;">
                <Link v-if="item.url" :href="item.url" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
                <span v-else>{{ item.title }}</span>
              </h3>
              <p v-if="item.summary" style="margin:0;color:#4b5563;line-height:1.7;font-size:.92rem;">{{ item.summary }}</p>
              <div style="margin-top:auto;display:flex;gap:.6rem;flex-wrap:wrap;font-size:.8rem;color:#6b7280;">
                <span v-if="item.donorName">{{ item.donorName }}</span>
                <span v-if="item.deadline">{{ formatDate(item.deadline) }}</span>
                <span v-if="item.amountLabel">{{ item.amountLabel }}</span>
              </div>
              <Link v-if="item.url" :href="item.url" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'التفاصيل' : 'Details' }}</Link>
            </article>
          </div>
          <p v-else style="color:#6b7280;background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">{{ ar ? 'لا توجد فرص تمويل أو شراكة منشورة حالياً. تُعرض هنا فقط الفرص المعتمدة للنشر العام.' : 'No funding or partnership opportunities are published yet. Only opportunities approved for public display appear here.' }}</p>
        </div>
      </section>

      <section class="sec" aria-labelledby="center-indicators-title">
        <div class="wrap">
          <div style="margin-bottom:1rem;">
            <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'المؤشرات' : 'Indicators' }}</p>
            <h2 id="center-indicators-title" style="margin:0;color:#3E5172;">{{ ar ? 'مؤشرات الحماية الاجتماعية والفئات الأكثر هشاشة' : 'Social Protection & Vulnerable Groups Indicators' }}</h2>
          </div>
          <div v-if="indicators.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
            <article v-for="ind in indicators" :key="ind.id" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1rem;">
              <p style="margin:0 0 .35rem;color:#6b7280;font-size:.82rem;">{{ ind.period || (ar ? 'فترة غير محددة' : 'Period not specified') }}</p>
              <h3 style="margin:0 0 .5rem;color:#3E5172;font-size:1rem;line-height:1.6;">{{ ind.title }}</h3>
              <p style="margin:0;color:#3E5172;font-size:1.6rem;font-weight:800;">{{ ind.value || '—' }} <span v-if="ind.unit" style="font-size:.9rem;font-weight:700;color:#6b7280;">{{ ind.unit }}</span></p>
              <p v-if="ind.summary" style="margin:.5rem 0 0;color:#4b5563;line-height:1.7;font-size:.92rem;">{{ ind.summary }}</p>
              <div style="margin-top:.75rem;font-size:.8rem;color:#6b7280;display:grid;gap:.2rem;">
                <span v-if="ind.geographicScope"><strong style="color:#3E5172;">{{ ar ? 'النطاق:' : 'Scope:' }}</strong> {{ ind.geographicScope }}</span>
                <span v-if="ind.sourceName"><strong style="color:#3E5172;">{{ ar ? 'المصدر:' : 'Source:' }}</strong> {{ ind.sourceName }}</span>
                <span v-if="ind.asOfDate"><strong style="color:#3E5172;">{{ ar ? 'آخر تحديث:' : 'Updated:' }}</strong> {{ formatDate(ind.asOfDate) }}</span>
              </div>
              <p v-if="ind.methodologyNote" style="margin:.6rem 0 0;color:#6b7280;font-size:.8rem;line-height:1.6;">{{ ind.methodologyNote }}</p>
            </article>
          </div>
          <p v-else style="color:#6b7280;background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">{{ ar ? 'لا توجد مؤشرات منشورة حالياً. عند النشر، سيظهر كل مؤشر مع قيمته ومصدره وتاريخ آخر تحديث.' : 'No published indicators yet. When published, each indicator will show its value, source, and last update date.' }}</p>
        </div>
      </section>

      <section class="sec" style="background:#3E5172;color:#fff;">
        <div class="wrap" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;">
          <div>
            <h2 style="margin:0 0 .5rem;color:#fff;">{{ ar ? 'الشراكات والتنسيق الإنساني' : 'Partnerships & Humanitarian Coordination' }}</h2>
            <p style="margin:0;color:rgba(255,255,255,.88);max-width:720px;line-height:1.8;">{{ ar ? 'للتنسيق أو طلب معلومات أو مشاركة تقارير وبيانات معتمدة، تواصل مع فريق الجمعية.' : 'For coordination, information requests, or sharing approved reports and data, contact the PCDR team.' }}</p>
          </div>
          <Link :href="localPath('contact')" style="display:inline-flex;padding:.8rem 1.2rem;border-radius:999px;background:#71BCB7;color:#16323d;text-decoration:none;font-weight:800;">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
