<script setup>
import { nextTick, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { LANGUAGE_OPTIONS } from '../../Support/languageSwitcher'
import ThemeToggle from './ThemeToggle.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    id: { type: String, default: 'site-main-menu' },
    primary: { type: Array, default: () => [] },
    locale: { type: String, default: 'ar' },
    alternateUrl: { type: Function, required: true },
    copy: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const root = ref(null)
const openGroups = ref({})
const page = usePage()

function hasChildren(item) {
    return Array.isArray(item?.children) && item.children.length > 0
}

function isGroupOpen(key) {
    return openGroups.value[key] === true
}

function normalizePath(value) {
    if (typeof value !== 'string' || value === '') {
        return '/'
    }

    try {
        return new URL(value, 'https://pcdr.test').pathname.replace(/\/+$/, '') || '/'
    } catch {
        return value.replace(/\/+$/, '') || '/'
    }
}

function isHomePath(path) {
    const normalized = normalizePath(path)
    return normalized === '/ar' || normalized === '/en' || normalized === '/'
}

function activeChildGroup(items) {
    const currentPath = normalizePath(page.url || '/')

    // Never auto-expand on the home page; only exact child route matches qualify.
    if (isHomePath(currentPath)) {
        return null
    }

    return items.find((item) => hasChildren(item)
        && item.children.some((child) => child?.exactActive === true || (
            !child?.external
            && typeof child?.url === 'string'
            && child.url !== ''
            && child.url !== '#'
            && normalizePath(child.url) === currentPath
        )))
}

function syncOpenGroups() {
    const activeGroup = props.open ? activeChildGroup(props.primary) : null
    openGroups.value = activeGroup ? { [activeGroup.key]: true } : {}
}

// Collapsed by default. When the menu opens, expand only the group whose child
// exactly matches the current route (never on the home page). Reset on close.
watch(() => props.open, () => {
    syncOpenGroups()
}, { immediate: true })

function closeMenu() {
    emit('close')
}

function toggleGroup(key) {
    const next = {}
    if (!isGroupOpen(key)) {
        next[key] = true
    }
    openGroups.value = next
}

function focusables() {
    if (!root.value) return []
    return Array.from(
        root.value.querySelectorAll(
            'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter((el) => !el.hasAttribute('hidden') && el.offsetParent !== null)
}

function focusFirst() {
    nextTick(() => {
        const items = focusables()
        if (items.length > 0) items[0].focus()
    })
}

function onKeydown(event) {
    if (!props.open || event.key !== 'Tab') return
    const items = focusables()
    if (items.length === 0) return
    const first = items[0]
    const last = items[items.length - 1]
    const active = document.activeElement

    if (event.shiftKey) {
        if (active === first || !root.value?.contains(active)) {
            event.preventDefault()
            last.focus()
        }
    } else if (active === last) {
        event.preventDefault()
        first.focus()
    }
}

defineExpose({
    contains(target) {
        return root.value?.contains(target) ?? false
    },
    focusFirst,
    el: root,
})
</script>

<template>
    <nav
        ref="root"
        :id="id"
        class="menu"
        :class="{ 'is-open': open }"
        :hidden="!open"
        :aria-label="copy.menu"
        @keydown="onKeydown"
    >
        <div
            v-for="(item, index) in primary"
            :key="item.key || index"
            class="mi"
            :class="{ open: hasChildren(item) && isGroupOpen(item.key), active: item.active }"
            :data-nav-key="item.key"
        >
            <button
                v-if="hasChildren(item)"
                class="mi-h"
                type="button"
                :aria-expanded="isGroupOpen(item.key) ? 'true' : 'false'"
                :aria-controls="`main-sub-${item.key}`"
                :aria-current="item.exactActive ? 'page' : item.active ? 'true' : undefined"
                @click="toggleGroup(item.key)"
            >
                <span>{{ item.label }}</span>
                <svg class="ico" aria-hidden="true"><use href="#i-chev" /></svg>
            </button>
            <a
                v-else-if="item.external"
                class="mi-h"
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                @click="closeMenu"
            >{{ item.label }}</a>
            <Link
                v-else
                class="mi-h"
                :href="item.url"
                :class="{ on: item.active }"
                :aria-current="item.exactActive ? 'page' : undefined"
                @click="closeMenu"
            >{{ item.label }}</Link>

            <ul v-if="hasChildren(item)" class="sub" :id="`main-sub-${item.key}`">
                <li v-for="(child, childIndex) in item.children" :key="child.key || childIndex">
                    <a
                        v-if="child.external"
                        :href="child.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="closeMenu"
                    >{{ child.label }}</a>
                    <Link
                        v-else
                        :href="child.url"
                        :class="{ on: child.active }"
                        :aria-current="child.exactActive ? 'page' : undefined"
                        :data-nav-key="child.key"
                        @click="closeMenu"
                    >{{ child.label }}</Link>
                </li>
            </ul>
        </div>

        <div class="menu-foot">
            <div class="mi">
                <div class="mi-h menu-controls-row">
                    <div class="lang-row" role="group" aria-label="Language / اللغة">
                        <a
                            v-for="option in LANGUAGE_OPTIONS"
                            :key="option.code"
                            :href="alternateUrl(option.code)"
                            :lang="option.lang"
                            :hreflang="option.lang"
                            :aria-label="`${option.label} — ${option.ariaLabel}`"
                            :aria-current="locale === option.code ? 'page' : undefined"
                            @click="closeMenu"
                        >{{ option.code === 'ar' ? copy.arabic : copy.english }}</a>
                    </div>
                    <ThemeToggle :locale="locale" class="theme-toggle--mobile" />
                </div>
            </div>
        </div>
    </nav>
</template>
