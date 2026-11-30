<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { DROPDOWN_CLOSE_DELAY, DROPDOWN_OPEN_DELAY } from '../../Support/headerConstants'

const props = defineProps({
    item: { type: Object, required: true },
    open: { type: Boolean, default: false },
    idPrefix: { type: String, default: 'desktop' },
    align: { type: String, default: 'start' },
    openDelay: { type: Number, default: DROPDOWN_OPEN_DELAY },
    closeDelay: { type: Number, default: DROPDOWN_CLOSE_DELAY },
})

const emit = defineEmits(['update:open', 'navigate'])

const root = ref(null)
const trigger = ref(null)
const panel = ref(null)
const alignOverride = ref(null)

let openTimer = null
let closeTimer = null
let openedByHover = false
let pinned = false

const panelId = computed(() => `${props.idPrefix}-sub-${props.item.key}`)
const children = computed(() => (Array.isArray(props.item.children) ? props.item.children : []))
const effectiveAlign = computed(() => alignOverride.value ?? props.align)
const panelStyle = computed(() => (effectiveAlign.value === 'end'
    ? { insetInlineStart: 'auto', insetInlineEnd: '0', maxWidth: 'min(320px, calc(100vw - 24px))' }
    : { insetInlineStart: '0', insetInlineEnd: 'auto', maxWidth: 'min(320px, calc(100vw - 24px))' }))

function clearOpenTimer() {
    if (openTimer !== null) {
        clearTimeout(openTimer)
        openTimer = null
    }
}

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

function measurePanel() {
    if (typeof window === 'undefined' || !root.value || !panel.value) {
        return
    }

    const rootRect = root.value.getBoundingClientRect()
    const width = panel.value.getBoundingClientRect().width || 260
    const viewport = document.documentElement.clientWidth || window.innerWidth
    const rtl = document.documentElement.dir === 'rtl'
    const startLeft = rtl ? rootRect.right - width : rootRect.left
    const endLeft = rtl ? rootRect.left : rootRect.right - width
    const fits = (alignment) => {
        const left = alignment === 'start' ? startLeft : endLeft
        return left >= 8 && left + width <= viewport - 8
    }

    if (!fits(props.align)) {
        alignOverride.value = fits('start') ? 'start' : fits('end') ? 'end' : props.align
    }
}

function openMenu(source = 'manual') {
    clearCloseTimer()

    if (source === 'hover') {
        openedByHover = true
        pinned = false
        clearOpenTimer()
        openTimer = window.setTimeout(() => {
            openTimer = null
            setOpen(true)
        }, props.openDelay)
        return
    }

    clearOpenTimer()
    openedByHover = false
    pinned = source === 'click' || source === 'keyboard'
    setOpen(true)
}

function closeMenu() {
    clearOpenTimer()
    clearCloseTimer()
    openedByHover = false
    pinned = false
    setOpen(false)
}

function toggleMenu(source = 'click') {
    if (!props.open) {
        openMenu(source)
        return
    }

    if (openedByHover && source !== 'hover') {
        openedByHover = false
        pinned = true
        clearCloseTimer()
        return
    }

    closeMenu()
}

function scheduleClose() {
    if (!openedByHover || pinned) {
        return
    }

    clearCloseTimer()
    closeTimer = window.setTimeout(() => {
        closeTimer = null
        if (!root.value?.contains(document.activeElement)) {
            closeMenu()
        }
    }, props.closeDelay)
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
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault()
        toggleMenu('keyboard')
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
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
    emit('navigate')
}

watch(() => props.open, (value) => {
    if (value) {
        alignOverride.value = null
        nextTick(measurePanel)
        return
    }

    clearOpenTimer()
    clearCloseTimer()
    openedByHover = false
    pinned = false
})

onBeforeUnmount(() => {
    clearOpenTimer()
    clearCloseTimer()
})
</script>

<template>
    <li
        ref="root"
        class="nav-item nav-dropdown"
        :class="{ open, 'is-active': item.active }"
        :data-nav-key="item.key"
        @mouseenter="openMenu('hover')"
        @mouseout="scheduleClose"
        @mouseleave="scheduleClose"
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
            @click="toggleMenu('click')"
            @keydown="onTriggerKeydown"
        >
            <span>{{ item.label }}</span>
            <svg class="ico" aria-hidden="true"><use href="#i-chev" /></svg>
        </button>

        <div
            ref="panel"
            :id="panelId"
            class="nav-drop"
            :class="{ 'nav-drop--end': effectiveAlign === 'end' }"
            :style="panelStyle"
            :data-dropdown="item.key"
            role="group"
            :aria-label="item.label"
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
