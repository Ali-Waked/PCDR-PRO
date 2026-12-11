<script setup>
import { computed, ref } from 'vue'
import UiIcon from '../Dashboard/UiIcon.vue'

const props = defineProps({
    title: { type: String, default: '' },
    excerpt: { type: String, default: '' },
    url: { type: String, default: '' },
    imageUrl: { type: String, default: '' },
    imageAlt: { type: String, default: '' },
    imageWidth: { type: [Number, String], default: 1200 },
    imageHeight: { type: [Number, String], default: 750 },
    readingTime: { type: String, default: '' },
    category: { type: String, default: '' },
    dateLabel: { type: String, default: '' },
    minutesLabel: { type: String, default: '' },
    missingImageLabel: { type: String, default: '' },
    readLabel: { type: String, default: '' },
    eager: { type: Boolean, default: false },
})

const imageFailed = ref(false)
const hasImage = computed(() => Boolean(props.imageUrl) && !imageFailed.value)
const resolvedAlt = computed(() => {
    if (props.imageAlt) return props.imageAlt
    return props.title || ''
})
</script>

<template>
    <article class="story-card">
        <a v-if="url" :href="url" class="story-card__media" :aria-label="title || undefined" :tabindex="-1">
            <img
                v-if="hasImage"
                :src="imageUrl"
                :alt="resolvedAlt"
                :width="imageWidth"
                :height="imageHeight"
                :loading="eager ? 'eager' : 'lazy'"
                :fetchpriority="eager ? 'high' : undefined"
                decoding="async"
                @error="imageFailed = true"
            >
            <span v-else class="story-card__missing" role="img" :aria-label="missingImageLabel || title">
                <UiIcon name="image" :size="24" />
                <span v-if="missingImageLabel">{{ missingImageLabel }}</span>
            </span>
        </a>
        <div v-else class="story-card__media">
            <img
                v-if="hasImage"
                :src="imageUrl"
                :alt="resolvedAlt"
                :width="imageWidth"
                :height="imageHeight"
                :loading="eager ? 'eager' : 'lazy'"
                :fetchpriority="eager ? 'high' : undefined"
                decoding="async"
                @error="imageFailed = true"
            >
            <span v-else class="story-card__missing" role="img" :aria-label="missingImageLabel || title">
                <UiIcon name="image" :size="24" />
                <span v-if="missingImageLabel">{{ missingImageLabel }}</span>
            </span>
        </div>

        <div class="story-card__body">
            <p v-if="category || dateLabel || readingTime" class="story-card__meta">
                <span v-if="category">{{ category }}</span>
                <span v-if="category && (dateLabel || readingTime)" class="story-card__sep" aria-hidden="true">·</span>
                <span v-if="dateLabel">{{ dateLabel }}</span>
                <span v-if="dateLabel && readingTime" class="story-card__sep" aria-hidden="true">·</span>
                <span v-if="readingTime" class="story-card__reading">
                    <svg class="story-card__clock" aria-hidden="true" viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v4l3 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    {{ readingTime }}
                </span>
            </p>

            <h3 v-if="title" class="story-card__title">
                <a v-if="url" :href="url" class="story-card__title-link">{{ title }}</a>
                <span v-else>{{ title }}</span>
            </h3>

            <p v-if="excerpt" class="story-card__excerpt">{{ excerpt }}</p>

            <a v-if="url && readLabel" :href="url" class="story-card__read">
                <span>{{ readLabel }}</span>
                <svg class="story-card__arrow" aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>
    </article>
</template>

<style scoped>
.story-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0;
    background: var(--surface, #fff);
    border: 1px solid var(--line, #e5e7eb);
    border-radius: 6px;
    overflow: hidden;
}

.story-card__media {
    display: block;
    inline-size: 100%;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background: var(--sand, #d7c5a1);
}

.story-card__media img {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    object-fit: cover;
}

.story-card__missing {
    display: grid;
    place-items: center;
    align-content: center;
    gap: 8px;
    inline-size: 100%;
    block-size: 100%;
    min-block-size: 180px;
    color: var(--ink-soft, #6b7280);
    font-size: 13px;
    font-weight: 700;
}

.story-card__body {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 10px;
    padding: 24px;
    min-inline-size: 0;
}

.story-card__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin: 0;
    color: var(--ink-soft, #6b7280);
    font-size: 13px;
    line-height: 1.6;
}

.story-card__reading {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.story-card__clock {
    inline-size: 15px;
    block-size: 15px;
    flex: none;
}

.story-card__title {
    margin: 0;
    color: var(--ink, #23304a);
    font: 800 22px/1.45 var(--f-head, inherit);
    text-wrap: balance;
}

.story-card__title-link {
    color: inherit;
    text-decoration: none;
}

.story-card__title-link:hover {
    color: var(--accent, #71BCB7);
}

.story-card__title-link:focus-visible,
.story-card__read:focus-visible {
    outline: 3px solid var(--accent, #71BCB7);
    outline-offset: 3px;
}

.story-card__excerpt {
    margin: 0;
    color: var(--ink-soft, #4b5563);
    font-size: 16px;
    line-height: 1.9;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 4;
    overflow: hidden;
}

.story-card__read {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-block-start: 4px;
    color: var(--navy, #3E5172);
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    min-block-size: 44px;
    padding-block: 0.5rem;
}
:dir(rtl) .story-card__arrow {
    transform: scaleX(-1);
}

.story-card__read:hover {
    color: var(--accent, #71BCB7);
}

.story-card__arrow {
    inline-size: 18px;
    block-size: 18px;
    flex: none;
}

:dir(rtl) .story-card__arrow {
    transform: scaleX(-1);
}

@media (min-width: 768px) {
    .story-card {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        align-items: stretch;
    }

    .story-card__media {
        min-block-size: 100%;
    }

    .story-card__body {
        padding: 28px;
    }

    .story-card__title {
        font-size: 24px;
    }

    .story-card__excerpt {
        -webkit-line-clamp: 5;
    }
}

@media (min-width: 1024px) {
    .story-card {
        grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
        gap: 0;
    }

    .story-card__body {
        padding: 32px;
    }

    .story-card__title {
        font-size: 30px;
    }
}

@media (max-width: 767px) {
    .story-card__media {
        inline-size: 100%;
    }
}
</style>
