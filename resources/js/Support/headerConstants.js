/**
 * One place for the public header's presentation contract. Link labels, URLs,
 * order and CTA styles always come from the shared `menu` payload; nothing here
 * creates a second menu source.
 */
export const MOBILE_BREAKPOINT = 1024
export const FULL_HEADER_BREAKPOINT = 1280
export const HEADER_VERSION = 'full'

export const DROPDOWN_OPEN_DELAY = 120
export const DROPDOWN_CLOSE_DELAY = 200
export const SCROLL_CLOSE_THRESHOLD = 40

export const CTA_STYLES = ['sand', 'outline', 'teal']

export const HEADER_COPY = {
    ar: {
        menu: 'القائمة الرئيسية',
        more: 'المزيد',
        language: 'اللغة',
        arabic: 'العربية',
        english: 'English',
    },
    en: {
        menu: 'Main menu',
        more: 'More',
        language: 'Language',
        arabic: 'العربية',
        english: 'English',
    },
}

export function headerCopy(locale) {
    return HEADER_COPY[locale] ?? HEADER_COPY.ar
}
