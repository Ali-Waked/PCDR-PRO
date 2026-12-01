<script setup>
import { computed, ref } from 'vue'
import UiIcon from '../Dashboard/UiIcon.vue'
import ContentEmptyState from '../Public/ContentEmptyState.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale } = useI18n()
const content = useHomepageContent(() => props.sections)
const storySection = computed(() => content.section('stories'))

const chrome = computed(() => (locale.value === 'ar' ? {
    minutes: 'دقيقة قراءة',
    emptyTitle: 'لا توجد قصص نجاح متاحة حالياً.',
    emptyMessage: 'ستظهر قصص النجاح المنشورة هنا عندما تتوفر بيانات.',
    missingImage: 'الصورة غير متوفرة',
} : {
    minutes: 'min read',
    emptyTitle: 'No success stories available at the moment.',
    emptyMessage: 'Published success stories will appear here when available.',
    missingImage: 'Image unavailable',
}))

const eyebrow = computed(() => content.sectionNumber('stories') || content.text(storySection.value, 'eyebrow'))
const heading = computed(() => content.text(storySection.value, 'title'))
const failedImages = ref(new Set())

function markFailed(key) {
    if (failedImages.value.has(key)) {
        return
    }

    const next = new Set(failedImages.value)
    next.add(key)
    failedImages.value = next
}

const stories = computed(() => content.items('stories').map((item, index) => {
    const readingTime = Number(item?.readingTime ?? 0)
    const url = content.safeUrl(content.text(item, 'url'))

    return {
        key: content.text(item, 'key', `story-${index + 1}`),
        title: content.text(item, 'title'),
        excerpt: content.text(item, 'excerpt') || content.text(item, 'shortDescription'),
        readingTime: readingTime > 0 ? `${readingTime} ${chrome.value.minutes}` : '',
        url,
        media: content.mediaUrl(item),
        alt: content.mediaAlt(item) || content.text(item, 'title'),
        mediaWidth: Number(item?.media?.width ?? 0) || 600,
        mediaHeight: Number(item?.media?.height ?? 0) || 600,
    }
}).filter((story) => story.title || story.excerpt))
</script>

<template>
    <section class="sec" id="stories" style="padding-top:0">
        <div class="wrap">
            <div class="deco" aria-hidden="true"></div>
            <div style="margin-top:44px">
                <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>
                <h2 v-if="heading" class="h2">{{ heading }}</h2>
            </div>

            <ul v-if="stories.length" class="stories story-grid">
                <li v-for="story in stories" :key="story.key" class="story story-card">
                    <a v-if="story.url" :href="story.url" class="story-media" :aria-label="story.title">
                        <img
                            v-if="story.media && !failedImages.has(story.key)"
                            :src="story.media"
                            :alt="story.alt"
                            :width="story.mediaWidth"
                            :height="story.mediaHeight"
                            loading="lazy"
                            decoding="async"
                            @error="markFailed(story.key)"
                        >
                        <span v-else class="story-media__missing" role="img" :aria-label="chrome.missingImage">
                            <UiIcon name="image" :size="20" />
                            <span>{{ chrome.missingImage }}</span>
                        </span>
                    </a>
                    <div v-else class="story-media">
                        <img
                            v-if="story.media && !failedImages.has(story.key)"
                            :src="story.media"
                            :alt="story.alt"
                            :width="story.mediaWidth"
                            :height="story.mediaHeight"
                            loading="lazy"
                            decoding="async"
                            @error="markFailed(story.key)"
                        >
                        <span v-else class="story-media__missing" role="img" :aria-label="chrome.missingImage">
                            <UiIcon name="image" :size="20" />
                            <span>{{ chrome.missingImage }}</span>
                        </span>
                    </div>
                    <div class="story-copy">
                        <h3 v-if="story.title">
                            <a v-if="story.url" :href="story.url">{{ story.title }}</a>
                            <span v-else>{{ story.title }}</span>
                        </h3>
                        <p v-if="story.excerpt" class="story-summary">{{ story.excerpt }}</p>
                        <p v-if="story.readingTime" class="story-reading-time">
                            <svg class="ico" aria-hidden="true"><use href="#i-clock" /></svg>
                            {{ story.readingTime }}
                        </p>
                    </div>
                </li>
            </ul>
            <ContentEmptyState
                v-else
                :title="chrome.emptyTitle"
                :message="chrome.emptyMessage"
                icon="book"
            />
        </div>
    </section>
</template>

<style scoped>
.story-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
    gap: 18px;
    align-items: stretch;
}

.story-card {
    grid-template-columns: minmax(0, 1fr);
    align-content: start;
    padding: 0;
    overflow: hidden;
    border-radius: 16px;
    background: var(--surface);
}

.story-media {
    display: block;
    inline-size: 100%;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: var(--sand);
}

.story-media img {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    object-fit: cover;
}

.story-media__missing {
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

.story-copy { display: grid; gap: 8px; padding: 16px; }
.story-copy h3 { font: 700 17px/1.5 var(--f-head); }
.story-copy h3 a { color: inherit; text-decoration: none; }
.story-copy h3 a:hover { color: var(--accent); }
.story-copy h3 a:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }
.story-summary { margin: 0; color: var(--ink-soft); font-size: 14px; line-height: 1.7; }
.story-reading-time { display: inline-flex; align-items: center; gap: 6px; margin: 0; color: var(--accent); font-size: 12px; font-weight: 700; }
.ico { inline-size: 15px; block-size: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; }

@media (max-width: 420px) {
    .story-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .story-copy { padding: 12px; }
    .story-copy h3 { font-size: 15px; }
    .story-summary { font-size: 12px; }
}
</style>
