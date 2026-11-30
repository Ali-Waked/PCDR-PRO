<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
    item: { type: Object, required: true },
})

const emit = defineEmits(['navigate'])
</script>

<template>
    <li class="nav-item" :class="{ 'is-active': item.active }" :data-nav-key="item.key">
        <a
            v-if="item.external"
            class="nav-link"
            :href="item.url"
            :target="item.openInNewTab ? '_blank' : undefined"
            :rel="item.openInNewTab ? 'noopener noreferrer' : undefined"
            :data-nav-key="item.key"
            @click="emit('navigate')"
        >{{ item.label }}</a>
        <Link
            v-else
            class="nav-link"
            :href="item.url"
            :class="{ on: item.active }"
            :aria-current="item.exactActive ? 'page' : undefined"
            :data-nav-key="item.key"
            @click="emit('navigate')"
        >{{ item.label }}</Link>
    </li>
</template>
