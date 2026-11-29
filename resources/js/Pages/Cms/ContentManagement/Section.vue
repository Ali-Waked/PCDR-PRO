<script setup>
import { computed } from 'vue'
import DefaultSection from './DefaultSection.vue'
import HeroSection from './HeroSection.vue'
import TickerSection from './TickerSection.vue'
import AlbumSection from './AlbumSection.vue'

const props = defineProps({
    locale: { type: String, default: 'ar' },
    section: { type: Object, required: true },
    items: { type: Array, default: () => [] },
    media: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
    organization: { type: Object, default: null },
    goals: { type: Array, default: () => [] },
    albumStatuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const editor = computed(() => {
    if (props.section?.content === 'slides') {
        return HeroSection
    }

    if (props.section?.content === 'announcements') {
        return TickerSection
    }

    if (props.section?.content === 'albums') {
        return AlbumSection
    }

    return DefaultSection
})
</script>

<template>
    <component :is="editor" v-bind="$props" />
</template>
