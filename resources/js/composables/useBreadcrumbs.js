import { computed, toValue } from 'vue'
import { usePage } from '@inertiajs/vue3'

const HOME_LABELS = {
    ar: 'الرئيسية',
    en: 'Home',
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

function segmentsOf(path) {
    return path.split('/').filter(Boolean)
}

function isPathPrefix(prefix, path) {
    return prefix.every((segment, index) => path[index] === segment)
}

function flattenNavigation(items, trail = []) {
    return (Array.isArray(items) ? items : []).flatMap((item) => {
        const path = pathnameOf(item?.url)
        if (path === '' || item?.external === true) {
            return []
        }

        const nextTrail = [...trail, {
            key: String(item?.key || ''),
            label: String(item?.label || '').trim() || path,
            url: item.url,
            path,
        }]

        return [nextTrail, ...flattenNavigation(item?.children, nextTrail)]
    })
}

/**
 * Breadcrumbs derived from the same editable navigation payload used by the
 * public header. Supplying `crumbs` adds or overrides parents; home and the
 * current page are always added here so no page duplicates that logic.
 */
export function useBreadcrumbs(options = {}) {
    const page = usePage()
    const locale = computed(() => page.props.locale || document.documentElement.lang || 'ar')
    const currentPath = computed(() => pathnameOf(page.url || '/'))

    const home = computed(() => {
        const primary = Array.isArray(page.props.navigation?.primary) ? page.props.navigation.primary : []
        const homePath = `/${locale.value}`
        const item = primary.find((entry) => (
            entry?.key === 'home' || pathnameOf(entry?.url) === homePath
        )) || primary[0]

        return {
            label: HOME_LABELS[locale.value] || HOME_LABELS.en,
            url: item?.url || homePath,
            path: pathnameOf(item?.url) || homePath,
        }
    })

    const parentTrail = computed(() => {
        const current = segmentsOf(currentPath.value)
        const candidates = flattenNavigation(page.props.navigation?.primary)
            .filter((trail) => {
                const last = trail.at(-1)
                const prefix = segmentsOf(last?.path || '')
                return prefix.length > 0
                    && prefix.length < current.length
                    && isPathPrefix(prefix, current)
            })
            .sort((left, right) => right.length - left.length)

        return candidates[0] || []
    })

    const crumbs = computed(() => {
        const provided = Array.isArray(toValue(options.crumbs))
            ? toValue(options.crumbs)
            : []
            .map((crumb) => {
                const url = typeof crumb === 'string' ? crumb : String(crumb?.url || '')
                const path = pathnameOf(url)

                return {
                    label: typeof crumb === 'string' ? path : String(crumb?.label || '').trim() || path,
                    url: url || path,
                    path,
                }
            })
            .filter((crumb) => (
                crumb.path !== ''
                && crumb.path !== home.value.path
                && crumb.path !== currentPath.value
            ))

        const parents = parentTrail.value
            .filter((parent) => parent.path !== home.value.path && parent.path !== currentPath.value)
            .map(({ label, url, path }) => ({ label, url, path }))

        const seen = new Set([home.value.path])
        const resolved = [home.value]

        for (const crumb of [...parents, ...provided]) {
            if (seen.has(crumb.path)) {
                continue
            }

            seen.add(crumb.path)
            resolved.push(crumb)
        }

        resolved.push({
            label: String(toValue(options.title) ?? ''),
            url: page.url || currentPath.value,
            path: currentPath.value,
        })

        return resolved
    })

    return { crumbs, currentPath, home }
}
