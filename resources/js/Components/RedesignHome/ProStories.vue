<script setup>
import { computed } from 'vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale } = useI18n()
const content = useHomepageContent(() => props.sections)
const storySection = computed(() => content.section('stories'))
const minutesLabel = computed(() => locale.value === 'ar' ? 'دقيقة قراءة' : 'min read')

const eyebrow = computed(() => content.sectionNumber('stories') || content.text(storySection.value, 'eyebrow'))
const heading = computed(() => content.text(storySection.value, 'title'))

const GRADIENTS = ['g3', 'g2', 'g4', 'g1', 'g5']

const stories = computed(() => content.items('stories').map((item, index) => {
    const readingTime = Number(item?.readingTime ?? 0)

    return {
        key: content.text(item, 'key', `story-${index + 1}`),
        title: content.text(item, 'title'),
        bodyHtml: typeof item?.body === 'string' ? item.body : '',
        shortDescription: content.text(item, 'shortDescription'),
        strategicGoal: content.text(item.strategicGoal, 'title'),
        readingTime: readingTime > 0 ? `${readingTime} ${minutesLabel.value}` : '',
        motifKey: content.text(item, 'motifKey') || 'm-bars',
        gradient: GRADIENTS[index % GRADIENTS.length],
        media: content.mediaUrl(item),
        alt: content.mediaAlt(item),
    }
}).filter((story) => story.title || story.bodyHtml || story.shortDescription))

function photoStyle(story) {
    return story.media ? { '--photo': `url("${story.media.replace(/"/g, '%22')}")` } : null
}
</script>

<template>
    <section class="sec" id="stories" style="padding-top:0">
        <div class="wrap">
            <div class="deco" aria-hidden="true"></div>
            <div style="margin-top:44px">
                <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>
                <h2 v-if="heading" class="h2">{{ heading }}</h2>
            </div>
            <ul v-if="stories.length" class="stories">
                <li v-for="story in stories" :key="story.key" class="story">
                    <div
                        class="thumb"
                        :class="story.gradient"
                        :style="photoStyle(story)"
                        :aria-label="story.alt || undefined"
                    >
                        <svg aria-hidden="true"><use :href="`#${story.motifKey}`" /></svg>
                    </div>
                    <div>
                        <h3 v-if="story.title">{{ story.title }}</h3>
                        <p v-if="story.strategicGoal" class="story-goal">{{ story.strategicGoal }}</p>
                        <p v-if="story.shortDescription" class="story-summary">{{ story.shortDescription }}</p>
                        <div v-if="story.bodyHtml" class="story-body" v-html="story.bodyHtml" />
                        <p v-if="story.readingTime" class="story-reading-time">{{ story.readingTime }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.story-goal { font-weight: 700; opacity: .85; }
.story-summary { line-height: 1.7; }
.story-body { line-height: 1.8; }
.story-body :deep(img), .story-body :deep(iframe) { max-width: 100%; }
.story-reading-time { font-size: .85em; opacity: .75; }
</style>
