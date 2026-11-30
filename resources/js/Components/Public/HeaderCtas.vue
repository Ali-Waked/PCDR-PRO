<script setup>
import { Link } from '@inertiajs/vue3'
import { CTA_STYLES } from '../../Support/headerConstants'

defineProps({
    items: { type: Array, default: () => [] },
})

const emit = defineEmits(['navigate'])

function styleOf(item) {
    return CTA_STYLES.includes(item?.style) ? item.style : 'default'
}
</script>

<template>
    <div class="header-ctas" data-testid="desktop-header-ctas">
        <component
            :is="item.external ? 'a' : Link"
            v-for="item in items"
            :key="item.key"
            class="cta"
            :class="`cta--${styleOf(item)}`"
            :href="item.url"
            :target="item.external || item.openInNewTab ? '_blank' : undefined"
            :rel="item.external || item.openInNewTab ? 'noopener noreferrer' : undefined"
            :aria-current="item.exactActive ? 'page' : undefined"
            :data-nav-key="item.key"
            :data-cta-style="styleOf(item)"
            @click="emit('navigate')"
        >{{ item.label }}</component>
    </div>
</template>
