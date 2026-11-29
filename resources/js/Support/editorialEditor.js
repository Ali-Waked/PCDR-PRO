export const EDITORIAL_RESOURCES = ['news', 'projects', 'success-stories']
export const EDITORIAL_TRANSLATION_FIELDS = ['title', 'short_description', 'content']

export function isEditorialResource(resource) {
    return EDITORIAL_RESOURCES.includes(resource)
}

/**
 * The rebuilt editor owns exactly three bilingual fields. Legacy modules keep
 * their existing field shape so this contract never leaks into them.
 */
export function translationFieldsFor(resource, fallbackFields = []) {
    return isEditorialResource(resource) ? [...EDITORIAL_TRANSLATION_FIELDS] : fallbackFields
}

export function translationErrorKey(locale, field) {
    return `translations.${locale}.${field}`
}

/**
 * Validation errors carry their locale in the key, so a tab can be marked as
 * invalid without reordering or flattening the bilingual form state.
 */
export function hasLocaleErrors(errors, locale) {
    const prefix = `translations.${locale}.`

    return Object.keys(errors || {}).some((key) => key.startsWith(prefix))
}

export function localeFieldErrors(errors) {
    return Object.entries(errors || {})
        .filter(([key]) => key.startsWith('translations.'))
        .map(([key, message]) => {
            const [, locale, ...fieldParts] = key.split('.')

            return { locale, field: fieldParts.join('.'), message: String(message) }
        })
}

/**
 * Matches the server-side reading-time calculation closely enough for the
 * editor hint. The server remains authoritative for stored records.
 */
export function estimatedReadingMinutes(content, locale) {
    const words = String(content ?? '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .trim()
        .split(/[\s\p{P}]+/u)
        .filter(Boolean).length

    if (!words) {
        return 0
    }

    return Math.max(1, Math.ceil(words / (locale === 'ar' ? 180 : 220)))
}
