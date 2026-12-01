<script setup>
import { computed, ref, watch } from 'vue'
import UiIcon from '../Dashboard/UiIcon.vue'
import ContentEmptyState from '../Public/ContentEmptyState.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale, formatDate } = useI18n()
const content = useHomepageContent(() => props.sections)

// Publications are not a homepage tab; news and projects come from the CMS.
const TAB_KEYS = ['news', 'projects']

const chrome = computed(() => (locale.value === 'ar' ? {
    group: 'الأخبار والمشاريع',
    readMore: 'أكمل القراءة',
    minutes: 'دقيقة قراءة',
    noNews: 'لا توجد أخبار متاحة حالياً.',
    noProjects: 'لا توجد مشاريع منشورة حالياً.',
    missingImage: 'الصورة غير متوفرة',
    newsHint: 'ستظهر الأخبار المنشورة هنا عندما تتوفر بيانات.',
    projectsHint: 'ستظهر المشاريع المنشورة هنا عندما تتوفر بيانات.',
} : {
    group: 'News and projects',
    readMore: 'Read more',
    minutes: 'min read',
    noNews: 'No news available at the moment.',
    noProjects: 'No projects published yet.',
    missingImage: 'Image unavailable',
    newsHint: 'Published news will appear here when available.',
    projectsHint: 'Published projects will appear here when available.',
}))

const section = computed(() => content.section('news'))
const eyebrow = computed(() => content.sectionNumber('news') || content.text(section.value, 'eyebrow'))
const heading = computed(() => content.text(section.value, 'title'))

const tabs = computed(() => TAB_KEYS
    .map((id) => ({ id, label: content.text(section.value?.tabLabels, id) }))
    .filter((tab) => tab.label))

const failedImages = ref(new Set())

function markFailed(key) {
    if (failedImages.value.has(key)) {
        return
    }

    const next = new Set(failedImages.value)
    next.add(key)
    failedImages.value = next
}

function entry(item, index) {
    const url = content.safeUrl(content.text(item, 'url'))
    const eventDate = content.text(item, 'eventDate')
    const readingTime = Number(item?.readingTime ?? 0)
    const media = content.mediaUrl(item)

    return {
        key: content.text(item, 'key', `news-${index + 1}`),
        title: content.text(item, 'title'),
        dateLabel: content.text(item, 'dateLabel')
            || (eventDate ? formatDate(eventDate) : ''),
        bodyHtml: typeof item?.body === 'string' ? item.body : '',
        shortDescription: content.text(item, 'excerpt') || content.text(item, 'shortDescription'),
        caption: content.text(item, 'caption'),
        readingTime: readingTime > 0 ? `${readingTime} ${chrome.value.minutes}` : '',
        ctaLabel: content.text(item, 'ctaLabel') || (url ? chrome.value.readMore : ''),
        url,
        media,
        alt: content.mediaAlt(item) || content.text(item, 'title'),
        mediaWidth: Number(item?.media?.width ?? 0) || 1200,
        mediaHeight: Number(item?.media?.height ?? 0) || 750,
    }
}

const panels = computed(() => Object.fromEntries(TAB_KEYS.map((tab) => {
    const fromCms = content.itemsByTab('news', tab)
    const preferred = fromCms.findIndex((item) => item.featured === true
        || item.featured === 1
        || item.featured === '1')
    const featuredIndex = preferred >= 0 ? preferred : 0
    const featuredItem = fromCms[featuredIndex]
    const listItems = fromCms.filter((_, index) => index !== featuredIndex)

    return [tab, {
        featured: featuredItem ? entry(featuredItem, 0) : null,
        list: listItems.map((item, index) => entry(item, index + 1)),
    }]
})))

const active = ref(TAB_KEYS[0])
const buttons = ref([])

watch(tabs, (value) => {
    if (value.length && !value.some((tab) => tab.id === active.value)) {
        active.value = value[0].id
    }
})

function select(index, focus = false) {
    const tab = tabs.value[index]
    if (!tab) {
        return
    }
    active.value = tab.id
    if (focus) {
        buttons.value[index]?.focus()
    }
}

function onKeydown(event, index) {
    let next = null
    if (event.key === 'ArrowLeft') {
        next = (index + 1) % tabs.value.length
    } else if (event.key === 'ArrowRight') {
        next = (index - 1 + tabs.value.length) % tabs.value.length
    } else if (event.key === 'Home') {
        next = 0
    } else if (event.key === 'End') {
        next = tabs.value.length - 1
    }
    if (next !== null && tabs.value.length) {
        event.preventDefault()
        select(next, true)
    }
}
</script>

<template>
    <section v-if="tabs.length" class="sec" id="news" style="padding-top:0">
        <div class="wrap">
            <div class="deco" aria-hidden="true"></div>
            <div style="margin-top:44px">
                <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>
                <h2 v-if="heading" class="h2">{{ heading }}</h2>
            </div>

            <div data-tabs>
                <div class="tabs" role="tablist" :aria-label="chrome.group">
                    <button
                        v-for="(tab, index) in tabs"
                        :key="tab.id"
                        ref="buttons"
                        class="tab"
                        role="tab"
                        :id="`tab-${tab.id}`"
                        :aria-controls="`p-${tab.id}`"
                        :aria-selected="active === tab.id ? 'true' : 'false'"
                        :tabindex="active === tab.id ? 0 : -1"
                        type="button"
                        @click="select(index)"
                        @keydown="onKeydown($event, index)"
                    >{{ tab.label }}</button>
                </div>

                <div
                    v-for="tab in tabs"
                    :key="`panel-${tab.id}`"
                    class="panel"
                    role="tabpanel"
                    :id="`p-${tab.id}`"
                    :aria-labelledby="`tab-${tab.id}`"
                    :hidden="active !== tab.id"
                >
                    <div v-if="panels[tab.id].featured || panels[tab.id].list.length" class="news">
                        <article v-if="panels[tab.id].featured" class="feat editorial-feature">
                            <div class="editorial-media editorial-media--featured">
                                <img
                                    v-if="panels[tab.id].featured.media && !failedImages.has(panels[tab.id].featured.key)"
                                    :src="panels[tab.id].featured.media"
                                    :alt="panels[tab.id].featured.alt"
                                    :width="panels[tab.id].featured.mediaWidth"
                                    :height="panels[tab.id].featured.mediaHeight"
                                    loading="lazy"
                                    decoding="async"
                                    @error="markFailed(panels[tab.id].featured.key)"
                                >
                                <div v-else class="editorial-media__missing" role="img" :aria-label="chrome.missingImage">
                                    <UiIcon name="image" :size="24" />
                                    <span>{{ chrome.missingImage }}</span>
                                </div>
                            </div>
                            <h3 v-if="panels[tab.id].featured.title">
                                <a v-if="panels[tab.id].featured.url" :href="panels[tab.id].featured.url">{{ panels[tab.id].featured.title }}</a>
                                <span v-else>{{ panels[tab.id].featured.title }}</span>
                            </h3>
                            <div v-if="panels[tab.id].featured.dateLabel" class="date"><svg class="ico" aria-hidden="true"><use href="#i-cal" /></svg>{{ panels[tab.id].featured.dateLabel }}</div>
                            <div v-if="panels[tab.id].featured.readingTime" class="date"><svg class="ico" aria-hidden="true"><use href="#i-clock" /></svg>{{ panels[tab.id].featured.readingTime }}</div>
                            <div v-if="panels[tab.id].featured.shortDescription || panels[tab.id].featured.bodyHtml || panels[tab.id].featured.caption || panels[tab.id].featured.ctaLabel" class="news-copy">
                                <p v-if="panels[tab.id].featured.shortDescription">{{ panels[tab.id].featured.shortDescription }}</p>
                                <div v-if="panels[tab.id].featured.bodyHtml" v-html="panels[tab.id].featured.bodyHtml" />
                                <p v-else-if="panels[tab.id].featured.caption">{{ panels[tab.id].featured.caption }}</p>
                                <a
                                    v-if="panels[tab.id].featured.url"
                                    class="more"
                                    :href="panels[tab.id].featured.url"
                                >{{ panels[tab.id].featured.ctaLabel }}</a>
                                <span v-else-if="panels[tab.id].featured.ctaLabel" class="more">{{ panels[tab.id].featured.ctaLabel }}</span>
                            </div>
                        </article>
                        <ul v-if="panels[tab.id].list.length" class="list">
                            <li v-for="item in panels[tab.id].list" :key="item.key" class="li">
                                <div class="editorial-media editorial-media--list">
                                    <img
                                        v-if="item.media && !failedImages.has(item.key)"
                                        :src="item.media"
                                        :alt="item.alt"
                                        :width="item.mediaWidth"
                                        :height="item.mediaHeight"
                                        loading="lazy"
                                        decoding="async"
                                        @error="markFailed(item.key)"
                                    >
                                    <div v-else class="editorial-media__missing" role="img" :aria-label="chrome.missingImage">
                                        <UiIcon name="image" :size="20" />
                                        <span>{{ chrome.missingImage }}</span>
                                    </div>
                                </div>
                                <div>
                                    <h4 v-if="item.title">
                                        <a v-if="item.url" :href="item.url">{{ item.title }}</a>
                                        <span v-else>{{ item.title }}</span>
                                    </h4>
                                    <div v-if="item.dateLabel" class="date"><svg class="ico" aria-hidden="true"><use href="#i-cal" /></svg>{{ item.dateLabel }}</div>
                                    <p v-if="item.shortDescription" class="news-copy__summary">{{ item.shortDescription }}</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <ContentEmptyState
                        v-else
                        :title="tab.id === 'news' ? chrome.noNews : chrome.noProjects"
                        :message="tab.id === 'news' ? chrome.newsHint : chrome.projectsHint"
                        :icon="tab.id === 'news' ? 'newspaper' : 'folder'"
                    />
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.news-copy { display: grid; gap: 6px; }
.news-copy__summary { margin: 0; }
.news-copy__summary, .news-copy :deep(p) { line-height: 1.7; }
.news-copy :deep(img), .news-copy :deep(iframe) { max-width: 100%; }

.editorial-media {
    position: relative;
    overflow: hidden;
    inline-size: 100%;
    border-radius: 14px;
    background: var(--sand);
}

.editorial-media--featured { aspect-ratio: 16 / 10; }
.editorial-media--list { aspect-ratio: 4 / 3; }

.editorial-media img {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    object-fit: cover;
}

.editorial-media__missing {
    display: grid;
    place-items: center;
    align-content: center;
    gap: 6px;
    inline-size: 100%;
    block-size: 100%;
    color: var(--sand-ink);
    font-size: 12px;
    font-weight: 700;
}

.editorial-feature h3 a { color: inherit; text-decoration: none; }
.editorial-feature h3 a:hover { color: var(--accent); }
.editorial-feature h3 a:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }

.date { display: inline-flex; align-items: center; gap: 6px; }
.date + .date { margin-inline-start: 12px; }
.ico { inline-size: 15px; block-size: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; }
</style>
