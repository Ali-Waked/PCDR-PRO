<script setup>
import { computed, onBeforeUnmount, onMounted, ref, toRef, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import { useDashboardMeta } from '../../composables/useDashboardMeta'
import { useTopbarPopover } from '../../composables/useTopbarPopover'
import LanguageMenu from './LanguageMenu.vue'
import ThemeSelector from './ThemeSelector.vue'
import AdminHintBox from './AdminHintBox.vue'
import PageHeader from './PageHeader.vue'
import UiIcon from './UiIcon.vue'
import IconInput from '../Ui/IconInput.vue'
import NotificationBell from './NotificationBell.vue'
import AdminToastProvider from './AdminToastProvider.vue'

const props = defineProps({
    mode: { type: String, default: 'admin' },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    eyebrow: { type: String, default: '' },
    titleKey: { type: String, default: '' },
    subtitleKey: { type: String, default: '' },
    eyebrowKey: { type: String, default: '' },
    showHeader: { type: Boolean, default: true },
    hint: { type: String, default: '' },
    breadcrumb: { type: Array, default: () => [] },
})

const { page, t, localPath, direction, locale, site } = useI18n()

const mobileOpen = ref(false)
const collapsed = ref(false)
const userMenuOpen = ref(false)
const navSearch = ref('')
const toggleRef = ref(null)
const drawerRef = ref(null)
const userMenuRef = ref(null)
const isDesktop = ref(true)
const contentGroupOpen = ref(true)
const { activeTopbarPopover, claim: claimTopbarPopover, release: releaseTopbarPopover } = useTopbarPopover('user')
let mql = null
let onMql = null

const isCms = computed(() => props.mode === 'cms')
const brandLogo = computed(() => site.value?.logo || '/assets/pcdr-homepage/logo/pcdr-logo.png')
const brandName = computed(() => site.value?.shortName || 'PCDR')
const workspaceLabel = computed(() => t(isCms.value ? 'ui.dashboard_content_studio' : 'ui.dashboard'))
const user = computed(() => page.props.auth?.user ?? {})
const canViewNotifications = computed(() => {
    const permissions = Array.isArray(page.props.auth?.permissions) ? page.props.auth.permissions : []
    return permissions.includes('*') || permissions.includes('notifications.view')
})
const currentPath = computed(() => (page.url || '').split('?')[0])
const initials = computed(() => {
    const name = String(user.value.name || '').trim()
    return name ? name.split(/\s+/).slice(0, 2).map((part) => part[0]?.toUpperCase() || '').join('') : '?'
})
const userTriggerLabel = computed(() => {
    const label = [user.value.name, user.value.email].filter(Boolean).join(' ')
    return label || t('ui.dashboard_profile')
})
const {
    title: headerTitle,
    subtitle: headerSubtitle,
    eyebrow: headerEyebrow,
    breadcrumb: pageBreadcrumb,
} = useDashboardMeta({
    title: toRef(props, 'title'),
    titleKey: toRef(props, 'titleKey'),
    subtitle: toRef(props, 'subtitle'),
    subtitleKey: toRef(props, 'subtitleKey'),
    eyebrow: toRef(props, 'eyebrow'),
    eyebrowKey: toRef(props, 'eyebrowKey'),
    breadcrumb: toRef(props, 'breadcrumb'),
})
const pageTitle = computed(() => headerTitle.value || t('ui.dashboard'))
const homePath = computed(() => isCms.value ? localPath('cms') : localPath('dashboard'))

const iconFor = {
    dashboard: 'layout',
    users: 'users',
    roles: 'shield',
    permissions: 'shield',
    audit_logs: 'history',
    audit_archives: 'history',
    settings: 'settings',
    platform_settings: 'settings',
    cms_dashboard: 'layout',
    pillars: 'layers',
    board: 'board',
    board_terms: 'board',
    board_members: 'board',
    news: 'newspaper',
    media: 'image',
    navigation: 'link',
    homepage: 'home',
    inquiries: 'mail',
    notifications: 'bell',
    email_templates: 'template',
    cms_settings: 'settings',
    vision_mission: 'eye',
    projects: 'folder',
    localization: 'globe',
    seo: 'search',
}

function navigationHref(path) {
    return isCms.value ? localPath(String(path).replace(/^\//, '')) : localPath(String(path))
}

function navigationItem(item, overrides = {}) {
    const source = { ...item, ...overrides }
    const href = navigationHref(source.path)
    const activePaths = (item.active_paths ?? []).map(navigationHref)

    return {
        ...source,
        href,
        icon: iconFor[source.key] ?? 'file',
        active: currentPath.value === href
            || (href !== homePath.value && currentPath.value.startsWith(`${href}/`))
            || activePaths.some((path) => currentPath.value === path || currentPath.value.startsWith(`${path}/`)),
    }
}

const navigationGroups = computed(() => {
    const term = navSearch.value.trim().toLowerCase()

    return (page.props.adminNavigation ?? []).map((group) => {
        const items = []

        for (const item of group.items) {
            const aliases = item.search_aliases ?? []
            const labelMatches = !term || String(item.label ?? '').toLowerCase().includes(term)

            if (labelMatches) {
                items.push(navigationItem(item))
            }

            if (!term) {
                continue
            }

            aliases.forEach((alias, index) => {
                if (!String(alias.label ?? '').toLowerCase().includes(term)) {
                    return
                }

                items.push(navigationItem(item, {
                    key: `${item.key}-alias-${index}`,
                    label: alias.label,
                    path: alias.path,
                    active_paths: [alias.path],
                }))
            })
        }

        return { ...group, items }
    }).filter((group) => group.items.length)
})

function hrefFor(path) {
    return isCms.value ? localPath(path.replace(/^\//, '')) : localPath(path)
}

function logout() {
    if (isCms.value) {
        router.post(hrefFor('cms/logout'))
    } else {
        router.post(hrefFor('logout'))
    }
}

function closeNav() {
    mobileOpen.value = false
    requestAnimationFrame(() => toggleRef.value?.focus?.())
}

function focusables() {
    const root = drawerRef.value
    if (! root) {
        return []
    }

    return [...root.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),[tabindex]:not([tabindex="-1"])')]
        .filter((element) => ! element.closest('[inert]'))
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        if (userMenuOpen.value) {
            userMenuOpen.value = false
            return
        }
        if (mobileOpen.value && ! isDesktop.value) {
            closeNav()
        }
        return
    }

    if (event.key !== 'Tab' || ! mobileOpen.value || isDesktop.value) {
        return
    }

    const items = focusables()
    if (! items.length) {
        event.preventDefault()
        return
    }

    const first = items[0]
    const last = items[items.length - 1]

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
    } else if (! event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}

function onDocumentClick(event) {
    if (userMenuOpen.value && userMenuRef.value && !userMenuRef.value.contains(event.target)) {
        userMenuOpen.value = false
    }
}

watch(() => page.url, () => {
    mobileOpen.value = false
    userMenuOpen.value = false
})

watch(userMenuOpen, (isOpen) => {
    if (isOpen) {
        claimTopbarPopover()
    } else {
        releaseTopbarPopover()
    }
})

watch(activeTopbarPopover, (id) => {
    if (userMenuOpen.value && id && id !== 'user') {
        userMenuOpen.value = false
    }
})

watch(navSearch, (value) => {
    if (value.trim()) {
        contentGroupOpen.value = true
    }
})

watch(collapsed, (value) => {
    if (value) {
        contentGroupOpen.value = true
    }
})

watch([locale, direction], ([loc, dir]) => {
    document.documentElement.lang = loc === 'ar' ? 'ar' : 'en'
    document.documentElement.dir = dir
    document.documentElement.dataset.locale = loc
}, { immediate: true })

watch(mobileOpen, (open) => {
    document.body.style.overflow = open && ! isDesktop.value ? 'hidden' : ''
    if (open && ! isDesktop.value) {
        requestAnimationFrame(() => {
            const items = focusables()
            ;(items[0] || drawerRef.value)?.focus?.()
        })
    }
})

onMounted(() => {
    mql = window.matchMedia('(min-width: 1100px)')
    isDesktop.value = mql.matches
    onMql = (event) => {
        isDesktop.value = event.matches
        if (event.matches) mobileOpen.value = false
        document.body.style.overflow = mobileOpen.value && ! event.matches ? 'hidden' : ''
    }
    mql.addEventListener?.('change', onMql)
    document.addEventListener('keydown', onKeydown)
    document.addEventListener('click', onDocumentClick)
})

onBeforeUnmount(() => {
    mql?.removeEventListener?.('change', onMql)
    document.removeEventListener('keydown', onKeydown)
    document.removeEventListener('click', onDocumentClick)
    document.body.style.overflow = ''
})
</script>

<template>
    <div class="pc-app" :class="{ 'is-collapsed': collapsed && isDesktop }" :dir="direction">
        <Head :title="pageTitle" />
        <a href="#pc-main" class="skip-link">{{ t('ui.skip_to_content') }}</a>

        <AdminToastProvider>
        <div class="pc-shell">
            <button v-if="mobileOpen" class="pc-scrim" type="button" :aria-label="t('ui.dashboard_close_navigation')" @click="closeNav" />

            <aside
                id="pc-navigation"
                ref="drawerRef"
                class="pc-sidebar"
                :class="{ 'is-open': mobileOpen }"
                :role="mobileOpen && !isDesktop ? 'dialog' : undefined"
                :aria-modal="mobileOpen && !isDesktop ? 'true' : undefined"
                :aria-label="t('ui.dashboard_navigation')"
                :tabindex="mobileOpen && !isDesktop ? -1 : undefined"
            >
                <Link :href="homePath" class="pc-brand" @click="closeNav">
                    <img class="pc-brand__logo" :src="brandLogo" alt="" aria-hidden="true" width="46" height="46">
                    <span class="pc-brand__copy">
                        <span class="pc-brand__name">{{ brandName }}</span>
                        <span class="pc-brand__tagline">{{ workspaceLabel }}</span>
                    </span>
                </Link>

                <div class="pc-sidebar__scroll">
                    <IconInput
                        v-model="navSearch"
                        class="pc-nav-find mb-3"
                        leading-icon="search"
                        search
                        clearable
                        :label="t('ui.dashboard_search_navigation')"
                        :placeholder="t('ui.dashboard_search_navigation')"
                    />

                    <div v-for="group in navigationGroups" :key="group.key" class="pc-nav-section">
                        <button
                            v-if="group.key === 'content'"
                            type="button"
                            class="pc-nav-label pc-nav-label--toggle"
                            :aria-expanded="contentGroupOpen ? 'true' : 'false'"
                            aria-controls="pc-nav-group-content"
                            @click="contentGroupOpen = !contentGroupOpen"
                        >
                            <span>{{ group.label }}</span>
                            <UiIcon
                                name="chevronDown"
                                :size="14"
                                class="pc-nav-label__chevron"
                                :class="{ 'is-open': contentGroupOpen }"
                            />
                        </button>
                        <p v-else class="pc-nav-label">{{ group.label }}</p>
                        <nav
                            v-show="group.key !== 'content' || contentGroupOpen"
                            class="pc-nav-list"
                            :id="group.key === 'content' ? 'pc-nav-group-content' : undefined"
                            :aria-label="group.label"
                            :inert="group.key === 'content' && !contentGroupOpen ? true : undefined"
                        >
                            <Link
                                v-for="item in group.items"
                                :key="item.key"
                                :href="item.href"
                                class="pc-nav-item"
                                :class="{ 'is-active': item.active }"
                                :aria-current="item.active ? 'page' : undefined"
                                @click="closeNav"
                            >
                                <span class="pc-nav-item__icon"><UiIcon :name="item.icon" :size="18" /></span>
                                <span class="pc-nav-item__label">{{ item.label }}</span>
                            </Link>
                        </nav>
                    </div>
                </div>

            </aside>

            <div class="pc-main">
                <header class="pc-topbar" :inert="mobileOpen && !isDesktop">
                    <div class="pc-topbar__lead">
                        <button
                            ref="toggleRef"
                            type="button"
                            class="pc-icon-button shrink-0 size-11 aspect-square"
                            data-topbar-toggle
                            :aria-label="mobileOpen ? t('ui.dashboard_close_navigation') : t('ui.dashboard_open_navigation')"
                            :aria-expanded="mobileOpen ? 'true' : 'false'"
                            aria-controls="pc-navigation"
                            @click="mobileOpen = !mobileOpen"
                        >
                            <UiIcon name="menu" :size="19" />
                        </button>
                        <button
                            v-if="isDesktop"
                            type="button"
                            class="pc-icon-button"
                            :aria-label="collapsed ? t('ui.dashboard_expand') : t('ui.dashboard_collapse')"
                            @click="collapsed = !collapsed"
                        >
                            <UiIcon name="panel" :size="18" />
                        </button>
                        <div class="pc-topbar__context">
                            <strong>{{ pageTitle }}</strong>
                        </div>
                    </div>

                    <div class="pc-topbar__spacer" />

                    <div class="pc-topbar__actions">
                        <NotificationBell v-if="canViewNotifications" />
                        <LanguageMenu />

                        <div ref="userMenuRef" class="pc-user">
                            <button
                                type="button"
                                class="pc-user__trigger"
                                :aria-expanded="userMenuOpen ? 'true' : 'false'"
                                aria-haspopup="menu"
                                :aria-label="userTriggerLabel"
                                @click="userMenuOpen = !userMenuOpen"
                            >
                                <img v-if="user.avatar_url" :src="user.avatar_url" class="pc-avatar" alt="" aria-hidden="true">
                                <span v-else class="pc-avatar" aria-hidden="true">{{ initials }}</span>
                                <span class="pc-user__meta">
                                    <strong>{{ user.name }}</strong>
                                    <span>{{ user.email }}</span>
                                </span>
                                <UiIcon name="chevronDown" :size="15" class="pc-user__chevron" />
                            </button>
                            <div v-if="userMenuOpen" class="pc-menu pc-topbar-popover" role="menu">
                                <div class="pc-menu__head">
                                    <strong>{{ user.name }}</strong>
                                    <span>{{ user.email }}</span>
                                </div>
                                <div class="pc-menu__theme">
                                    <ThemeSelector compact in-menu persist />
                                </div>
                                <Link :href="hrefFor('dashboard/profile')" class="pc-menu__item" role="menuitem">
                                    <UiIcon name="users" :size="16" /> {{ t('ui.account_profile.manage_account') }}
                                </Link>
                                <Link :href="hrefFor('dashboard/profile').concat('#security')" class="pc-menu__item" role="menuitem">
                                    <UiIcon name="shield" :size="16" /> {{ t('ui.account_security.title') }}
                                </Link>
                                <Link v-if="!isCms" :href="hrefFor('admin/audit-logs')" class="pc-menu__item" role="menuitem">
                                    <UiIcon name="history" :size="16" /> {{ t('ui.audit_logs') }}
                                </Link>
                                <Link v-if="isCms" :href="hrefFor('')" class="pc-menu__item" role="menuitem">
                                    <UiIcon name="eye" :size="16" /> {{ t('ui.cms_preview') }}
                                </Link>
                                <button type="button" class="pc-menu__item pc-menu__item--danger" role="menuitem" @click="logout">
                                    <UiIcon name="logout" :size="16" /> {{ t('ui.logout') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </header>

                <main id="pc-main" class="pc-content" tabindex="-1" :inert="mobileOpen && !isDesktop">
                    <AdminHintBox v-if="hint" :text="hint" class="pc-page-hint mb-4" />
                    <PageHeader
                        v-if="showHeader && headerTitle"
                        :eyebrow="headerEyebrow"
                        :title="headerTitle"
                        :subtitle="headerSubtitle"
                        :breadcrumb="pageBreadcrumb"
                    >
                        <template v-if="$slots.actions" #actions>
                            <slot name="actions" />
                        </template>
                    </PageHeader>

                    <slot />
                </main>
            </div>
        </div>
        </AdminToastProvider>
    </div>
</template>
