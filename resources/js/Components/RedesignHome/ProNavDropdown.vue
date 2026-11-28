<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    item: { type: Object, required: true },
    open: { type: Boolean, default: false },
    idPrefix: { type: String, default: 'desktop' },
    align: { type: String, default: 'start' },
})

const emit = defineEmits(['update:open', 'navigate'])

const root = ref(null)
const trigger = ref(null)
const panel = ref(null)
let closeTimer = null
let openedByHover = false
let pinned = false

const panelId = `${props.idPrefix}-sub-${props.item.key}`
const children = Array.isArray(props.item.children) ? props.item.children : []

function clearCloseTimer() {
    if (closeTimer !== null) {
        clearTimeout(closeTimer)
        closeTimer = null
    }
}

function setOpen(value) {
    if (value !== props.open) {
        emit('update:open', value)
    }
}

function openMenu(source = 'manual') {
    clearCloseTimer()
    openedByHover = source === 'hover'
    pinned = source === 'click'
    setOpen(true)
}

function closeMenu() {
    clearCloseTimer()
    openedByHover = false
    pinned = false
    setOpen(false)
}

function toggleMenu() {
    if (!props.open) {
        openMenu('click')
    } else if (openedByHover) {
        // The first click pins a panel that hover already revealed.
        openedByHover = false
        pinned = true
    } else {
        closeMenu()
    }
}

function onMouseOut(event) {
    if (!root.value?.contains(event.relatedTarget)) {
        scheduleClose()
    }
}

function scheduleClose() {
    if (!openedByHover || pinned) {
        return
    }
    clearCloseTimer()
    closeTimer = setTimeout(() => {
        closeTimer = null
        if (!root.value?.contains(document.activeElement)) {
            closeMenu()
        }
    }, 150)
}

function linkElements() {
    return panel.value ? Array.from(panel.value.querySelectorAll('a[href]')) : []
}

function focusLink(position) {
    nextTick(() => {
        const links = linkElements()
        if (links.length === 0) {
            return
        }
        const index = ((position % links.length) + links.length) % links.length
        links[index]?.focus()
    })
}

function onTriggerKeydown(event) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault()
        openMenu('keyboard')
        focusLink(event.key === 'ArrowDown' ? 0 : -1)
    } else if (event.key === 'Escape' && props.open) {
        event.preventDefault()
        closeMenu()
        trigger.value?.focus()
    }
}

function onPanelKeydown(event) {
    const links = linkElements()
    const current = links.indexOf(document.activeElement)

    if (event.key === 'ArrowDown') {
        event.preventDefault()
        focusLink(current + 1)
    } else if (event.key === 'ArrowUp') {
        event.preventDefault()
        focusLink(current - 1)
    } else if (event.key === 'Home') {
        event.preventDefault()
        focusLink(0)
    } else if (event.key === 'End') {
        event.preventDefault()
        focusLink(links.length - 1)
    } else if (event.key === 'Escape') {
        event.preventDefault()
        closeMenu()
        trigger.value?.focus()
    }
}

function onFocusOut(event) {
    if (!root.value?.contains(event.relatedTarget)) {
        closeMenu()
    }
}

function onNavigate() {
    closeMenu()
    emit('navigate')
}

watch(() => props.open, (value) => {
    if (!value) {
        clearCloseTimer()
        openedByHover = false
        pinned = false
    }
})

onBeforeUnmount(clearCloseTimer)
</script>

<template>
    <li
        ref="root"
        class="nav-item nav-dropdown"
        :class="{ open, 'is-active': item.active }"
        :data-nav-key="item.key"
        @mouseenter="openMenu('hover')"
        @mouseout="onMouseOut"
        @mouseleave="onMouseOut"
        @focusin="clearCloseTimer"
        @focusout="onFocusOut"
    >
        <button
            ref="trigger"
            class="nav-trigger"
            type="button"
            aria-haspopup="true"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="panelId"
            :aria-current="item.exactActive ? 'page' : item.active ? 'true' : undefined"
            @click="toggleMenu"
            @keydown="onTriggerKeydown"
        >
            <span>{{ item.label }}</span>
            <svg class="ico" aria-hidden="true"><use href="#i-chev" /></svg>
        </button>

        <div
            ref="panel"
            :id="panelId"
            class="nav-drop"
            :class="{ 'nav-drop--end': align === 'end' }"
            :data-dropdown="item.key"
            :hidden="!open"
            @keydown="onPanelKeydown"
        >
            <p class="drop-head">{{ item.label }}</p>
            <ul class="drop-list">
                <li v-for="(child, index) in children" :key="child.key || index">
                    <a
                        v-if="child.external"
                        :href="child.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :data-nav-key="child.key"
                        @click="onNavigate"
                    >
                        <span>{{ child.label }}</span>
                        <svg class="ico" aria-hidden="true"><use href="#i-arrow" /></svg>
                    </a>
                    <Link
                        v-else
                        :href="child.url"
                        :aria-current="child.exactActive ? 'page' : undefined"
                        :data-nav-key="child.key"
                        @click="onNavigate"
                    >
                        <span>{{ child.label }}</span>
                        <svg class="ico" aria-hidden="true"><use href="#i-arrow" /></svg>
                    </Link>
                </li>
            </ul>
        </div>
    </li>
</template>
