<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import ProNavDropdown from './ProNavDropdown.vue'
import { LANGUAGE_OPTIONS } from '../../Support/languageSwitcher'
import { useHeaderNavigation } from '../../Support/headerNavigation'
import { useI18n } from '../../composables/useI18n'

// Kept for compatibility with inner pages that still pass a page-derived
// anchor base. All menu links come from the shared navigation payload.
defineProps({
    brandUrl: { type: String, default: '' },
    anchorBase: { type: String, default: '' },
    partnersUrl: { type: String, default: '' },
})

const page = usePage()
const { locale, alternateUrl, site } = useI18n()
const { primary, mainLinks, actionLinks, homeLink } = useHeaderNavigation()

const copy = computed(() => (locale.value === 'ar' ? {
    menu: 'القائمة الرئيسية',
    more: 'المزيد',
    language: 'اللغة',
    arabic: 'العربية',
    english: 'English',
} : {
    menu: 'Main menu',
    more: 'More',
    language: 'Language',
    arabic: 'العربية',
    english: 'English',
}))

const logo = computed(() => site.value?.logo || '/assets/pcdr-homepage/logo/pcdr-prototype-logo.jpg')
const brand = computed(() => String(site.value?.name || '').trim())
const brandSub = computed(() => site.value?.region || site.value?.slogan || '')

const hasActions = computed(() => actionLinks.value.length > 0)
const moreMenu = computed(() => ({
    key: 'more',
    label: copy.value.more,
    children: actionLinks.value,
    active: false,
    exactActive: false,
}))

const menuOpen = ref(false)
const openGroups = ref({})
const openDesktopGroup = ref(null)
const burger = ref(null)
const menu = ref(null)

function hasChildren(item) {
    return Array.isArray(item?.children) && item.children.length > 0
}

function isGroupOpen(key) {
    return openGroups.value[key] === true
}

// Opening the drawer reveals the section matching the current route; no child
// is highlighted unless the route actually matches it.
watch(primary, (items) => {
    const activeGroup = items.find((item) => hasChildren(item) && item.active)
    openGroups.value = activeGroup ? { [activeGroup.key]: true } : {}
}, { immediate: true })

function closeMenu() {
    menuOpen.value = false
}

function closeAll() {
    closeMenu()
    openDesktopGroup.value = null
}

function toggleMenu() {
    menuOpen.value = !menuOpen.value
}

function toggleGroup(key) {
    const next = {}
    if (!isGroupOpen(key)) {
        next[key] = true
    }
    openGroups.value = next
}

function setDesktopGroup(key, value) {
    openDesktopGroup.value = value ? key : null
}

function onDocumentClick(event) {
    const target = event.target

    if (menuOpen.value && !menu.value?.contains(target) && !burger.value?.contains(target)) {
        closeMenu()
    }
    if (openDesktopGroup.value && !target?.closest?.('.nav-item')) {
        openDesktopGroup.value = null
    }
}

function onKeydown(event) {
    if (event.defaultPrevented) {
        return
    }
    if (event.key === 'Escape' && menuOpen.value) {
        closeMenu()
        burger.value?.focus()
    } else if (event.key === 'Escape' && openDesktopGroup.value) {
        openDesktopGroup.value = null
    }
}

function onResize() {
    if (window.innerWidth >= 1024 && menuOpen.value) {
        closeMenu()
    }
    if (window.innerWidth < 1024 && openDesktopGroup.value) {
        openDesktopGroup.value = null
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick)
    document.addEventListener('keydown', onKeydown)
    window.addEventListener('resize', onResize)
})
onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onKeydown)
    window.removeEventListener('resize', onResize)
})
</script>

<template>
    <header class="head">
        <div class="wrap">
            <div class="head-in">
                <div class="pill">
                    <Link class="brand" :href="homeLink.url" data-nav-key="home" @click="closeAll">
                        <span class="logo">
                            <img :src="logo" alt="" width="56" height="56">
                        </span>
                        <span class="brand-t">
                            <b>{{ brand }}</b>
                            <small>{{ brandSub }}</small>
                        </span>
                    </Link>

                    <nav class="desktop-nav" :aria-label="copy.menu">
                        <ul class="nav-list">
                            <template v-for="(item, index) in mainLinks" :key="item.key">
                                <ProNavDropdown
                                    v-if="hasChildren(item)"
                                    :item="item"
                                    :open="openDesktopGroup === item.key"
                                    :align="index >= mainLinks.length - 2 ? 'end' : 'start'"
                                    @update:open="(value) => setDesktopGroup(item.key, value)"
                                    @navigate="closeAll"
                                />
                                <li v-else class="nav-item" :class="{ 'is-active': item.active }" :data-nav-key="item.key">
                                    <a
                                        v-if="item.external"
                                        class="nav-link"
                                        :href="item.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        :class="{ on: item.active }"
                                        :data-nav-key="item.key"
                                    >{{ item.label }}</a>
                                    <Link
                                        v-else
                                        class="nav-link"
                                        :href="item.url"
                                        :class="{ on: item.active }"
                                        :aria-current="item.exactActive ? 'page' : undefined"
                                        :data-nav-key="item.key"
                                        @click="closeAll"
                                    >{{ item.label }}</Link>
                                </li>
                            </template>

                            <ProNavDropdown
                                v-if="hasActions"
                                class="nav-more"
                                :item="moreMenu"
                                :open="openDesktopGroup === 'more'"
                                align="end"
                                @update:open="(value) => setDesktopGroup('more', value)"
                                @navigate="closeAll"
                            />
                        </ul>
                    </nav>

                    <div class="nav-actions">
                        <div class="lang-switch" role="group" :aria-label="copy.language">
                            <a
                                v-for="option in LANGUAGE_OPTIONS"
                                :key="option.code"
                                :href="alternateUrl(option.code)"
                                :lang="option.lang"
                                :hreflang="option.lang"
                                :aria-label="`${option.label} — ${option.ariaLabel}`"
                                :aria-current="locale === option.code ? 'page' : undefined"
                                @click="closeAll"
                            >{{ option.label }}</a>
                        </div>
                        <template v-for="item in actionLinks" :key="item.key">
                            <a
                                v-if="item.external"
                                class="cta"
                                :class="item.key === 'complaints' ? 'cta--complaints' : 'cta--contact'"
                                :href="item.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                :data-nav-key="item.key"
                            >{{ item.label }}</a>
                            <Link
                                v-else
                                class="cta"
                                :class="item.key === 'complaints' ? 'cta--complaints' : 'cta--contact'"
                                :href="item.url"
                                :aria-current="item.exactActive ? 'page' : undefined"
                                :data-nav-key="item.key"
                                @click="closeAll"
                            >{{ item.label }}</Link>
                        </template>
                    </div>

                    <button
                        ref="burger"
                        class="burger"
                        type="button"
                        :aria-expanded="menuOpen ? 'true' : 'false'"
                        aria-controls="menu"
                        :aria-label="copy.menu"
                        @click.stop="toggleMenu"
                    >
                        <svg class="m" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                        <svg class="x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <nav
                    ref="menu"
                    class="menu"
                    id="menu"
                    :hidden="!menuOpen"
                    :aria-label="copy.menu"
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
                            :aria-controls="`mobile-sub-${item.key}`"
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

                        <ul v-if="hasChildren(item)" class="sub" :id="`mobile-sub-${item.key}`">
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
                            <div class="mi-h lang-row" role="group" aria-label="Language / اللغة">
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
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </header>
</template>
