import { computed, toValue } from 'vue'
import { isVisibleSection, sectionNumber } from '../Support/sectionNumbering.js'

/**
 * Reads CMS-provided homepage sections and items without inventing content.
 * All components consuming this composable render only values that exist in
 * the backend response.
 */
export function useHomepageContent(sectionsSource) {
    // Accept a value, a ref or a getter. `unref` does not invoke getters, so a
    // getter would otherwise be treated as the sections array itself.
    const sections = computed(() => {
        const value = toValue(sectionsSource)
        return Array.isArray(value) ? value : []
    })

    const sectionsByKey = computed(() => Object.fromEntries(
        sections.value
            .filter((section) => section && section.key)
            .map((section) => [section.key, section]),
    ))

    function section(key) {
        return sectionsByKey.value[key] || null
    }

    function text(record, field, fallback = '') {
        const value = record?.[field]
        return typeof value === 'string' && value.trim() !== ''
            ? value
            : (value !== null && value !== undefined && value !== '' ? String(value) : fallback)
    }

    function sortOrder(record) {
        const value = Number(record?.order ?? record?.sortOrder ?? record?.sort_order ?? 0)
        return Number.isFinite(value) ? value : 0
    }

    function visibleSections() {
        return sections.value.filter(isVisibleSection)
    }

    function visibleSection(key) {
        const found = section(key)
        return isVisibleSection(found) ? found : null
    }

    function orderedSections() {
        return visibleSections()
            .map((value, index) => ({ value, index }))
            .sort((first, second) => (
                sortOrder(first.value) - sortOrder(second.value)
                || first.index - second.index
            ))
            .map(({ value }) => value)
    }

    function numberForSection(key) {
        return sectionNumber(sections.value, key)
    }

    function items(key, prefix = '') {
        return [...(section(key)?.items || [])]
            .filter((item) => item && item.published !== false)
            .filter((item) => prefix === '' || String(item.key || '').startsWith(prefix))
            .sort((first, second) => sortOrder(first) - sortOrder(second))
    }

    function itemsByTab(sectionKey, tab) {
        return items(sectionKey).filter((item) => text(item, 'tab') === tab)
    }

    /** Only prototype-approved destinations become links; "#" stays inert. */
    function safeUrl(value) {
        if (typeof value !== 'string') {
            return ''
        }

        const url = value.trim()
        if (!url || url === '#') {
            return ''
        }
        if (/[\\\u0000-\u001F\u007F\s]/i.test(url) || /%5c/i.test(url)) {
            return ''
        }
        if (/^https:\/\/[^\s]+$/i.test(url)) {
            return url
        }
        if (/^#[A-Za-z0-9_:-]+$/.test(url)) {
            return url
        }
        if (url.startsWith('/') && !url.startsWith('//')) {
            return isRemovedPublicPath(url) ? '' : url
        }

        return ''
    }

    /** Removed public inner pages stay inert in stored homepage content. */
    function isRemovedPublicPath(url) {
        let path = url.split('?')[0].split('#')[0]
        if (!path.startsWith('/')) {
            return false
        }
        if (/^\/(ar|en)\/?$/.test(path)) {
            return false
        }
        path = path.replace(/^\/(ar|en)(?=\/)/, '')

        return ['strategic-areas', 'publications',
            'transparency', 'partnerships', 'get-involved', 'pages']
            .some((prefix) => path === `/${prefix}` || path.startsWith(`/${prefix}/`))
    }

    /**
     * Media URLs come from the backend MediaUrl generator, including signed
     * download routes and same-origin public storage URLs. They need their own
     * validator: reusing the link policy would discard valid `http://` storage
     * URLs in local and staging installations.
     */
    function safeMediaUrl(value) {
        if (typeof value !== 'string') {
            return ''
        }

        const url = value.trim()
        if (!url || url !== value) {
            return ''
        }
        if (/[\\\u0000-\u001F\u007F\s]/i.test(url) || /%5c/i.test(url)) {
            return ''
        }
        if (/^https?:\/\/[^\s/?#]+[^\s]*$/i.test(url)) {
            return url
        }

        return url.startsWith('/') && !url.startsWith('//') ? url : ''
    }

    function mediaUrl(item) {
        return safeMediaUrl(item?.media?.url)
    }

    function mediaAlt(item) {
        return typeof item?.media?.alt === 'string' ? item.media.alt : ''
    }

    return {
        sectionsByKey,
        section,
        visibleSections,
        visibleSection,
        isVisibleSection,
        orderedSections,
        sectionNumber: numberForSection,
        text,
        items,
        itemsByTab,
        safeUrl,
        mediaUrl,
        mediaAlt,
    }
}
