<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import { useHeaderNavigation } from '../../Support/headerNavigation'
import {
    FULL_HEADER_BREAKPOINT,
    HEADER_VERSION,
    MOBILE_BREAKPOINT,
    SCROLL_CLOSE_THRESHOLD,
    headerCopy,
} from '../../Support/headerConstants'
import HeaderBrand from './HeaderBrand.vue'
import HeaderCtas from './HeaderCtas.vue'
import LanguageSwitch from './LanguageSwitch.vue'
import MobileMenu from './MobileMenu.vue'
import DesktopNav from './DesktopNav.vue'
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
// The brand itself is the home link; every other primary menu row comes from
// the same editable menu payload and stays visible on desktop.
const DESKTOP_HIDDEN_KEYS = ['home']
const desktopLinks = computed(() => mainLinks.value.filter(
    (item) => !DESKTOP_HIDDEN_KEYS.includes(item.key),
))
const logo = computed(() => site.value?.logo || '/assets/pcdr-homepage/logo/pcdr-prototype-logo.jpg')
const brand = computed(() => String(site.value?.name || '').trim())
const brandSub = computed(() => site.value?.region || site.value?.slogan || '')

const menuOpen = ref(false)
const openDesktopGroup = ref(null)
const compactCtas = ref(false)

const burger = ref(null)
const menu = ref(null)

let scrollStart = 0
let compactQuery = null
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

function syncCompact(event) {
    compactCtas.value = event.matches
}

function armScrollGuard() {
    scrollStart = typeof window === 'undefined' ? 0 : window.scrollY
}

function syncMenuOpenState(open) {
    if (typeof document === 'undefined') return
    if (open) document.documentElement.dataset.mobileMenuOpen = 'true'
    else delete document.documentElement.dataset.mobileMenuOpen
}

function closeMenu() {
    menuOpen.value = false
    syncMenuOpenState(false)
}

function closeAll() {
    closeMenu()
    openDesktopGroup.value = null
}

function toggleMenu() {
    menuOpen.value = !menuOpen.value
    syncMenuOpenState(menuOpen.value)

    if (menuOpen.value) {
        armScrollGuard()
        openDesktopGroup.value = null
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
    if (event.defaultPrevented) {
        return
    }

    if (event.key === 'Escape' && menuOpen.value) {
        event.preventDefault()
        closeAll()
        burger.value?.focus()
    } else if (event.key === 'Escape' && openDesktopGroup.value) {
        event.preventDefault()
        openDesktopGroup.value = null
    }
}

function onResize() {
    if (window.innerWidth >= FULL_HEADER_BREAKPOINT && menuOpen.value) {
        closeMenu()
    }
    if (window.innerWidth < MOBILE_BREAKPOINT && openDesktopGroup.value) {
        openDesktopGroup.value = null
    }
}

function onScroll() {
    if (Math.abs(window.scrollY - scrollStart) > SCROLL_CLOSE_THRESHOLD) {
        closeAll()
    }
}

onMounted(() => {
    armScrollGuard()
    removeNavigateListener = router.on('navigate', closeAll)

    if (typeof window.matchMedia === 'function') {
        compactQuery = window.matchMedia(`(min-width: ${MOBILE_BREAKPOINT}px) and (max-width: ${FULL_HEADER_BREAKPOINT - 1}px)`)
        compactCtas.value = compactQuery.matches

        if (typeof compactQuery.addEventListener === 'function') {
            compactQuery.addEventListener('change', syncCompact)
        } else {
            compactQuery.addListener(syncCompact)
        }
    }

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
    window.addEventListener('resize', onResize)
    window.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', updateHeaderOffset)
})

onBeforeUnmount(() => {
    removeNavigateListener?.()
    removeNavigateListener = null

    if (compactQuery) {
        if (typeof compactQuery.removeEventListener === 'function') {
            compactQuery.removeEventListener('change', syncCompact)
        } else {
            compactQuery.removeListener(syncCompact)
        }
    }

    if (headerOffsetObserver) {
        headerOffsetObserver.disconnect()
        headerOffsetObserver = null
    }

    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onKeydown)
    window.removeEventListener('resize', onResize)
    window.removeEventListener('resize', updateHeaderOffset)
    window.removeEventListener('scroll', onScroll)
})
</script>

<template>
    <header class="head" :data-nav-version="HEADER_VERSION">
        <div class="wrap">
            <div class="head-in">
                <div class="pill">
                    <HeaderBrand
                        :home-link="homeLink"
                        :logo="logo"
                        :brand="brand"
                        :brand-sub="brandSub"
                        :brand-url="props.brandUrl"
                        @navigate="closeAll"
                    />

                    <DesktopNav
                        :items="desktopLinks"
                        :label="copy.menu"
                        :open-group="openDesktopGroup"
                        data-testid="site-desktop-nav"
                        @update:open="setDesktopGroup"
                        @navigate="closeAll"
                    />

                    <div class="nav-actions">
                        <ThemeToggle :locale="locale" class="theme-toggle--desktop" />
                        <LanguageSwitch
                            :locale="locale"
                            :alternate-url="alternateUrl"
                            :label="copy.language"
                            @navigate="closeAll"
                        />
                        <HeaderCtas v-if="headerCtas.length" :items="headerCtas" @navigate="closeAll" />
                    </div>

                    <button
                        ref="burger"
                        class="burger"
                        type="button"
                        :aria-expanded="menuOpen ? 'true' : 'false'"
                        aria-controls="menu"
                        :aria-label="copy.menu"
                        data-testid="header-burger"
                        @click.stop="toggleMenu"
                    >
                        <svg class="m" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                        <svg class="x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <MobileMenu
                    ref="menu"
                    :open="menuOpen"
                    :primary="primary"
                    :cta-items="headerCtas"
                    :show-compact-ctas="compactCtas"
                    :locale="locale"
                    :alternate-url="alternateUrl"
                    :copy="copy"
                    @close="closeAll"
                />
            </div>
        </div>
    </header>
</template>
