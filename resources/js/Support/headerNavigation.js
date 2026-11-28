import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

// Selection keys only: labels, URLs and ordering always come from the shared
// navigation payload. These keys identify the two actions shown at the end of
// the desktop bar instead of duplicating their links in the component.
const ACTION_KEYS = ['contact', 'complaints']

export function navigationKey(item, fallback = 'item') {
    const raw = String(item?.key || item?.url || fallback)
    const normalized = raw.replace(/[^A-Za-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '')

    return normalized || 'item'
}

function pathnameOf(value) {
    if (typeof value !== 'string' || value === '' || value === '#') {
        return ''
    }

    try {
        return new URL(value, 'https://pcdr.test').pathname.replace(/\/+$/, '') || '/'
    } catch {
        return ''
    }
}

function normalizeItem(item, index, prefix = '') {
    const key = navigationKey(item, `${prefix}${index}`)
    const url = typeof item?.url === 'string' ? item.url : ''
    // Internal navigation URLs are absolute but carry `external: false`.
    const external = item?.external === true
    const children = (Array.isArray(item?.children) ? item.children : [])
        .map((child, childIndex) => normalizeItem(child, childIndex, `${key}-`))
        .filter((child) => child.url !== '' || child.children.length > 0)

    return {
        key,
        label: String(item?.label || '').trim() || key,
        url,
        external,
        children,
    }
}

function normalizeList(items) {
    return (Array.isArray(items) ? items : [])
        .map((item, index) => normalizeItem(item, index))
        .filter((item) => item.url !== '' || item.children.length > 0)
}

function applyActiveState(items, currentPath) {
    return items.map((item) => {
        const children = applyActiveState(item.children, currentPath)
        const ownPath = pathnameOf(item.url)
        const exactActive = !item.external && ownPath !== '' && ownPath === currentPath
        const childActive = children.some((child) => child.active)

        return {
            ...item,
            children,
            exactActive,
            active: exactActive || childActive,
        }
    })
}

/**
 * One normalized, route-aware view of `navigation.primary` for both the desktop
 * bar and the mobile drawer. No link labels or destinations are defined here.
 */
export function useHeaderNavigation() {
    const page = usePage()

    const currentPath = computed(() => pathnameOf(page.url || '/'))
    const primary = computed(() => applyActiveState(
        normalizeList(page.props.navigation?.primary),
        currentPath.value,
    ))
    const mainLinks = computed(() => primary.value.filter(
        (item) => !ACTION_KEYS.includes(item.key),
    ))
    const actionLinks = computed(() => ACTION_KEYS
        .map((key) => primary.value.find((item) => item.key === key))
        .filter((item) => item !== undefined))
    const homeLink = computed(() => primary.value.find((item) => item.key === 'home')
        || primary.value[0]
        || {
            key: 'home',
            label: 'PCDR',
            url: `/${page.props.locale || 'ar'}`,
            external: false,
            children: [],
            exactActive: currentPath.value === `/${page.props.locale || 'ar'}`,
            active: currentPath.value === `/${page.props.locale || 'ar'}`,
        })

    return {
        currentPath,
        primary,
        mainLinks,
        actionLinks,
        homeLink,
    }
}
