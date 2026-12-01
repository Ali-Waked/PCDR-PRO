import { computed, unref } from 'vue'
import { usePage } from '@inertiajs/vue3'

/**
 * Shared dashboard page metadata.
 *
 * The administrative navigation returned by AdminNavigationService is the
 * single source of truth for localized destination labels. Route metadata and
 * page-level `titleKey` props only refine the label when a nested page needs a
 * more specific title (for example "New member" under "Board members").
 */
function readPath(source, parts) {
    return parts.reduce((value, part) => (
        value && typeof value === 'object' ? value[part] : undefined
    ), source)
}

export function useDashboardMeta(overrides = {}) {
    const page = usePage()

    const locale = computed(() => page.props.locale || 'ar')
    const currentPath = computed(() => String(page.url || '/').split('?')[0].split('#')[0])
    const navigation = computed(() => page.props.adminNavigation ?? [])
    const appTranslations = computed(() => page.props.translations?.ui ?? {})

    /** Resolve a translation key from the application catalogue first, then
     *  the website catalogue used by the public layout. */
    function translate(key) {
        if (typeof key !== 'string' || key === '') {
            return ''
        }

        const parts = key.split('.').filter(Boolean)
        if (!parts.length) {
            return ''
        }

        const withoutUiPrefix = parts[0] === 'ui' ? parts.slice(1) : parts
        const candidates = [
            readPath(appTranslations.value, withoutUiPrefix),
            readPath(page.props.ui, withoutUiPrefix),
            readPath(page.props.ui, parts),
            readPath(page.props, parts),
        ]

        const value = candidates.find((candidate) => typeof candidate === 'string' && candidate.trim() !== '')
        return value ?? ''
    }

    const activeItem = computed(() => {
        const flat = navigation.value.flatMap((group) => (
            (group.items ?? []).map((item) => ({ ...item, group }))
        ))

        const matches = flat
            .filter((item) => {
                const path = String(item.path ?? '').replace(/\/+$/, '') || '/'
                const url = currentPath.value.replace(/\/+$/, '') || '/'
                return url === path || (path !== '/' && url.startsWith(`${path}/`))
            })
            .sort((a, b) => String(b.path).length - String(a.path).length)

        return matches[0] ?? null
    })

    const activeGroup = computed(() => activeItem.value?.group ?? null)

    const title = computed(() => {
        const explicit = unref(overrides.title)
        if (explicit) {
            return String(explicit)
        }

        const translated = translate(unref(overrides.titleKey))
        if (translated) {
            return translated
        }

        if (activeItem.value?.label) {
            return String(activeItem.value.label)
        }

        return translate('ui.dashboard') || translate('dashboard') || 'Dashboard'
    })

    const subtitle = computed(() => {
        const explicit = unref(overrides.subtitle)
        if (explicit) {
            return String(explicit)
        }

        const translated = translate(unref(overrides.subtitleKey))
        if (translated) {
            return translated
        }

        return activeGroup.value?.label ? String(activeGroup.value.label) : ''
    })

    const eyebrow = computed(() => {
        const explicit = unref(overrides.eyebrow)
        if (explicit) {
            return String(explicit)
        }

        const translated = translate(unref(overrides.eyebrowKey))
        if (translated) {
            return translated
        }

        return activeGroup.value?.label ? String(activeGroup.value.label) : ''
    })

    const breadcrumb = computed(() => {
        const provided = unref(overrides.breadcrumb)
        if (Array.isArray(provided) && provided.length) {
            return provided
        }

        const trail = []
        if (activeGroup.value?.label) {
            trail.push({ label: String(activeGroup.value.label) })
        }
        if (activeItem.value?.label) {
            trail.push({ label: String(activeItem.value.label) })
        }
        // A nested page refines the last crumb only when it has a distinct title.
        const last = trail[trail.length - 1]
        if (title.value && last?.label !== title.value) {
            trail.push({ label: title.value })
        }
        return trail
    })

    return {
        locale,
        currentPath,
        activeItem,
        activeGroup,
        title,
        subtitle,
        eyebrow,
        breadcrumb,
        translate,
    }
}
