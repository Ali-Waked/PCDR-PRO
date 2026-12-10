import { ref } from 'vue'

export const THEME_STORAGE_KEY = 'theme'
export const THEME_COOKIE_KEY = 'theme'
export const THEME_PREFERENCES = ['light', 'dark', 'system']

const LEGACY_KEYS = ['pcdr-theme', 'pcdr-theme-preference']

const systemMedia = typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-color-scheme: dark)')
    : null
const reducedMotion = typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : null
let transitionTimer = null

export function normalizeThemePreference(value) {
    return THEME_PREFERENCES.includes(value) ? value : 'system'
}

function readCookie(name) {
    if (typeof document === 'undefined') return null
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'))
    return match ? decodeURIComponent(match[1]) : null
}

function writeCookie(name, value) {
    if (typeof document === 'undefined') return
    const maxAge = 60 * 60 * 24 * 365
    document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`
}

function clearCookie(name) {
    if (typeof document === 'undefined') return
    document.cookie = `${name}=; path=/; max-age=0; SameSite=Lax`
}

export function readStoredPreference() {
    if (typeof window === 'undefined') return 'system'
    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY)
        if (stored === 'light' || stored === 'dark' || stored === 'system') return stored
        // Migrate legacy keys.
        for (const key of LEGACY_KEYS) {
            const legacy = window.localStorage.getItem(key)
            if (legacy === 'light' || legacy === 'dark') {
                window.localStorage.setItem(THEME_STORAGE_KEY, legacy)
                writeCookie(THEME_COOKIE_KEY, legacy)
                return legacy
            }
            if (legacy === 'system') {
                // "system" meant follow device; treat as no explicit choice.
                window.localStorage.removeItem(key)
            }
        }
    } catch (e) {}

    const cookie = readCookie(THEME_COOKIE_KEY)
    if (cookie === 'light' || cookie === 'dark') return cookie
    return 'system'
}

export function resolveThemePreference(preference) {
    const normalized = normalizeThemePreference(preference)
    if (normalized === 'light' || normalized === 'dark') return normalized
    return systemMedia?.matches ? 'dark' : 'light'
}

function readInitialPreference() {
    if (typeof document === 'undefined') return 'system'
    const attr = document.documentElement.dataset.themePreference
    if (attr === 'light' || attr === 'dark' || attr === 'system') return attr
    return readStoredPreference()
}

const initialPreference = readInitialPreference()

export const themePreference = ref(initialPreference)
export const resolvedTheme = ref(resolveThemePreference(initialPreference))

export function applyThemePreference(value, options = {}) {
    const { persist = true, transition = true } = options
    const preference = normalizeThemePreference(value)
    const resolved = resolveThemePreference(preference)

    if (typeof document !== 'undefined') {
        const root = document.documentElement

        // Always set the resolved explicit theme so CSS selectors work consistently
        // and there is no FOUC/reset on navigation.
        root.dataset.theme = resolved
        root.dataset.themePreference = preference
        root.classList.toggle('dark', resolved === 'dark')
        root.classList.toggle('light', resolved === 'light')
        root.style.colorScheme = resolved

        if (transition && !reducedMotion?.matches) {
            root.classList.add('pcdr-theme-transition')
            window.clearTimeout(transitionTimer)
            transitionTimer = window.setTimeout(() => {
                root.classList.remove('pcdr-theme-transition')
            }, 180)
        }

        const colorSchemeMeta = document.querySelector('meta[name="color-scheme"]')
        if (colorSchemeMeta) {
            colorSchemeMeta.setAttribute('content', resolved)
        }

        const themeColorMeta = document.querySelector('meta[name="theme-color"]')
        if (themeColorMeta) {
            themeColorMeta.setAttribute('content', resolved === 'dark' ? '#111827' : '#3E5172')
        }
    }

    themePreference.value = preference
    resolvedTheme.value = resolved

    if (persist && typeof window !== 'undefined') {
        try {
            if (preference === 'light' || preference === 'dark') {
                window.localStorage.setItem(THEME_STORAGE_KEY, preference)
                writeCookie(THEME_COOKIE_KEY, preference)
            } else {
                // "system" = follow device; do not pin a choice.
                window.localStorage.removeItem(THEME_STORAGE_KEY)
                clearCookie(THEME_COOKIE_KEY)
            }
            // Clean up legacy keys.
            for (const key of LEGACY_KEYS) window.localStorage.removeItem(key)
        } catch (e) {
            // Storage optional.
        }
    }

    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('pcdr:themechange', {
            detail: { preference, resolved },
        }))
    }

    return resolved
}

export function toggleTheme(options = {}) {
    const next = resolvedTheme.value === 'dark' ? 'light' : 'dark'
    return applyThemePreference(next, options)
}

export function useTheme() {
    return {
        themePreference,
        resolvedTheme,
        setThemePreference: applyThemePreference,
        toggleTheme,
        readStoredPreference,
        normalizeThemePreference,
        resolveThemePreference,
    }
}

if (systemMedia) {
    const onChange = () => {
        if (themePreference.value === 'system') {
            applyThemePreference('system', { persist: false, transition: false })
        }
    }
    if (typeof systemMedia.addEventListener === 'function') systemMedia.addEventListener('change', onChange)
    else if (typeof systemMedia.addListener === 'function') systemMedia.addListener(onChange)
}

if (typeof window !== 'undefined') {
    window.addEventListener('storage', (event) => {
        if (event.key === THEME_STORAGE_KEY || LEGACY_KEYS.includes(event.key)) {
            applyThemePreference(readStoredPreference(), { persist: false, transition: false })
        }
    })

    // Re-apply after Inertia swaps pages (defensive; app.js also syncs).
    document.addEventListener('inertia:navigate', () => {
        applyThemePreference(readStoredPreference(), { persist: false, transition: false })
    })
}
