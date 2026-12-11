<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import CardActionLink from '../Public/CardActionLink.vue'
import ContentEmptyState from '../Public/ContentEmptyState.vue'
import StoryCard from '../Public/StoryCard.vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale, localPath, t } = useI18n()
const content = useHomepageContent(() => props.sections)
const storySection = computed(() => content.section('stories'))

const chrome = computed(() => (locale.value === 'ar' ? {
    minutes: 'دقيقة قراءة',
    read: 'اقرأ القصة',
    viewAll: 'عرض كل قصص النجاح',
    emptyTitle: 'لا توجد قصص نجاح متاحة حالياً.',
    emptyMessage: 'ستظهر القصص هنا عند توفرها.',
    missingImage: 'الصورة غير متوفرة',
} : {
    minutes: 'min read',
    read: 'Read story',
    viewAll: 'View All Success Stories',
    emptyTitle: 'No success stories available at the moment.',
    emptyMessage: 'Stories will appear here when available.',
    missingImage: 'Image unavailable',
}))

const eyebrow = computed(() => content.sectionNumber('stories') || content.text(storySection.value, 'eyebrow'))
const heading = computed(() => content.text(storySection.value, 'title'))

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
        mediaWidth: Number(item?.media?.width ?? 0) || 1200,
        mediaHeight: Number(item?.media?.height ?? 0) || 750,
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

            <div v-if="stories.length" class="stories-list">
                <StoryCard
                    v-for="(story, index) in stories"
                    :key="story.key"
                    :title="story.title"
                    :excerpt="story.excerpt"
                    :url="story.url"
                    :image-url="story.media"
                    :image-alt="story.alt"
                    :image-width="story.mediaWidth"
                    :image-height="story.mediaHeight"
                    :reading-time="story.readingTime"
                    :minutes-label="chrome.minutes"
                    :missing-image-label="chrome.missingImage"
                    :read-label="story.url ? chrome.read : ''"
                    :eager="index === 0"
                />
            </div>
            <ContentEmptyState
                v-else
                :title="chrome.emptyTitle"
                :message="chrome.emptyMessage"
                icon="book"
            />

            <div v-if="stories.length" class="stories-cta">
                <CardActionLink :href="localPath('media/stories')" :label="chrome.viewAll" variant="button" />
            </div>
        </div>
    </section>
</template>

<style scoped>
.stories-list {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 24px;
    margin-top: 30px;
}

@media (min-width: 768px) {
    .stories-list {
        gap: 32px;
    }
}
.stories-cta {
    display: flex;
    justify-content: center;
    margin-top: 28px;
}
.stories-cta__link {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    min-block-size: 44px;
}
.stories-cta__arrow {
    inline-size: 1.1rem;
    block-size: 1.1rem;
    flex: none;
}
:dir(rtl) .stories-cta__arrow {
    transform: scaleX(-1);
}
</style>
