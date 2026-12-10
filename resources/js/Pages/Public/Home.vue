<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProAboutTabs from '../../Components/RedesignHome/ProAboutTabs.vue'
import ProHeroCarousel from '../../Components/RedesignHome/ProHeroCarousel.vue'
import ProImpact from '../../Components/RedesignHome/ProImpact.vue'
import ProPrograms from '../../Components/RedesignHome/ProPrograms.vue'
import ProMediaGallery from '../../Components/RedesignHome/ProMediaGallery.vue'
import ProNewsTabs from '../../Components/RedesignHome/ProNewsTabs.vue'
import ProPillHeader from '../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProStories from '../../Components/RedesignHome/ProStories.vue'
import ProTicker from '../../Components/RedesignHome/ProTicker.vue'
import ProTopStrip from '../../Components/RedesignHome/ProTopStrip.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'
import '../../../css/pcdr-prototype.css'

const props = defineProps({
    sections: { type: Array, default: () => [] },
    achievements: { type: Object, default: null },
    meta: { type: Object, default: null },
})

const SECTION_COMPONENTS = {
    hero: ProHeroCarousel,
    ticker: ProTicker,
    impact: ProImpact,
    programs: ProPrograms,
    news: ProNewsTabs,
    albums: ProMediaGallery,
    about: ProAboutTabs,
    stories: ProStories,
    footer: ProPrototypeFooter,
}

const { locale, direction, alternateUrl, localPath, site, t } = useI18n()
const content = useHomepageContent(() => props.sections)

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : (locale.value === 'ar'
        ? 'PCDR | جمعية العمل التشاركي في الأزمات والكوارث'
        : 'PCDR | Participatory Action in Crises and Disasters'))

const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const ordered = computed(() => content.orderedSections())
const mainSections = computed(() => ordered.value.filter((section) => section.key !== 'footer'))
const footerSection = computed(() => ordered.value.find((section) => section.key === 'footer') || null)
const pageRoot = ref(null)

let headerObserver = null
let heroObserver = null

function updateHeaderOffset() {
    if (typeof window === 'undefined' || !pageRoot.value) return
    const topbar = pageRoot.value.querySelector('.topbar')
    const head = pageRoot.value.querySelector('.head')
    const topbarH = topbar ? topbar.getBoundingClientRect().height : 0
    const headH = head ? head.getBoundingClientRect().height : 0
    const offset = Math.ceil(topbarH + headH + 16)
    pageRoot.value.style.setProperty('--header-offset', `${offset}px`)
    pageRoot.value.style.setProperty('--topbar-h', `${Math.ceil(topbarH)}px`)
}

function setupHeroObserver() {
    if (typeof window === 'undefined' || !pageRoot.value) return
    const hero = pageRoot.value.querySelector('.hero')
    if (!hero) {
        pageRoot.value.classList.add('is-header-solid')
        return
    }
    if (heroObserver) {
        heroObserver.disconnect()
        heroObserver = null
    }
    if (typeof IntersectionObserver === 'undefined') {
        pageRoot.value.classList.add('is-header-solid')
        return
    }
    heroObserver = new IntersectionObserver(([entry]) => {
        pageRoot.value.classList.toggle('is-header-solid', !entry.isIntersecting)
    }, { threshold: 0, rootMargin: '-96px 0px 0px 0px' })
    heroObserver.observe(hero)
}

onMounted(() => {
    if (typeof window !== 'undefined'
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.style.scrollBehavior = 'smooth'
    }

    updateHeaderOffset()
    setupHeroObserver()
    if (typeof ResizeObserver !== 'undefined' && pageRoot.value) {
        headerObserver = new ResizeObserver(() => updateHeaderOffset())
        const topbar = pageRoot.value.querySelector('.topbar')
        const head = pageRoot.value.querySelector('.head')
        if (topbar) headerObserver.observe(topbar)
        if (head) headerObserver.observe(head)
    }
    window.addEventListener('resize', updateHeaderOffset)
})
onBeforeUnmount(() => {
    document.documentElement.style.removeProperty('scroll-behavior')
    window.removeEventListener('resize', updateHeaderOffset)
    if (headerObserver) {
        headerObserver.disconnect()
        headerObserver = null
    }
    if (heroObserver) {
        heroObserver.disconnect()
        heroObserver = null
    }
})
</script>

<template>
    <div ref="pageRoot" class="pcdr-prototype is-home has-hero-overlay" :lang="locale" :dir="direction">
        <Head>
            <title>{{ title }}</title>
            <meta name="description" :content="description">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
            <link v-if="props.meta?.canonical" rel="canonical" :href="props.meta.canonical">
            <link rel="alternate" hreflang="ar" :href="props.meta?.alternates?.ar || alternateUrl('ar')">
            <link rel="alternate" hreflang="en" :href="props.meta?.alternates?.en || alternateUrl('en')">
            <link v-if="props.meta?.alternates?.['x-default']" rel="alternate" hreflang="x-default" :href="props.meta.alternates['x-default']">
            <meta name="robots" :content="props.meta?.robots || 'index,follow'">
            <meta property="og:type" :content="props.meta?.og?.type || 'website'">
            <meta property="og:title" :content="props.meta?.og?.title || title">
            <meta property="og:description" :content="props.meta?.og?.description || description">
            <meta property="og:url" :content="props.meta?.og?.url || props.meta?.canonical">
            <meta property="og:locale" :content="props.meta?.og?.locale || locale">
            <meta property="og:site_name" :content="props.meta?.og?.site_name || site?.shortName || 'PCDR'">
            <meta v-if="props.meta?.og?.image" property="og:image" :content="props.meta.og.image">
            <meta v-if="props.meta?.twitter?.card" name="twitter:card" :content="props.meta.twitter.card">
            <meta v-if="props.meta?.twitter?.title" name="twitter:title" :content="props.meta.twitter.title">
            <meta v-if="props.meta?.twitter?.description" name="twitter:description" :content="props.meta.twitter.description">
            <meta v-if="props.meta?.twitter?.image" name="twitter:image" :content="props.meta.twitter.image">
        </Head>

        <ProPrototypeSprite />
        <a class="skip" href="#top">{{ skipLabel }}</a>
        <ProTopStrip />
        <ProPillHeader :anchor-base="localPath()" />

        <main id="top">
            <template v-for="section in mainSections" :key="section.key">
                <component
                    v-if="SECTION_COMPONENTS[section.key]"
                    :is="SECTION_COMPONENTS[section.key]"
                    :sections="props.sections"
                    :achievements="section.key === 'impact' ? props.achievements : null"
                />
            </template>

            <section class="sec" aria-labelledby="home-info-center-title" style="background:#f8f6f2;">
                <div class="wrap" style="display:grid;gap:1rem;">
                    <div>
                        <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ locale === 'ar' ? 'مركز المعرفة الإنسانية' : 'Humanitarian Knowledge Hub' }}</p>
                        <h2 id="home-info-center-title" style="margin:0;color:#3E5172;font-size:clamp(1.5rem,2.5vw,2rem);line-height:1.4;">
                            {{ locale === 'ar' ? 'مركز المعلومات والتنسيق الإنساني وإدارة الأزمات والكوارث' : 'Humanitarian Information, Coordination and Crisis & Disaster Management Center' }}
                        </h2>
                        <p style="margin:.75rem 0 0;color:#4b5563;line-height:1.9;max-width:900px;">
                            {{ locale === 'ar'
                                ? 'مرجع مؤسسي للتقارير والبيانات وأوراق السياسات الداعمة للتنسيق الإنساني واتخاذ القرار، يشمل تقارير الاحتياجات، وخرائط التدخلات المعتمدة، وقاعدة المشروعات والاحتياجات التمويلية، ومؤشرات الحماية الاجتماعية.'
                                : 'An institutional reference for reports, data, and policy papers supporting humanitarian coordination and decision-making, including needs reports, approved intervention maps, project and funding-needs data, and social protection indicators.' }}
                        </p>
                    </div>
                    <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                        <Link :href="localPath('information-center')" style="display:inline-flex;padding:.8rem 1.2rem;border-radius:999px;background:#3E5172;color:#fff;text-decoration:none;font-weight:800;">
                            {{ locale === 'ar' ? 'الدخول إلى المركز' : 'Explore the center' }}
                        </Link>
                        <Link :href="localPath('reports')" style="display:inline-flex;padding:.8rem 1.2rem;border-radius:999px;border:1px solid #3E5172;color:#3E5172;text-decoration:none;font-weight:800;background:#fff;">
                            {{ locale === 'ar' ? 'الدراسات والتقارير' : 'Studies & Reports' }}
                        </Link>
                    </div>
                </div>
            </section>
        </main>

        <component
            v-if="footerSection && SECTION_COMPONENTS[footerSection.key]"
            :is="SECTION_COMPONENTS[footerSection.key]"
            :sections="props.sections"
            :anchor-base="localPath()"
        />
    </div>
</template>
