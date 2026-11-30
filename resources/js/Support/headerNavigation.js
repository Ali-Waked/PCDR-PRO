import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { CTA_STYLES } from './headerConstants'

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
    const style = typeof item?.style === 'string' && item.style !== '' ? item.style : null
    const location = typeof item?.location === 'string' && item.location !== '' ? item.location : 'primary'
    const children = (Array.isArray(item?.children) ? item.children : [])
        .map((child, childIndex) => normalizeItem(child, childIndex, `${key}-`))
        .filter((child) => child.url !== '' || child.children.length > 0)

    return {
        id: item?.id ?? null,
        key,
        label: String(item?.label || '').trim() || key,
        url,
        external: item?.external === true,
        linkType: item?.linkType === 'external' ? 'external' : 'internal',
        linkValue: String(item?.linkValue || key),
        parentId: item?.parentId ?? null,
        location,
        style,
        isActive: item?.isActive !== false,
        isEnabled: item?.isEnabled !== false,
        openInNewTab: item?.openInNewTab === true,
        sortOrder: Number.isFinite(Number(item?.sortOrder)) ? Number(item.sortOrder) : index,
        children,
    }
}

function normalizeList(items) {
    return (Array.isArray(items) ? items : [])
        .map((item, index) => normalizeItem(item, index))
        .filter((item) => item.isActive && item.isEnabled && (item.url !== '' || item.children.length > 0))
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
 * One normalized, route-aware view of the shared `menu` payload for the
 * desktop bar and the mobile drawer. Labels, URLs, order and styles are never
 * defined here; the server menu is the single source of truth.
 */
export function useHeaderNavigation() {
    const page = usePage()

    const currentPath = computed(() => pathnameOf(page.url || '/'))
    const primary = computed(() => applyActiveState(
        normalizeList(page.props.menu?.primary ?? page.props.navigation?.primary),
        currentPath.value,
    ))

    const headerCtas = computed(() => primary.value.filter(
        (item) => item.location === 'header_cta' || CTA_STYLES.includes(item.style),
    ))

    const ctaKeys = computed(() => new Set(headerCtas.value.map((item) => item.key)))
    const mainLinks = computed(() => primary.value.filter((item) => !ctaKeys.value.has(item.key)))
    const actionLinks = computed(() => headerCtas.value)
    const homeLink = computed(() => primary.value.find((item) => item.key === 'home')
        || mainLinks.value[0]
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
        headerCtas,
        actionLinks,
        homeLink,
    }
}
