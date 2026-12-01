import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

export function useLocale() {
    const page = usePage()
    const locale = computed(() => page.props.locale || 'ar')
    const direction = computed(() => page.props.direction || (locale.value === 'ar' ? 'rtl' : 'ltr'))
    const isRtl = computed(() => direction.value === 'rtl')
    const strings = computed(() => page.props.translations?.ui ?? {})
    const siteStrings = computed(() => page.props.ui ?? {})

    function resolve(source, path) {
        if (! source || typeof source !== 'object') {
            return undefined
        }

        return path.split('.').reduce((value, key) => (
            value && typeof value === 'object' ? value[key] : undefined
        ), source)
    }

    function t(path, fallback = '') {
        if (typeof path !== 'string' || path === '') {
            return fallback
        }

        // Dashboard strings live in `translations.ui` (`lang/{locale}/ui.php`)
        // while older public-site strings live in `props.ui`. Callers use both
        // the bare key and the historical `ui.` prefix, so both must resolve.
        const key = path.startsWith('ui.') ? path.slice(3) : path
        const sources = [strings.value, siteStrings.value]

        for (const source of sources) {
            const value = resolve(source, key)
            if (value !== undefined && value !== null && value !== '') {
                return value
            }
        }

        return fallback
    }

    function localePath(path = '') {
        const suffix = path.startsWith('/') ? path : `/${path}`
        return `/${locale.value}${suffix}`
    }

    function pathForLocale(target) {
        const current = page.url || `/${locale.value}`
        const [beforeHash, hash = ''] = current.split('#')
        const [pathPart, query = ''] = beforeHash.split('?')
        const segments = pathPart.split('/').filter(Boolean)
        if (['ar', 'en'].includes(segments[0])) {
            segments[0] = target
        } else {
            segments.unshift(target)
        }
        const q = query ? `?${query}` : ''
        const h = hash ? `#${hash}` : ''
        return `/${segments.join('/')}${q}${h}`
    }

    return { locale, direction, isRtl, t, localePath, pathForLocale }
}
