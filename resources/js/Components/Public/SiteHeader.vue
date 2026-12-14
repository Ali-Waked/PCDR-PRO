<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import { useHeaderNavigation } from '../../Support/headerNavigation'
import {
    HEADER_VERSION,
    MOBILE_BREAKPOINT,
    SCROLL_CLOSE_THRESHOLD,
    headerCopy,
} from '../../Support/headerConstants'
import HeaderBrand from './HeaderBrand.vue'
import HeaderCtas from './HeaderCtas.vue'
import LanguageSwitch from './LanguageSwitch.vue'
import DesktopNav from './DesktopNav.vue'
import MainMenu from './MainMenu.vue'
import ThemeToggle from './ThemeToggle.vue'
import '../../../css/pcdr-desktop-nav.css'

const props = defineProps({
    brandUrl: { type: String, default: '' },
    anchorBase: { type: String, default: '' },
    partnersUrl: { type: String, default: '' },
})

const { locale, alternateUrl, site } = useI18n()
const { primary, mainLinks, headerCtas, homeLink } = useHeaderNavigation()

const copy = computed(() => headerCopy(locale.value))
// The brand is the desktop home link; the Home row stays in the mobile drawer.
const DESKTOP_HIDDEN_KEYS = ['home']
const desktopLinks = computed(() => mainLinks.value.filter(
    (item) => !DESKTOP_HIDDEN_KEYS.includes(item.key),
))
const logo = computed(() => site.value?.logo || '/assets/pcdr-homepage/logo/pcdr-prototype-logo.jpg')
const brand = computed(() => String(site.value?.name || '').trim())
const brandSub = computed(() => site.value?.region || site.value?.slogan || '')

const menuOpen = ref(false)
const openDesktopGroup = ref(null)
const menuId = 'site-main-menu'

const burger = ref(null)
const menu = ref(null)

let scrollStart = 0
let removeNavigateListener = null
let headerOffsetObserver = null

function updateHeaderOffset() {
    if (typeof window === 'undefined') return
    const root = document.querySelector('.pcdr-prototype')
    if (!root) return
    const topbar = root.querySelector('.topbar')
    const head = root.querySelector('.head')
    const topbarH = topbar ? topbar.getBoundingClientRect().height : 0
    const headH = head ? head.getBoundingClientRect().height : 0
    // Fixed header overlay: reserve topbar + pill height + small gap for inner-page offsets.
    root.style.setProperty('--topbar-h', `${Math.ceil(topbarH)}px`)
    root.style.setProperty('--header-h-real', `${Math.ceil(headH)}px`)
    root.style.setProperty('--header-offset', `${Math.ceil(topbarH + headH + 16)}px`)
}

function armScrollGuard() {
    scrollStart = typeof window === 'undefined' ? 0 : window.scrollY
}

function syncMenuOpenState(open) {
    if (typeof document === 'undefined') return
    if (open) document.documentElement.dataset.mobileMenuOpen = 'true'
    else delete document.documentElement.dataset.mobileMenuOpen
}

const burgerLabel = computed(() => {
    if (locale.value === 'ar') {
        return menuOpen.value ? 'إغلاق القائمة' : 'فتح القائمة'
    }
    return menuOpen.value ? 'Close menu' : 'Open menu'
})

function closeMenu({ restoreFocus = false } = {}) {
    if (!menuOpen.value) return
    menuOpen.value = false
    syncMenuOpenState(false)
    if (restoreFocus) {
        nextTick(() => burger.value?.focus())
    }
}

function closeAll(options = {}) {
    closeMenu(options)
    openDesktopGroup.value = null
}

function toggleMenu() {
    menuOpen.value = !menuOpen.value
    syncMenuOpenState(menuOpen.value)

    if (menuOpen.value) {
        armScrollGuard()
        openDesktopGroup.value = null
        nextTick(() => menu.value?.focusFirst?.())
    } else {
        nextTick(() => burger.value?.focus())
    }
}

function setDesktopGroup(key, value) {
    if (value) {
        armScrollGuard()
        openDesktopGroup.value = key
        return
    }

    if (openDesktopGroup.value === key) {
        openDesktopGroup.value = null
    }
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
    if (event.defaultPrevented) return
    if (event.key === 'Escape' && menuOpen.value) {
        event.preventDefault()
        closeMenu({ restoreFocus: true })
    } else if (event.key === 'Escape' && openDesktopGroup.value) {
        event.preventDefault()
        openDesktopGroup.value = null
    }
}

function onResize() {
    if (typeof window === 'undefined') return
    if (window.innerWidth >= MOBILE_BREAKPOINT && menuOpen.value) {
        closeMenu()
    }
    if (window.innerWidth < MOBILE_BREAKPOINT && openDesktopGroup.value) {
        openDesktopGroup.value = null
    }
}

function onScroll() {
    if (menuOpen.value && Math.abs(window.scrollY - scrollStart) > SCROLL_CLOSE_THRESHOLD) {
        closeMenu()
    }
    if (openDesktopGroup.value && Math.abs(window.scrollY - scrollStart) > SCROLL_CLOSE_THRESHOLD) {
        openDesktopGroup.value = null
    }
}

onMounted(() => {
    armScrollGuard()
    removeNavigateListener = router.on('navigate', () => closeAll())

    updateHeaderOffset()
    if (typeof ResizeObserver !== 'undefined') {
        headerOffsetObserver = new ResizeObserver(() => updateHeaderOffset())
        const root = document.querySelector('.pcdr-prototype')
        const topbar = root?.querySelector('.topbar')
        const head = root?.querySelector('.head')
        if (topbar) headerOffsetObserver.observe(topbar)
        if (head) headerOffsetObserver.observe(head)
    }

    document.addEventListener('click', onDocumentClick)
    document.addEventListener('keydown', onKeydown)
    window.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', onResize)
    window.addEventListener('resize', updateHeaderOffset)
})

onBeforeUnmount(() => {
    removeNavigateListener?.()
    removeNavigateListener = null

    if (headerOffsetObserver) {
        headerOffsetObserver.disconnect()
        headerOffsetObserver = null
    }

    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onKeydown)
    window.removeEventListener('resize', onResize)
    window.removeEventListener('resize', updateHeaderOffset)
    window.removeEventListener('scroll', onScroll)
    syncMenuOpenState(false)
})
</script>

<template>
    <header class="head" :data-nav-version="HEADER_VERSION">
        <div class="wrap">
            <div class="head-in">
                <div class="pill">
                    <div class="head-row head-row--top">
                        <HeaderBrand
                            :home-link="homeLink"
                            :logo="logo"
                            :brand="brand"
                            :brand-sub="brandSub"
                            :brand-url="props.brandUrl"
                            @navigate="closeAll()"
                        />

                        <div class="head-controls">
                            <ThemeToggle :locale="locale" class="theme-toggle--desktop" />
                            <LanguageSwitch
                                :locale="locale"
                                :alternate-url="alternateUrl"
                                :label="copy.language"
                                class="head-lang"
                                @navigate="closeAll()"
                            />
                            <HeaderCtas v-if="headerCtas.length" :items="headerCtas" @navigate="closeAll()" />
                        </div>

                        <button
                            ref="burger"
                            class="burger"
                            type="button"
                            :aria-expanded="menuOpen ? 'true' : 'false'"
                            :aria-controls="menuId"
                            :aria-label="burgerLabel"
                            data-testid="header-burger"
                            @click.stop="toggleMenu"
                        >
                            <svg class="m" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                            <svg class="x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                        </button>
                    </div>

                    <div class="head-row head-row--bottom">
                        <DesktopNav
                            :items="desktopLinks"
                            :label="copy.menu"
                            :open-group="openDesktopGroup"
                            @update:open="setDesktopGroup"
                            @navigate="closeAll()"
                        />
                    </div>
                </div>

                <Transition name="menu-panel">
                    <MainMenu
                        v-if="menuOpen"
                        :id="menuId"
                        ref="menu"
                        :open="menuOpen"
                        :primary="primary"
                        :locale="locale"
                        :alternate-url="alternateUrl"
                        :copy="copy"
                        @close="closeAll()"
                    />
                </Transition>
            </div>
        </div>
    </header>
</template>
