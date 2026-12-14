<script setup>
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import UiIcon from '../Dashboard/UiIcon.vue'
import ContentEmptyState from '../Public/ContentEmptyState.vue'
import ProPillHeader from './ProPillHeader.vue'
import ProPrototypeFooter from './ProPrototypeFooter.vue'
import ProPrototypeSprite from './ProPrototypeSprite.vue'
import ProTopStrip from './ProTopStrip.vue'
import StoryCard from '../Public/StoryCard.vue'
import PageHero from '../Public/PageHero.vue'
import { padSectionNumber, sectionNumber } from '../../Support/sectionNumbering'
import { useI18n } from '../../composables/useI18n'
import '../../../css/pcdr-prototype.css'

const props = defineProps({
    page: { type: Object, required: true },
    meta: { type: Object, default: null },
    compact: { type: Boolean, default: false },
})

const { locale, direction, alternateUrl, localPath, formatDate, site } = useI18n()

const copy = computed(() => (locale.value === 'ar' ? {
    skip: 'تخطَّ إلى المحتوى',
    empty: 'لا توجد محتويات منشورة بعد.',
    published: 'تاريخ النشر',
    minutes: 'دقيقة قراءة',
    readStory: 'اقرأ القصة',
    back: 'العودة',
    missingImage: 'الصورة غير متوفرة',
    dateRange: 'الفترة',
} : {
    skip: 'Skip to content',
    empty: 'No published content yet.',
    published: 'Published',
    minutes: 'min read',
    readStory: 'Read story',
    back: 'Back',
    missingImage: 'Image unavailable',
    dateRange: 'Period',
}))

const title = computed(() => (typeof props.meta?.title === 'string' && props.meta.title.trim())
    ? props.meta.title
    : (props.page?.title || ''))
const description = computed(() => props.meta?.description || site.value?.description || '')
const heroDescription = computed(() => props.page?.lead || '')
const heroCategory = computed(() => (
    props.page?.category?.name
    || props.page?.category
    || props.page?.strategicGoal?.title
    || props.page?.contentType
    || ''
))
const heroPublishedAt = computed(() => props.page?.publicationDate || props.page?.publishedAt || '')
const isEditorial = computed(() => ['news', 'projects', 'success-stories'].includes(String(props.page?.type || '')))
const failedImages = ref(new Set())
const featuredImage = computed(() => {
    const image = props.page?.image
    const url = typeof image?.url === 'string' ? image.url.trim() : ''
    if (url === '') {
        return null
    }

    return {
        url,
        alt: typeof image?.alt === 'string' && image.alt !== '' ? image.alt : String(props.page?.title || ''),
        width: Number(image?.width ?? 0) || 1200,
        height: Number(image?.height ?? 0) || 675,
    }
})
const blocks = computed(() => Array.isArray(props.page?.blocks) ? props.page.blocks : [])
const numberedSections = computed(() => blocks.value
    .map((block, index) => ({
        ...block,
        key: String(block?.key ?? `block-${index}`),
    }))
    .filter((block) => block.enabled !== false
        && block.visible !== false
        && block.published !== false
        && block.status !== 'draft'))

function blockNumber(index) {
    const block = blocks.value[index]
    const key = String(block?.key ?? `block-${index}`)

    return sectionNumber(numberedSections.value, key, numberedSections.value.map((section) => section.key))
}

function items(block) {
    return Array.isArray(block?.items) ? block.items : []
}

function goals(block) {
    return items(block)
        .slice()
        .sort((left, right) => {
            const order = Number(left?.order ?? 0) - Number(right?.order ?? 0)
            return order !== 0 ? order : Number(left?.id ?? 0) - Number(right?.id ?? 0)
        })
}

function hasItems(block) {
    return items(block).length > 0
}

function keyFor(item, index) {
    return String(item?.key || item?.id || index)
}

function photoStyle(url) {
    return typeof url === 'string' && url !== ''
        ? { '--photo': `url('${url.replace(/'/g, '%27')}')` }
        : undefined
}

function date(value) {
    return value ? formatDate(value) : null
}

function imageUrl(item) {
    const url = item?.image?.url
    return typeof url === 'string' && url.trim() !== '' ? url.trim() : ''
}

function imageAlt(item) {
    const alt = item?.image?.alt
    return typeof alt === 'string' && alt !== '' ? alt : String(item?.title || '')
}

function markFailed(key) {
    if (failedImages.value.has(key)) {
        return
    }

    const next = new Set(failedImages.value)
    next.add(key)
    failedImages.value = next
}

function period(item) {
    const start = date(item?.startDate)
    const end = date(item?.endDate)
    if (!start && !end) {
        return ''
    }

    return start && end ? `${start} – ${end}` : (start || end)
}

const openPrinciple = ref(null)
const principleButtons = ref({})

function principleHasDescriptions(block) {
    return items(block).some((item) => typeof item?.body === 'string' && item.body.trim() !== '')
}

function principleId(block, item, index) {
    return `principle-${String(block?.id || 'principles')}-${keyFor(item, index)}`
}

function principlePanelId(block, item, index) {
    return `${principleId(block, item, index)}-panel`
}

function setPrincipleButton(id, el) {
    if (el) {
        principleButtons.value[id] = el
    } else {
        delete principleButtons.value[id]
    }
}

function togglePrinciple(id) {
    openPrinciple.value = openPrinciple.value === id ? null : id
}

function closePrinciple(id = null, focus = false) {
    const current = id || openPrinciple.value
    openPrinciple.value = null
    if (focus && current && principleButtons.value[current]) {
        principleButtons.value[current].focus()
    }
}
</script>

<template>
    <div class="pcdr-prototype standalone-page" :lang="locale" :dir="direction">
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
        <a class="skip" href="#standalone-content">{{ copy.skip }}</a>
        <ProTopStrip />
        <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

        <main id="top">
            <PageHero
                :title="props.page?.title || title"
                :description="heroDescription"
                :compact="compact"
            >
                <template v-if="heroCategory || heroPublishedAt || props.page?.readingTime || props.page?.backUrl" #meta>
                    <span v-if="heroCategory" class="page-hero__tag">{{ heroCategory }}</span>
                    <time v-if="date(heroPublishedAt)" class="page-hero__date" :datetime="heroPublishedAt">
                        {{ date(heroPublishedAt) }}
                    </time>
                    <span v-if="props.page?.lifecycleLabel" class="page-hero__tag">{{ props.page.lifecycleLabel }}</span>
                    <span v-if="period(props.page)" class="page-hero__date">
                        {{ copy.dateRange }}: {{ period(props.page) }}
                    </span>
                    <span v-if="props.page?.readingTime" class="page-hero__date">
                        {{ props.page.readingTime }} {{ copy.minutes }}
                    </span>
                    <a v-if="props.page?.backUrl" :href="props.page.backUrl" class="standalone-back">
                        {{ props.page.backLabel || copy.back }}
                    </a>
                </template>
            </PageHero>

            <figure v-if="featuredImage && !failedImages.has('hero')" class="editorial-hero-figure">
                <img
                    :src="featuredImage.url"
                    :alt="featuredImage.alt"
                    :width="featuredImage.width"
                    :height="featuredImage.height"
                    decoding="async"
                    @error="markFailed('hero')"
                >
            </figure>
            <div
                v-else-if="isEditorial"
                class="editorial-hero-figure editorial-hero-figure--missing"
                role="img"
                :aria-label="copy.missingImage"
            >
                <UiIcon name="image" :size="28" />
                <span>{{ copy.missingImage }}</span>
            </div>

            <div id="standalone-content" class="standalone-body">
                <section
                    v-for="(block, index) in blocks"
                    :id="block.id"
                    :key="block.id || index"
                    class="sec standalone-section"
                    :class="{ 'standalone-section--principles': block.type === 'principles' }"
                    :aria-labelledby="`standalone-block-${index}`"
                >
                    <div class="wrap">
                        <template v-if="block.type !== 'principles'">
                            <p v-if="block.kicker" class="eyebrow"><b>{{ blockNumber(index) }}</b> {{ block.kicker }}</p>
                            <h2 :id="`standalone-block-${index}`" class="standalone-title">{{ block.title }}</h2>
                            <p v-if="block.intro" class="standalone-intro">{{ block.intro }}</p>
                        </template>

                        <div v-if="block.type === 'statements' && hasItems(block)" class="standalone-statements">
                            <article
                                v-for="(item, itemIndex) in items(block)"
                                :key="keyFor(item, itemIndex)"
                                class="standalone-statement"
                                :class="`standalone-statement--${item.key || (itemIndex === 0 ? 'vision' : 'mission')}`"
                            >
                                <h3 class="standalone-statement__title">{{ item.title || item.label }}</h3>
                                <p v-if="item.body || item.display" class="standalone-statement__body">{{ item.body || item.display }}</p>
                            </article>
                        </div>

                        <div v-else-if="block.type === 'principles' && hasItems(block)" class="standalone-principles">
                            <h3 :id="`standalone-block-${index}`" class="standalone-principles__title">{{ block.title }}</h3>
                            <p v-if="block.intro" class="standalone-principles__intro">{{ block.intro }}</p>
                            <ul class="standalone-principles__list" role="list">
                                <li v-for="(item, itemIndex) in items(block)" :key="keyFor(item, itemIndex)" class="standalone-principles__item">
                                    <template v-if="principleHasDescriptions(block)">
                                        <button
                                            :id="principleId(block, item, itemIndex)"
                                            :ref="(el) => setPrincipleButton(principleId(block, item, itemIndex), el)"
                                            type="button"
                                            class="standalone-principles__pill standalone-principles__pill--button"
                                            :class="{ 'is-open': openPrinciple === principleId(block, item, itemIndex) }"
                                            :aria-expanded="openPrinciple === principleId(block, item, itemIndex) ? 'true' : 'false'"
                                            :aria-controls="principlePanelId(block, item, itemIndex)"
                                            @click="togglePrinciple(principleId(block, item, itemIndex))"
                                            @keydown.escape.prevent="closePrinciple(principleId(block, item, itemIndex), true)"
                                        >
                                            <span class="standalone-principles__pill-text">{{ item.title || item.label }}</span>
                                            <svg class="standalone-principles__chevron" :class="{ 'is-open': openPrinciple === principleId(block, item, itemIndex) }" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </button>
                                    </template>
                                    <span v-else class="standalone-principles__pill">
                                        <span class="standalone-principles__pill-text">{{ item.title || item.label }}</span>
                                        <span v-if="item.fallbackLocale" class="sr-only">({{ item.fallbackLocale }})</span>
                                    </span>
                                </li>
                            </ul>
                            <div v-if="principleHasDescriptions(block)" class="standalone-principles__panels">
                                <div
                                    v-for="(item, itemIndex) in items(block)"
                                    :id="principlePanelId(block, item, itemIndex)"
                                    :key="`panel-${keyFor(item, itemIndex)}`"
                                    class="standalone-principles__panel"
                                    :class="{ 'is-open': openPrinciple === principleId(block, item, itemIndex) }"
                                    role="region"
                                    :aria-labelledby="principleId(block, item, itemIndex)"
                                    @keydown.escape.prevent="closePrinciple(principleId(block, item, itemIndex), true)"
                                >
                                    <div class="standalone-principles__panel-inner">
                                        <div class="standalone-principles__panel-body">
                                            <p v-if="item.body">{{ item.body }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <ol v-else-if="block.type === 'items' && hasItems(block)" class="goals standalone-list">
                            <li v-for="(item, itemIndex) in items(block)" :key="keyFor(item, itemIndex)">
                                <span>{{ item.title || item.body || item.display }}</span>
                                <p v-if="item.title && (item.body || item.display)">{{ item.body || item.display }}</p>
                            </li>
                        </ol>

                        <div v-else-if="block.type === 'articles' && hasItems(block)" class="standalone-grid">
                            <article v-for="(item, itemIndex) in items(block)" :key="keyFor(item, itemIndex)" class="panel standalone-article">
                                <div class="standalone-article__media">
                                    <img
                                        v-if="imageUrl(item) && !failedImages.has(`article-${keyFor(item, itemIndex)}`)"
                                        :src="imageUrl(item)"
                                        :alt="imageAlt(item)"
                                        :width="Number(item.image?.width ?? 0) || 640"
                                        :height="Number(item.image?.height ?? 0) || 360"
                                        loading="lazy"
                                        decoding="async"
                                        @error="markFailed(`article-${keyFor(item, itemIndex)}`)"
                                    >
                                    <span v-else class="standalone-article__missing">{{ copy.missingImage }}</span>
                                </div>
                                <div class="standalone-article__body">
                                    <p v-if="item.category?.name" class="standalone-category">{{ item.category.name }}</p>
                                    <h3>{{ item.title }}</h3>
                                    <p v-if="item.summary">{{ item.summary }}</p>
                                    <p v-if="date(item.publishedAt)" class="date">
                                        <span>{{ copy.published }}</span>
                                        <time :datetime="item.publishedAt">{{ date(item.publishedAt) }}</time>
                                    </p>
                                </div>
                            </article>
                        </div>

                        <div v-else-if="block.type === 'editorial' && hasItems(block)" class="standalone-grid">
                            <article v-for="(item, itemIndex) in items(block)" :key="keyFor(item, itemIndex)" class="panel standalone-article">
                                <a v-if="item.url" :href="item.url" class="standalone-article__link">
                                    <div class="standalone-article__media">
                                        <img
                                            v-if="imageUrl(item) && !failedImages.has(`editorial-${keyFor(item, itemIndex)}`)"
                                            :src="imageUrl(item)"
                                            :alt="imageAlt(item)"
                                            :width="Number(item.image?.width ?? 0) || 640"
                                            :height="Number(item.image?.height ?? 0) || 360"
                                            loading="lazy"
                                            decoding="async"
                                            @error="markFailed(`editorial-${keyFor(item, itemIndex)}`)"
                                        >
                                        <span v-else class="standalone-article__missing">{{ copy.missingImage }}</span>
                                    </div>
                                    <div class="standalone-article__body">
                                        <p v-if="item.category?.name || item.strategicGoal?.title" class="standalone-category">
                                            {{ item.category?.name || item.strategicGoal?.title }}
                                        </p>
                                        <h3>{{ item.title }}</h3>
                                        <p v-if="item.shortDescription">{{ item.shortDescription }}</p>
                                        <p v-if="item.lifecycleLabel" class="standalone-category">{{ item.lifecycleLabel }}</p>
                                        <p v-if="date(item.publicationDate || item.publishedAt)" class="date">
                                            <span>{{ copy.published }}</span>
                                            <time :datetime="item.publicationDate || item.publishedAt">
                                                {{ date(item.publicationDate || item.publishedAt) }}
                                            </time>
                                        </p>
                                        <p v-if="item.readingTime" class="standalone-reading">{{ item.readingTime }} {{ copy.minutes }}</p>
                                    </div>
                                </a>
                                <div v-else class="standalone-article__body">
                                    <h3>{{ item.title }}</h3>
                                    <p v-if="item.shortDescription">{{ item.shortDescription }}</p>
                                </div>
                            </article>
                        </div>

                        <!-- Only server-sanitized RichText::render output reaches v-html. -->
                        <div
                            v-else-if="block.type === 'rich' && block.html"
                            class="standalone-rich"
                            v-html="block.html"
                        ></div>

                        <div v-else-if="block.type === 'gallery' && hasItems(block)" class="album standalone-gallery">
                            <figure
                                v-for="(item, itemIndex) in items(block)"
                                :key="keyFor(item, itemIndex)"
                                class="ph"
                                :class="{ big: itemIndex === 0 }"
                                :style="photoStyle(item.media?.url)"
                            >
                                <figcaption>{{ item.title || item.caption || item.label }}</figcaption>
                            </figure>
                        </div>

                        <div v-else-if="block.type === 'stories' && hasItems(block)" class="standalone-stories-list">
                            <StoryCard
                                v-for="(item, itemIndex) in items(block)"
                                :key="keyFor(item, itemIndex)"
                                :title="item.title || item.label || ''"
                                :excerpt="item.body || item.caption || item.display || item.shortDescription || ''"
                                :url="item.url || ''"
                                :image-url="item.media?.url || item.image?.url || ''"
                                :image-alt="item.media?.alt || item.image?.alt || item.title || item.label || ''"
                                :image-width="Number(item.media?.width || item.image?.width || 1200)"
                                :image-height="Number(item.media?.height || item.image?.height || 750)"
                                :reading-time="item.readingTime ? `${item.readingTime} ${copy.minutes}` : ''"
                                :date-label="date(item.publicationDate || item.publishedAt) || ''"
                                :category="item.category?.name || ''"
                                :minutes-label="copy.minutes"
                                :missing-image-label="copy.missingImage"
                                :read-label="item.url ? copy.readStory : ''"
                                :eager="itemIndex === 0"
                            />
                        </div>

                        <div v-else-if="block.type === 'members' && hasItems(block)" class="standalone-grid">
                            <article v-for="(item, itemIndex) in items(block)" :key="keyFor(item, itemIndex)" class="panel standalone-member">
                                <span class="standalone-avatar" aria-hidden="true">{{ String(item.title || '?').trim().charAt(0) }}</span>
                                <div>
                                    <h3>{{ item.title }}</h3>
                                    <p v-if="item.body">{{ item.body }}</p>
                                </div>
                            </article>
                        </div>

                        <div v-else-if="block.type === 'goals' && hasItems(block)" class="standalone-grid">
                            <article
                                v-for="(item, itemIndex) in goals(block)"
                                :id="`goal-${item.id}`"
                                :key="keyFor(item, itemIndex)"
                                class="panel standalone-card standalone-goal"
                            >
                                <b aria-hidden="true">{{ padSectionNumber(itemIndex + 1) }}</b>
                                <h3>{{ item.title }}</h3>
                                <p v-if="item.description">{{ item.description }}</p>
                            </article>
                        </div>

                        <ContentEmptyState
                            v-else
                            :title="block.empty || copy.empty"
                            icon="inbox"
                        />
                    </div>
                </section>
            </div>
        </main>

        <ProPrototypeFooter :anchor-base="localPath('')" />
    </div>
</template>

<style scoped>
.page-hero__tag,.page-hero__date{display:inline-flex;align-items:center;min-block-size:32px;padding:5px 12px;border-radius:999px;background:var(--surface);border:1px solid var(--line);color:var(--ink-soft);font-size:13px;font-weight:700}
.page-hero__tag{background:var(--sand);border-color:var(--sand);color:var(--deep)}
.standalone-back{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border:1px solid var(--line);border-radius:999px;color:var(--ink);font-weight:700;text-decoration:none}
.standalone-back:hover,.standalone-back:focus-visible{border-color:var(--accent);color:var(--accent)}
.standalone-body{background:var(--bg)}
.standalone-section + .standalone-section{border-block-start:1px solid var(--line)}
.standalone-section:nth-child(even){background:var(--surface)}
.standalone-title{font:800 clamp(24px,3.6vw,34px)/1.35 var(--f-head);color:var(--ink);margin-block-start:10px}
.standalone-intro{max-inline-size:72ch;margin-block-start:12px;color:var(--ink-soft);font-size:16px;line-height:1.85}
.standalone-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:16px;margin-block-start:24px}
.standalone-card,.standalone-article,.standalone-member{border-block-start:0;box-shadow:var(--shadow);overflow:hidden}
.standalone-card{display:grid;gap:8px;align-content:start}
.standalone-card b{font:800 14px var(--f-head);color:var(--sand-ink)}
.standalone-goal{min-inline-size:0;overflow-wrap:anywhere}
.standalone-goal p{white-space:pre-line}
.standalone-card h3,.standalone-article h3,.standalone-member h3{font:700 18px/1.5 var(--f-head)}
.standalone-card p,.standalone-article p,.standalone-member p{color:var(--ink-soft);font-size:14px;line-height:1.75}
.standalone-list{margin-block-start:24px;gap:12px 36px}
.standalone-list li{display:grid;gap:4px}
.standalone-list p{color:var(--ink-soft);font-size:14px;line-height:1.7}
.editorial-hero-figure{
    position:relative;
    inline-size:min(100% - 32px, 1040px);
    margin:22px auto 0;
    aspect-ratio:16/9;
    overflow:hidden;
    border-radius:18px;
    background:var(--sand);
    box-shadow:var(--shadow);
}
.editorial-hero-figure img{display:block;inline-size:100%;block-size:100%;object-fit:cover}
.editorial-hero-figure--missing{display:grid;place-items:center;align-content:center;gap:8px;color:var(--sand-ink);font-size:13px;font-weight:700}
.editorial-hero-figure--missing :deep(svg){inline-size:28px;block-size:28px}
.standalone-article__media{
    position:relative;
    aspect-ratio:16/9;
    overflow:hidden;
    background:var(--sand);
}
.standalone-article__media img{display:block;inline-size:100%;block-size:100%;object-fit:cover}
.standalone-article__missing{display:grid;place-items:center;inline-size:100%;block-size:100%;color:var(--sand-ink);font-size:12px;font-weight:700;text-align:center;padding:12px}
.standalone-article__link{display:block;color:inherit;text-decoration:none}
.standalone-article__link:hover h3,.standalone-article__link:focus-visible h3{color:var(--accent)}
.standalone-article__link:focus-visible{outline:3px solid var(--accent);outline-offset:-3px}
.standalone-article__body{padding:18px}
.standalone-reading{margin-block-start:10px;font-size:12px;font-weight:700;color:var(--accent)}
.standalone-category{margin-block-end:6px;font-size:13px;font-weight:700;color:var(--accent)}
.standalone-rich{max-inline-size:82ch;margin-block-start:24px;color:var(--ink);line-height:1.9}
.standalone-rich :is(h2,h3,h4){font-family:var(--f-head);line-height:1.4;margin-block:24px 10px}
.standalone-rich h2{font-size:clamp(22px,3vw,28px)}
.standalone-rich h3{font-size:clamp(19px,2.4vw,23px)}
.standalone-rich h4{font-size:18px}
.standalone-rich :is(ul,ol){padding-inline-start:24px;margin-block:14px;list-style-position:inside}
.standalone-rich li+li{margin-block-start:6px}
.standalone-rich a{color:var(--accent);text-decoration:underline;text-underline-offset:3px}
.standalone-rich img{max-inline-size:100%;block-size:auto;border-radius:12px;margin-block:14px}
.standalone-rich iframe{max-inline-size:100%;inline-size:100%;aspect-ratio:16/9;border:0;border-radius:12px;margin-block:18px}
.standalone-rich blockquote{padding-inline-start:16px;border-inline-start:3px solid var(--accent);color:var(--ink-soft)}
.standalone-gallery{margin-block-start:24px}
.standalone-member{display:flex;gap:14px;align-items:start;padding:18px}
.standalone-avatar{flex:none;display:grid;place-items:center;inline-size:52px;block-size:52px;border-radius:50%;background:var(--accent);color:var(--accent-ink);font:800 24px var(--f-head)}
.standalone-empty{margin-block-start:24px;border-block-start:0;text-align:center;color:var(--ink-soft)}
.standalone-statements{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    inline-size:100%;
    margin-block-start:24px;
    align-items:stretch;
}
.standalone-statement{
    display:flex;
    flex-direction:column;
    inline-size:100%;
    min-inline-size:0;
    padding:28px;
    border-radius:6px;
    box-shadow:none;
    border:0;
}
.standalone-statement--vision{
    background:#DAC3A3;
    color:#25334B;
}
.standalone-statement--mission{
    background:#3E5172;
    color:#FFFFFF;
}
.standalone-statement__title{
    margin:0;
    font-family:var(--f-head);
    font-size:30px;
    font-weight:800;
    line-height:1.3;
    overflow-wrap:anywhere;
}
.standalone-statement__title::after{
    content:"";
    display:block;
    inline-size:48px;
    block-size:3px;
    margin-block-start:16px;
}
.standalone-statement--vision .standalone-statement__title{color:#25334B}
.standalone-statement--vision .standalone-statement__title::after{background:#25334B}
.standalone-statement--mission .standalone-statement__title{color:#DAC3A3}
.standalone-statement--mission .standalone-statement__title::after{background:#DAC3A3}
.standalone-statement__body{
    margin:16px 0 0;
    font-size:17px;
    line-height:2;
    text-align:start;
    text-wrap:pretty;
    max-inline-size:70ch;
    overflow-wrap:anywhere;
}
.standalone-statement--vision .standalone-statement__body{color:#25334B}
.standalone-statement--mission .standalone-statement__body{color:#FFFFFF}
@media (min-width:640px){
    .standalone-statements{grid-template-columns:repeat(2,minmax(0,1fr));gap:24px}
    .standalone-statement{padding:36px}
}
@media (min-width:768px){
    .standalone-statement__title{font-size:clamp(36px,3.2vw,40px)}
    .standalone-statement__body{font-size:18px}
}
@media (min-width:1024px){
    .standalone-statements{gap:32px}
    .standalone-statement{padding:40px}
}
@media (prefers-reduced-motion: reduce){
    .standalone-statement,.standalone-statement *{scroll-behavior:auto}
}

.standalone-section--principles{padding-block-start:32px;padding-block-end:0}
.standalone-principles{
    inline-size:100%;
    background:var(--sand-soft, #F7F2EA);
    border-radius:6px;
    box-shadow:none;
    border-inline-start:4px solid var(--sand);
    padding:28px;
}
.standalone-principles__title{
    margin:0;
    font-family:var(--f-head);
    font-size:30px;
    font-weight:800;
    line-height:1.3;
    color:var(--ink);
}
.standalone-principles__title::after{
    content:"";
    display:block;
    inline-size:48px;
    block-size:3px;
    margin-block-start:16px;
    background:var(--sand);
}
.standalone-principles__intro{
    margin:16px 0 0;
    font-size:17px;
    line-height:2;
    color:var(--ink, #1f2937);
    text-align:start;
    text-wrap:pretty;
    max-inline-size:70ch;
}
.standalone-principles__list{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin:24px 0 0;
    padding:0;
    list-style:none;
    align-items:flex-start;
}
.standalone-principles__item{min-inline-size:0}
.standalone-principles__pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    min-block-size:44px;
    padding:8px 18px;
    border-radius:999px;
    background:var(--surface);
    border:1px solid var(--line);
    color:var(--ink);
    font-size:16px;
    font-weight:500;
    line-height:1.5;
    text-align:start;
    overflow-wrap:anywhere;
}
.standalone-principles__pill--button{
    cursor:pointer;
    font:inherit;
    font-size:16px;
    font-weight:500;
}
.standalone-principles__pill--button:hover{border-color:var(--accent)}
.standalone-principles__pill--button.is-open{
    background:var(--accent);
    border-color:var(--accent);
    color:var(--accent-ink);
}
.standalone-principles__pill:focus-visible,
.standalone-principles__pill--button:focus-visible{
    outline:3px solid var(--accent);
    outline-offset:3px;
}
.standalone-principles__chevron{
    flex:none;
    transition:transform 200ms ease;
}
.standalone-principles__chevron.is-open{transform:rotate(180deg)}
.standalone-principles__panels{margin-block-start:12px}
.standalone-principles__panel{
    display:grid;
    grid-template-rows:0fr;
    transition:grid-template-rows 200ms ease;
}
.standalone-principles__panel.is-open{grid-template-rows:1fr}
.standalone-principles__panel-inner{overflow:hidden}
.standalone-principles__panel-body{
    margin-block-start:0;
    padding:16px 18px;
    background:var(--surface);
    border-inline-start:4px solid var(--sand);
    border-start-start-radius:0;border-end-start-radius:0;border-start-end-radius:6px;border-end-end-radius:6px;
    color:var(--ink);
    font-size:16px;
    line-height:1.9;
}
.standalone-principles__panel:not(.is-open) .standalone-principles__panel-body{
    padding-block:0;
    border-inline-start-width:0;
}
.standalone-principles__panel-body p{margin:0;text-align:start;text-wrap:pretty}
@media (min-width:768px){
    .standalone-section--principles{padding-block-start:40px}
    .standalone-principles{padding:36px}
    .standalone-principles__title{font-size:36px}
    .standalone-principles__intro,.standalone-principles__panel-body{font-size:17px}
}
@media (min-width:1024px){
    .standalone-principles{padding:40px}
}
@media (prefers-reduced-motion: reduce){
    .standalone-principles__chevron,.standalone-principles__panel{transition:none}
}
@media (max-width: 640px){.standalone-body{padding-block-end:calc(96px + env(safe-area-inset-bottom,0px))}}

.standalone-stories-list{
    display:grid;
    grid-template-columns:minmax(0,1fr);
    gap:32px;
}
</style>
