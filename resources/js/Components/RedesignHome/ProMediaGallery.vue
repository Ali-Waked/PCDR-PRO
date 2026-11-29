<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const { locale, formatDate } = useI18n()
const content = useHomepageContent(() => props.sections)
const albumSection = computed(() => content.section('albums'))
const photoLabel = computed(() => locale.value === 'ar' ? 'صورة' : 'photos')
const statusLabels = computed(() => (locale.value === 'ar' ? {
    upcoming: 'قادم', ongoing: 'جارٍ', completed: 'مكتمل', archived: 'مؤرشف',
} : {
    upcoming: 'Upcoming', ongoing: 'Ongoing', completed: 'Completed', archived: 'Archived',
}))

const eyebrow = computed(() => content.text(albumSection.value, 'eyebrow'))
const heading = computed(() => content.text(albumSection.value, 'title'))

const GRADIENTS = ['g1', 'g2', 'g3', 'g4', 'g5']

const albums = computed(() => content.items('albums').map((item, index) => {
    const eventDate = content.text(item, 'eventDate')
    const albumStatus = content.text(item, 'albumStatus')

    return {
        key: content.text(item, 'key', `album-${index + 1}`),
        caption: content.text(item, 'caption')
            || content.text(item, 'title')
            || content.text(item, 'label'),
        shortDescription: content.text(item, 'shortDescription'),
        motifKey: content.text(item, 'motifKey') || 'm-people',
        gradient: GRADIENTS[index % GRADIENTS.length],
        media: content.mediaUrl(item),
        alt: content.mediaAlt(item),
        url: content.safeUrl(item.url),
        dateLabel: content.text(item, 'dateLabel') || (eventDate ? formatDate(eventDate) : ''),
        statusLabel: statusLabels.value[albumStatus] || '',
        imageCount: Array.isArray(item.images) ? item.images.length : 0,
    }
}).filter((album) => album.caption || album.media))

function photoStyle(album) {
    return album.media ? { '--photo': `url("${album.media.replace(/"/g, '%22')}")` } : null
}
</script>

<template>
    <section class="sec" id="albums" style="padding-top:0">
        <div class="wrap">
            <div class="deco" aria-hidden="true"></div>
            <div style="margin-top:44px">
                <div v-if="eyebrow" class="eyebrow"><b>{{ eyebrow }}</b></div>
                <h2 v-if="heading" class="h2">{{ heading }}</h2>
            </div>
            <div v-if="albums.length" class="album">
                <template v-for="(album, index) in albums" :key="album.key">
                    <Link v-if="album.url" class="album-card__link" :href="album.url">
                        <figure
                            class="ph"
                            :class="[{ big: index === 0 }, album.gradient]"
                            :style="photoStyle(album)"
                            :aria-label="album.alt || undefined"
                        >
                            <svg aria-hidden="true"><use :href="`#${album.motifKey}`" /></svg>
                            <figcaption v-if="album.caption">
                                <span>{{ album.caption }}</span>
                                <small v-if="album.shortDescription">{{ album.shortDescription }}</small>
                                <small v-if="album.imageCount || album.dateLabel || album.statusLabel">
                                    {{ [album.imageCount ? `${album.imageCount} ${photoLabel}` : '', album.dateLabel, album.statusLabel].filter(Boolean).join(' · ') }}
                                </small>
                            </figcaption>
                        </figure>
                    </Link>
                    <figure
                        v-else
                        class="ph"
                        :class="[{ big: index === 0 }, album.gradient]"
                        :style="photoStyle(album)"
                        :aria-label="album.alt || undefined"
                    >
                        <svg aria-hidden="true"><use :href="`#${album.motifKey}`" /></svg>
                        <figcaption v-if="album.caption">
                            <span>{{ album.caption }}</span>
                            <small v-if="album.shortDescription">{{ album.shortDescription }}</small>
                            <small v-if="album.imageCount || album.dateLabel || album.statusLabel">
                                {{ [album.imageCount ? `${album.imageCount} ${photoLabel}` : '', album.dateLabel, album.statusLabel].filter(Boolean).join(' · ') }}
                            </small>
                        </figcaption>
                    </figure>
                </template>
            </div>
        </div>
    </section>
</template>

<style scoped>
.album-card__link { display: contents; }
.album-card__link figcaption { display: grid; gap: 2px; }
.album-card__link figcaption small { font-weight: 500; font-size: .75em; opacity: .82; }
</style>
