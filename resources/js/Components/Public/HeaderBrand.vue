<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    homeLink: { type: Object, required: true },
    logo: { type: String, required: true },
    brand: { type: String, default: '' },
    brandSub: { type: String, default: '' },
    brandUrl: { type: String, default: '' },
})

const emit = defineEmits(['navigate'])

const href = computed(() => props.brandUrl || props.homeLink.url || '/')
const tag = computed(() => (props.homeLink.external ? 'a' : Link))
</script>

<template>
    <component
        :is="tag"
        class="brand"
        :href="href"
        :target="homeLink.external ? '_blank' : undefined"
        :rel="homeLink.external ? 'noopener noreferrer' : undefined"
        data-nav-key="home"
        @click="emit('navigate')"
    >
        <span class="logo">
            <img :src="logo" alt="" width="56" height="56">
        </span>
        <span class="brand-t">
            <b>{{ brand }}</b>
            <small>{{ brandSub }}</small>
        </span>
    </component>
</template>
