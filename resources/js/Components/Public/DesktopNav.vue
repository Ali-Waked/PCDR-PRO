<script setup>
import { ref } from 'vue'
import NavDropdown from './NavDropdown.vue'
import NavItem from './NavItem.vue'

defineProps({
    items: { type: Array, default: () => [] },
    label: { type: String, default: 'Main menu' },
    openGroup: { type: String, default: null },
})

const emit = defineEmits(['update:open', 'navigate'])

const navList = ref(null)

function hasChildren(item) {
    return Array.isArray(item?.children) && item.children.length > 0
}

function onRowKeydown(event) {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
        return
    }

    const focusables = Array.from(navList.value?.querySelectorAll('.nav-link, .nav-trigger') ?? [])
    const index = focusables.indexOf(document.activeElement)
    if (index === -1 || focusables.length < 2) {
        return
    }

    const rtl = document.documentElement.dir === 'rtl'
    const forward = event.key === 'ArrowRight'
    const delta = (forward ? 1 : -1) * (rtl ? -1 : 1)
    event.preventDefault()
    focusables[(index + delta + focusables.length) % focusables.length]?.focus()
}
</script>

<template>
    <nav class="desktop-nav" :aria-label="label" data-testid="desktop-nav">
        <ul ref="navList" class="nav-list" @keydown="onRowKeydown">
            <template v-for="(item, index) in items" :key="item.key">
                <NavDropdown
                    v-if="hasChildren(item)"
                    :item="item"
                    :open="openGroup === item.key"
                    :align="index >= items.length - 2 ? 'end' : 'start'"
                    @update:open="(value) => emit('update:open', item.key, value)"
                    @navigate="emit('navigate')"
                />
                <NavItem v-else :item="item" @navigate="emit('navigate')" />
            </template>
        </ul>
    </nav>
</template>
