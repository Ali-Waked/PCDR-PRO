/**
 * Shared visible-section numbering for the public prototype.
 *
 * The homepage hero, ticker and footer are chrome rather than numbered
 * sections. `areas` is retained in the CMS payload for editorial users but has
 * no homepage component, so it cannot occupy a visible number either. Every
 * other section is numbered from the visible, published sections only, which
 * prevents a hidden section from leaving a gap.
 */

export const HOMEPAGE_NUMBERED_SECTION_KEYS = Object.freeze([
    'impact',
    'programs',
    'news',
    'albums',
    'about',
    'stories',
    'knowledge_center',
])

const UNNUMBERED_SECTION_KEYS = new Set(['hero', 'ticker', 'footer', 'areas'])

export function padSectionNumber(value) {
    return String(value).padStart(2, '0')
}

export function isVisibleSection(section) {
    if (!section || typeof section !== 'object') {
        return false
    }

    if (section.enabled === false
        || section.is_enabled === false
        || section.visible === false
        || section.published === false) {
        return false
    }

    const status = String(section.status ?? '')
    return status !== 'draft' && status !== 'archived' && status !== 'pending_review'
}

export function isNumberedSection(section, keys = HOMEPAGE_NUMBERED_SECTION_KEYS) {
    if (!isVisibleSection(section)) {
        return false
    }

    const key = String(section.key ?? '')
    if (!key || UNNUMBERED_SECTION_KEYS.has(key)) {
        return false
    }

    return !Array.isArray(keys) || keys.includes(key)
}

function sortingOrder(section, index) {
    const value = Number(section?.order ?? section?.sortOrder ?? section?.sort_order ?? index)
    return Number.isFinite(value) ? value : index
}

export function orderedNumberedSections(sections, keys = HOMEPAGE_NUMBERED_SECTION_KEYS) {
    return (Array.isArray(sections) ? sections : [])
        .map((section, index) => ({ section, index }))
        .filter(({ section }) => isNumberedSection(section, keys))
        .sort((left, right) => (
            sortingOrder(left.section, left.index) - sortingOrder(right.section, right.index)
            || left.index - right.index
        ))
        .map(({ section }) => section)
}

/** Returns a zero-padded visible position, or '' when the section is hidden. */
export function sectionNumber(sections, key, keys = HOMEPAGE_NUMBERED_SECTION_KEYS) {
    const index = orderedNumberedSections(sections, keys)
        .findIndex((section) => String(section.key) === String(key))

    return index >= 0 ? padSectionNumber(index + 1) : ''
}

/**
 * Numbering for pages whose blocks are not stored as homepage sections.
 * The caller supplies only the blocks it actually renders, preserving the same
 * no-gap rule with one implementation.
 */
export function sectionNumbers(sections, keys = HOMEPAGE_NUMBERED_SECTION_KEYS) {
    return Object.fromEntries(orderedNumberedSections(sections, keys).map((section, index) => [
        String(section.key),
        padSectionNumber(index + 1),
    ]))
}
