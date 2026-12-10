<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import { useTopbarPopover } from '../../composables/useTopbarPopover'
import UiIcon from './UiIcon.vue'

const { page, locale, alternateUrl } = useI18n()
const { activeTopbarPopover, claim, release } = useTopbarPopover('language')

const MENU_ID = 'pc-language-menu'

const options = [
    { code: 'ar', name: 'العربية', codeLabel: 'AR', lang: 'ar' },
    { code: 'en', name: 'English', codeLabel: 'EN', lang: 'en' },
]

const root = ref(null)
const trigger = ref(null)
const menu = ref(null)
const rowRefs = ref([])
const open = ref(false)

const currentCode = computed(() => locale.value === 'ar' ? 'EN' : 'ع')
const switchLabel = computed(() => locale.value === 'ar' ? 'English' : 'العربية')
const tooltip = computed(() => locale.value === 'ar' ? 'Switch to English' : 'التبديل إلى العربية')

function rowRef(element, index) {
    if (element) {
        rowRefs.value[index] = element
    }
}

function focusRow(index) {
    const rows = rowRefs.value.filter(Boolean)
    if (! rows.length) {
        return
    }

    const normalized = ((index % rows.length) + rows.length) % rows.length
    rows[normalized]?.focus()
}

function activeIndex() {
    return options.findIndex((option) => option.code === locale.value)
}

async function openMenu(focusMenu = false) {
    if (open.value) {
        if (focusMenu) {
            await nextTick()
            focusRow(Math.max(0, activeIndex()))
        }
        return
    }

    open.value = true
    claim()

    if (focusMenu) {
        await nextTick()
        focusRow(Math.max(0, activeIndex()))
    }
}

function closeMenu(returnFocus = false) {
    if (! open.value) {
        return
    }

    open.value = false
    release()
    rowRefs.value = []

    if (returnFocus) {
        nextTick(() => trigger.value?.focus?.())
    }
}

function toggle() {
    if (open.value) {
        closeMenu()
        return
    }

    openMenu()
}

function select(code) {
    if (code === locale.value) {
        closeMenu(true)
        return
    }

    closeMenu()
    router.visit(alternateUrl(code), {
        preserveScroll: true,
        preserveState: false,
    })
}

function onTriggerKeydown(event) {
    if (! ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        return
    }

    event.preventDefault()
    openMenu(true)
}

function onRowKeydown(event, index) {
    const key = event.key === 'Spacebar' ? ' ' : event.key

    if (key === 'Escape') {
        event.preventDefault()
        closeMenu(true)
        return
    }

    if (key === ' ' || key === 'Enter') {
        event.preventDefault()
        select(options[index].code)
        return
    }

    let target = null
    if (key === 'ArrowDown') {
        target = index + 1
    } else if (key === 'ArrowUp') {
        target = index - 1
    } else if (key === 'Home') {
        target = 0
    } else if (key === 'End') {
        target = options.length - 1
    }

    if (target !== null) {
        event.preventDefault()
        focusRow(target)
    }
}

function onDocumentClick(event) {
    if (open.value && root.value && ! root.value.contains(event.target)) {
        closeMenu(true)
    }
}

function onDocumentKeydown(event) {
    if (open.value && event.key === 'Escape') {
        event.preventDefault()
        closeMenu(true)
    }
}

watch(open, (isOpen) => {
    if (isOpen) {
        claim()
    } else {
        release()
    }
})

watch(activeTopbarPopover, (id) => {
    if (open.value && id && id !== 'language') {
        open.value = false
        rowRefs.value = []
    }
})

watch(() => page.url, () => closeMenu())

onMounted(() => {
    document.addEventListener('click', onDocumentClick)
    document.addEventListener('keydown', onDocumentKeydown)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onDocumentKeydown)
    release()
})
</script>

<template>
    <div ref="root" class="pc-language" :dir="page.props.direction || undefined">
        <button
            ref="trigger"
            type="button"
            class="pc-icon-button pc-language__trigger"
            data-language-trigger
            :aria-label="tooltip"
            :title="tooltip"
            aria-haspopup="menu"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="MENU_ID"
            :class="{ 'is-open': open }"
            @click="toggle"
            @keydown="onTriggerKeydown"
        >
            <UiIcon name="globe" :size="20" />
            <span class="pc-language__code">{{ currentCode }}</span>
        </button>

        <div
            v-if="open"
            :id="MENU_ID"
            ref="menu"
            class="pc-topbar-popover pc-language__menu"
            role="menu"
            data-language-menu
            :aria-label="tooltip"
        >
            <button
                v-for="(option, index) in options"
                :key="option.code"
                :ref="(element) => rowRef(element, index)"
                type="button"
                class="pc-language__row"
                role="menuitemradio"
                :aria-checked="option.code === locale ? 'true' : 'false'"
                :data-language-code="option.code"
                :class="{ 'is-active': option.code === locale }"
                @click="select(option.code)"
                @keydown="onRowKeydown($event, index)"
            >
                <span class="pc-language__name" :lang="option.lang">{{ option.name }}</span>
                <span class="pc-language__markers">
                    <UiIcon v-if="option.code === locale" name="check" :size="16" />
                    <span class="pc-language__row-code">{{ option.codeLabel }}</span>
                </span>
            </button>
        </div>
    </div>
</template>
