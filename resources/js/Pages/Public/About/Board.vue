<script setup>
import { computed, h, nextTick, ref, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import { useI18n } from '../../../composables/useI18n'
import { useLocale } from '../../../Composables/useLocale'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
    term: { type: Object, default: null },
    terms: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
    content: { type: Object, default: () => ({}) },
    meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site } = useI18n()
const { localePath } = useLocale()

const copy = computed(() => (locale.value === 'ar' ? {
    skip: 'تخطَّ إلى المحتوى',
    home: 'الرئيسية',
    about: 'من نحن',
    pageTitle: 'مجلس الإدارة',
    stageTitle: 'أعضاء مجلس الإدارة',
    termGroup: 'الدورة',
    currentTerm: 'الدورة الحالية',
    fullBio: 'النبذة الكاملة',
    openBio: 'عرض النبذة الكاملة',
    close: 'إغلاق',
    termLabel: 'الدورة',
    qualification: 'المؤهل العلمي',
    currentJob: 'الوظيفة الحالية',
    memberSince: 'عضو في المجلس منذ',
    noBio: 'لم تُضف نبذة تعريفية لهذا العضو بعد.',
    noMembers: 'لا توجد بيانات لهذه الدورة.',
    email: 'البريد الإلكتروني',
    phone: 'رقم الهاتف',
    linkedin: 'لينكدإن',
    x: 'إكس',
    facebook: 'فيسبوك',
    website: 'الموقع الإلكتروني',
} : {
    skip: 'Skip to content',
    home: 'Home',
    about: 'About us',
    pageTitle: 'Board of Directors',
    stageTitle: 'Members of the Board of Directors',
    termGroup: 'Term',
    currentTerm: 'Current term',
    fullBio: 'Full biography',
    openBio: 'View full biography',
    close: 'Close',
    termLabel: 'Term',
    qualification: 'Qualification',
    currentJob: 'Current job',
    memberSince: 'Board member since',
    noBio: 'No biography has been added for this member yet.',
    noMembers: 'No data is available for this term.',
    email: 'Email',
    phone: 'Phone',
    linkedin: 'LinkedIn',
    x: 'X',
    facebook: 'Facebook',
    website: 'Website',
}))

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : copy.value.pageTitle)
const description = computed(() => props.meta?.description || site.value?.description || copy.value.stageTitle)

const orderedTerms = computed(() => [...props.terms].sort((left, right) => (
    Number(Boolean(right.is_current)) - Number(Boolean(left.is_current))
    || Number(left.sort_order ?? 0) - Number(right.sort_order ?? 0)
    || Number(left.start_year ?? 0) - Number(right.start_year ?? 0)
)))

const selectedTermId = ref(props.term?.id ?? props.terms.find((term) => term.is_current)?.id ?? props.terms[0]?.id ?? null)

watch(() => props.term?.id, (termId) => {
    if (termId !== undefined && termId !== null) {
        selectedTermId.value = termId
    }
    closeSheet()
})

const activeTerm = computed(() => orderedTerms.value.find((term) => term.id === selectedTermId.value) ?? props.term ?? null)
const termMembers = computed(() => props.members.filter((member) => (
    String(member.term_id) === String(selectedTermId.value)
)))
const chair = computed(() => termMembers.value.find((member) => member.chair) ?? null)
const otherMembers = computed(() => termMembers.value.filter((member) => !member.chair))

function termTitle(term) {
    return term?.title || `${term?.start_year ?? ''}–${term?.end_year ?? ''}`
}

function termHref(term) {
    const base = localePath('/about/board')

    return term?.id === props.term?.id ? base : `${base}?term=${encodeURIComponent(term.id)}`
}

function photoUrl(member) {
    return member?.photo?.card || ''
}

const sheet = ref(null)
const selectedMember = ref(null)
const lastTrigger = ref(null)

function openSheet(member, event) {
    selectedMember.value = member
    lastTrigger.value = event?.currentTarget ?? null

    nextTick(() => {
        sheet.value?.showModal()
    })
}

function closeSheet() {
    if (sheet.value?.open) {
        sheet.value.close()
    }
}

function handleSheetClick(event) {
    if (event.target === sheet.value) {
        closeSheet()
    }
}

function handleSheetClose() {
    const trigger = lastTrigger.value
    lastTrigger.value = null
    selectedMember.value = null

    if (trigger?.isConnected && typeof trigger.focus === 'function') {
        trigger.focus()
    }
}

const sheetTermLabel = computed(() => `${copy.value.termLabel} ${termTitle(activeTerm.value)}`)

const facts = computed(() => {
    const member = selectedMember.value
    if (! member) {
        return []
    }

    return [
        { key: 'qualification', label: copy.value.qualification, value: member.qual },
        { key: 'job', label: copy.value.currentJob, value: member.job },
        { key: 'since', label: copy.value.memberSince, value: member.since },
    ].filter((fact) => fact.value !== null && fact.value !== undefined && String(fact.value).trim() !== '')
})

const socialLinks = computed(() => {
    const labels = {
        linkedin: copy.value.linkedin,
        x: copy.value.x,
        facebook: copy.value.facebook,
        website: copy.value.website,
    }

    return Object.entries(selectedMember.value?.social_links ?? {})
        .filter(([, url]) => typeof url === 'string' && url !== '')
        .map(([key, url]) => ({ key, label: labels[key] || key, url }))
})

const contactEntries = computed(() => {
    const contact = selectedMember.value?.contact ?? {}

    return [
        { key: 'email', label: copy.value.email, value: contact.email, href: `mailto:${contact.email}` },
        { key: 'phone', label: copy.value.phone, value: contact.phone, href: `tel:${contact.phone}` },
    ].filter((entry) => typeof entry.value === 'string' && entry.value !== '')
})

const hasBiography = computed(() => Boolean(
    selectedMember.value?.lead
    || selectedMember.value?.body
    || facts.value.length
    || socialLinks.value.length
    || contactEntries.value.length,
))

// The server sanitizes this HTML with Support/RichText before it reaches the client.
const biographyHtml = computed(() => selectedMember.value?.body || '')

const jsonLd = computed(() => {
    if (! props.meta?.json_ld || typeof props.meta.json_ld !== 'object') {
        return ''
    }

    return JSON.stringify(props.meta.json_ld)
        .replace(/</g, '\\u003c')
        .replace(/>/g, '\\u003e')
        .replace(/&/g, '\\u0026')
        .replace(/\u2028/g, '\\u2028')
        .replace(/\u2029/g, '\\u2029')
})

// A functional node keeps the escaped JSON in the element body when Inertia
// serialises <Head>; a mustache inside a template <script> would be dropped.
const jsonLdNode = () => h('script', {
    type: 'application/ld+json',
    'head-key': 'board-json-ld',
}, jsonLd.value)
</script>

<template>
    <div class="pcdr-prototype board-page" :lang="locale" :dir="direction">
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
            <component v-if="jsonLd" :is="jsonLdNode" />
        </Head>

        <ProPrototypeSprite />
        <a class="skip" href="#board-content">{{ copy.skip }}</a>
        <ProTopStrip />
        <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

        <main id="top">
            <section class="board-titleband" aria-labelledby="board-page-title">
                <div class="wrap">
                    <nav class="board-crumbs" aria-label="Breadcrumb">
                        <Link :href="localPath('')">{{ copy.home }}</Link>
                        <svg class="board-crumb-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <Link :href="localPath('about')">{{ copy.about }}</Link>
                        <svg class="board-crumb-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span aria-current="page">{{ copy.pageTitle }}</span>
                    </nav>
                    <h1 id="board-page-title">{{ title }}</h1>
                </div>
                <svg class="board-curve" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
                    <path class="board-curve__sand" d="M0 40 C 360 0, 1080 0, 1440 28 L1440 80 L0 80 Z" />
                    <path class="board-curve__stage" d="M0 52 C 360 14, 1080 14, 1440 40 L1440 80 L0 80 Z" />
                </svg>
            </section>

            <section id="board-content" class="board-stage" aria-labelledby="board-stage-title">
                <div class="wrap">
                    <h2 id="board-stage-title" class="sr-only">{{ copy.stageTitle }}</h2>

                    <div v-if="orderedTerms.length" class="board-terms" role="group" :aria-label="copy.termGroup">
                        <Link
                            v-for="term in orderedTerms"
                            :key="term.id"
                            :href="termHref(term)"
                            class="board-term"
                            :aria-pressed="term.id === selectedTermId ? 'true' : 'false'"
                            :style="{ '--term-key': term.id }"
                            preserve-scroll
                        >
                            <span>{{ termTitle(term) }}</span>
                            <span v-if="term.is_current" class="board-term__current">{{ copy.currentTerm }}</span>
                        </Link>
                    </div>

                    <div v-if="chair" class="board-chair">
                        <span class="board-halo">
                            <span class="board-av board-av--chair">
                                <img v-if="photoUrl(chair)" :src="photoUrl(chair)" :alt="chair.name" loading="lazy">
                                <svg v-else viewBox="0 0 80 80" role="img" :aria-label="chair.name">
                                    <rect width="80" height="80" fill="#223157" />
                                    <circle cx="40" cy="31" r="14" fill="#8EA3CF" />
                                    <path d="M12 80c0-17 12-27 28-27s28 10 28 27z" fill="#8EA3CF" />
                                </svg>
                            </span>
                        </span>
                        <span class="board-role">{{ chair.role }}</span>
                        <h2>{{ chair.name }}</h2>
                        <button type="button" class="board-btn-ghost" @click="openSheet(chair, $event)">
                            {{ copy.fullBio }}
                            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow" /></svg>
                        </button>
                    </div>

                    <ul class="board-grid">
                        <li v-for="member in otherMembers" :key="member.id">
                            <button
                                type="button"
                                class="board-member-card"
                                :aria-label="`${copy.openBio}: ${member.name}`"
                                @click="openSheet(member, $event)"
                            >
                                <span class="board-av board-av--card">
                                    <img v-if="photoUrl(member)" :src="photoUrl(member)" :alt="member.name" loading="lazy">
                                    <svg v-else viewBox="0 0 80 80" role="img" :aria-label="member.name">
                                        <rect width="80" height="80" fill="#223157" />
                                        <circle cx="40" cy="31" r="14" fill="#8EA3CF" />
                                        <path d="M12 80c0-17 12-27 28-27s28 10 28 27z" fill="#8EA3CF" />
                                    </svg>
                                </span>
                                <span class="board-member-card__text">
                                    <h3>{{ member.name }}</h3>
                                    <span class="board-member-card__role">{{ member.role }}</span>
                                </span>
                                <span class="board-chev">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow" /></svg>
                                </span>
                            </button>
                        </li>
                        <li v-if="!chair && !otherMembers.length" class="board-empty" role="status">{{ copy.noMembers }}</li>
                    </ul>
                </div>
            </section>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />

        <dialog ref="sheet" class="board-sheet" aria-labelledby="board-sheet-name" @click="handleSheetClick" @close="handleSheetClose">
            <template v-if="selectedMember">
                <div class="board-sheet__head">
                    <button type="button" class="board-sheet__close" :aria-label="copy.close" @click="closeSheet">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="board-av board-av--sheet">
                        <img v-if="photoUrl(selectedMember)" :src="photoUrl(selectedMember)" :alt="selectedMember.name" loading="lazy">
                        <svg v-else viewBox="0 0 80 80" role="img" :aria-label="selectedMember.name">
                            <rect width="80" height="80" fill="#223157" />
                            <circle cx="40" cy="31" r="14" fill="#8EA3CF" />
                            <path d="M12 80c0-17 12-27 28-27s28 10 28 27z" fill="#8EA3CF" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="board-sheet-name">{{ selectedMember.name }}</h2>
                        <span class="board-role">{{ selectedMember.role }}</span>
                        <span class="board-sheet__term">{{ sheetTermLabel }}</span>
                    </div>
                </div>

                <div class="board-sheet__body">
                    <p v-if="selectedMember.lead" class="board-lead">{{ selectedMember.lead }}</p>

                    <ul v-if="facts.length" class="board-facts">
                        <li v-for="fact in facts" :key="fact.key">
                            <b>{{ fact.label }}</b>
                            <span>{{ fact.value }}</span>
                        </li>
                    </ul>

                    <!-- Only server-sanitized Support/RichText HTML reaches v-html. -->
                    <div v-if="biographyHtml" class="board-bio" v-html="biographyHtml" />

                    <p v-if="!hasBiography" class="board-bio board-bio--empty">{{ copy.noBio }}</p>

                    <div v-if="contactEntries.length || socialLinks.length" class="board-sheet-links">
                        <a v-for="entry in contactEntries" :key="entry.key" class="board-sheet-link" :href="entry.href">
                            {{ entry.label }}: {{ entry.value }}
                        </a>
                        <a
                            v-for="entry in socialLinks"
                            :key="entry.key"
                            class="board-sheet-link"
                            :href="entry.url"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            {{ entry.label }}
                        </a>
                    </div>
                </div>

                <div class="board-sheet__foot">
                    <button type="button" class="board-btn-close" @click="closeSheet">{{ copy.close }}</button>
                </div>
            </template>
        </dialog>
    </div>
</template>

<style scoped>
.board-page {
  background: var(--bg);
  color: var(--ink);
}

.board-titleband {
  position: relative;
  background: var(--bg);
  padding-top: 28px;
}

.board-crumbs {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--ink-soft);
  font-size: 14px;
}

.board-crumbs a {
  text-decoration: none;
}

.board-crumbs a:hover {
  color: var(--accent);
}

.board-crumb-icon {
  width: 14px;
  height: 14px;
  opacity: .7;
}

.board-page[dir="ltr"] .board-crumb-icon {
  transform: scaleX(-1);
}

.board-titleband h1 {
  font: 800 clamp(34px, 6vw, 56px) / 1.25 var(--f-head);
  margin-top: 6px;
  padding-bottom: 40px;
}

.board-curve {
  display: block;
  width: 100%;
  height: clamp(28px, 5vw, 56px);
  margin-bottom: -1px;
}

.board-curve__sand { fill: var(--sand); }
.board-curve__stage { fill: var(--stage); }

.board-stage {
  position: relative;
  overflow: hidden;
  background: var(--stage);
  color: var(--on-deep);
  padding-block: clamp(28px, 5vw, 56px) clamp(56px, 8vw, 96px);
}

.board-stage::before {
  content: "";
  position: absolute;
  inset-inline-start: -8%;
  bottom: -14%;
  width: min(52vw, 520px);
  aspect-ratio: 1;
  background: radial-gradient(circle, rgba(216, 183, 127, .16), transparent 62%);
  pointer-events: none;
}

.board-stage > .wrap {
  position: relative;
}

.board-terms {
  display: flex;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 34px;
}

.board-term {
  border: 1px solid var(--card-line);
  background: transparent;
  color: var(--on-deep-soft);
  font: 700 15px var(--f-head);
  padding: 6px 16px;
  border-radius: 999px;
  text-decoration: none;
  font-variant-numeric: tabular-nums;
  transition: background .2s, border-color .2s, color .2s;
}

.board-term:hover {
  border-color: var(--sand);
  color: var(--on-deep);
}

.board-term[aria-pressed="true"] {
  background: var(--sand);
  color: #1B2B4B;
  border-color: var(--sand);
}

.board-term__current {
  margin-inline-start: 8px;
  font-size: 12px;
  background: rgba(27, 43, 75, .14);
  padding: 1px 8px;
  border-radius: 999px;
}

.board-av {
  display: block;
  flex: none;
  border-radius: 50%;
  border: 3px solid var(--sand);
  background: #223157;
  overflow: hidden;
}

.board-av img,
.board-av svg {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.board-av--chair {
  width: clamp(150px, 34vw, 200px);
  height: clamp(150px, 34vw, 200px);
  border-width: 4px;
}

.board-av--card {
  width: 76px;
  height: 76px;
}

.board-av--sheet {
  width: 84px;
  height: 84px;
}

.board-chair {
  display: grid;
  justify-items: center;
  text-align: center;
  gap: 6px;
}

.board-halo {
  padding: 12px;
  border-radius: 50%;
  background: rgba(216, 183, 127, .12);
}

.board-role {
  font: 700 clamp(15px, 2.4vw, 18px) var(--f-head);
  color: var(--sand);
}

.board-chair h2 {
  font: 800 clamp(24px, 4.4vw, 36px) / 1.4 var(--f-head);
  color: #fff;
}

.board-btn-ghost {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  padding: 10px 26px;
  border: 2px solid var(--sand);
  border-radius: 999px;
  background: transparent;
  color: var(--sand);
  font: 700 17px var(--f-head);
  cursor: pointer;
  transition: background .2s, color .2s;
}

.board-btn-ghost:hover {
  background: var(--sand);
  color: #1B2B4B;
}

.board-btn-ghost svg {
  width: 16px;
  height: 16px;
}

.board-page[dir="rtl"] .board-btn-ghost svg,
.board-page[dir="rtl"] .board-chev svg {
  transform: rotate(180deg);
}

.board-grid {
  list-style: none;
  padding: 0;
  margin: clamp(36px, 6vw, 64px) 0 0;
  display: grid;
  gap: 14px;
  grid-template-columns: 1fr;
}

@media (min-width: 760px) {
  .board-grid {
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }
}

.board-member-card {
  display: flex;
  align-items: center;
  gap: 16px;
  width: 100%;
  padding: 16px 18px;
  background: var(--card);
  border: 1px solid var(--card-line);
  border-radius: 22px;
  color: inherit;
  text-align: start;
  font: inherit;
  cursor: pointer;
  transition: background .2s, border-color .2s, transform .2s;
}

.board-member-card:hover {
  background: rgba(255, 255, 255, .1);
  border-color: rgba(216, 183, 127, .55);
  transform: translateY(-2px);
}

.board-member-card__text {
  flex: 1;
  min-width: 0;
}

.board-member-card h3 {
  font: 700 clamp(17px, 2.6vw, 20px) / 1.45 var(--f-head);
  color: #fff;
  text-wrap: balance;
}

.board-member-card__role {
  display: block;
  color: var(--on-deep-soft);
  font-size: 15px;
  margin-top: 2px;
  line-height: 1.5;
}

.board-chev {
  flex: none;
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: rgba(216, 183, 127, .2);
  color: var(--sand);
}

.board-chev svg {
  width: 16px;
  height: 16px;
}

.board-empty {
  grid-column: 1 / -1;
  text-align: center;
  color: var(--on-deep-soft);
  padding: 30px;
}

.board-sheet {
  border: 0;
  padding: 0;
  margin: auto auto 0;
  width: min(100%, 760px);
  max-height: 88vh;
  border-radius: 28px 28px 0 0;
  background: var(--surface);
  color: var(--ink);
  overflow: hidden;
  display: none;
  flex-direction: column;
}

@media (min-width: 760px) {
  .board-sheet {
    margin: auto;
    border-radius: 28px;
  }
}

.board-sheet[open] {
  display: flex;
  animation: board-sheet-up .28s ease-out;
}

.board-sheet::backdrop {
  background: rgba(8, 13, 26, .62);
  backdrop-filter: blur(4px);
}

@keyframes board-sheet-up {
  from { transform: translateY(24px); opacity: 0; }
}

.board-sheet__head {
  position: relative;
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 22px 24px;
  padding-inline-end: 68px;
  background: var(--stage);
  color: #fff;
  border-bottom: 3px solid var(--sand);
}

.board-sheet__head h2 {
  font: 800 clamp(20px, 4vw, 26px) / 1.4 var(--f-head);
}

.board-sheet__head .board-role {
  display: block;
  margin-top: 2px;
}

.board-sheet__term {
  display: block;
  color: var(--on-deep-soft);
  font-size: 14px;
  font-variant-numeric: tabular-nums;
}

.board-sheet__close {
  position: absolute;
  inset-block-start: 14px;
  inset-inline-end: 14px;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 0;
  background: rgba(255, 255, 255, .14);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
}

.board-sheet__close svg {
  width: 18px;
  height: 18px;
}

.board-sheet__body {
  padding: 24px;
  overflow: auto;
}

.board-lead {
  border-inline-start: 4px solid var(--sand);
  padding-inline-start: 18px;
  font-size: clamp(17px, 2.4vw, 19px);
  line-height: 2;
  color: var(--ink);
  margin-bottom: 22px;
}

.board-facts {
  display: grid;
  gap: 10px 24px;
  grid-template-columns: 1fr;
  margin: 0 0 22px;
  padding: 0;
  list-style: none;
}

@media (min-width: 560px) {
  .board-facts {
    grid-template-columns: 1fr 1fr;
  }
}

.board-facts li {
  padding: 10px 14px;
  background: var(--bg);
  border: 1px solid var(--line);
}

.board-facts b {
  display: block;
  font: 700 13px var(--f-head);
  color: var(--sand-ink);
  letter-spacing: .02em;
}

.board-bio {
  line-height: 2;
  color: var(--ink-soft);
  font-size: 17px;
}

.board-bio :deep(:is(p, ul, ol, blockquote)) {
  margin-block: 0 14px;
}

.board-bio :deep(a) {
  color: var(--accent);
  text-decoration: underline;
  text-underline-offset: 3px;
}

.board-bio--empty {
  margin: 0;
}

.board-sheet-links {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 20px;
}

.board-sheet-link {
  display: inline-flex;
  align-items: center;
  padding: 6px 12px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--ink-soft);
  font-size: 13px;
  text-decoration: none;
}

.board-sheet-link:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.board-sheet__foot {
  padding: 14px 24px calc(14px + env(safe-area-inset-bottom, 0px));
  background: var(--bg);
  border-top: 1px solid var(--line);
}

.board-btn-close {
  width: 100%;
  padding: 12px;
  border: 2px solid var(--rule);
  border-radius: 999px;
  background: transparent;
  color: var(--rule);
  font: 800 19px var(--f-head);
  cursor: pointer;
}

.board-btn-close:hover {
  background: var(--rule);
  color: var(--surface);
}

@media (prefers-color-scheme: dark) {
  .pcdr-prototype:not([data-theme="light"]) .board-btn-close {
    color: var(--ink);
    border-color: var(--rule);
  }
}

@media (prefers-reduced-motion: reduce) {
  .board-page *,
  .board-page *::before,
  .board-page *::after {
    animation: none !important;
    transition: none !important;
  }
}
</style>
