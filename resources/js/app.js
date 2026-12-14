import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { applyThemePreference, readStoredPreference } from './composables/useTheme'
import { legacyRedirectUrl } from './Support/legacyPageRedirect'
import { AUTH_INTRO_PAGE, releaseLoginIntro } from './Support/authIntro'
import '../css/app.css'
import '../css/dashboard.css'
import '../css/selection.css'
import '../css/phase5.css'
import '../css/redesign.css'

const reducedMotion = typeof window !== 'undefined'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches

if (typeof document !== 'undefined') {
    document.documentElement.classList.add('js-motion')
}

function syncDocument(props) {
    const locale = props?.locale ?? document.documentElement.lang ?? 'ar'
    const direction = props?.direction ?? (locale === 'ar' ? 'rtl' : 'ltr')
    const isAuthenticated = Boolean(props?.auth?.user)

    document.documentElement.lang = locale
    document.documentElement.dir = direction
    document.documentElement.dataset.locale = locale

    // The visitor's persisted choice (localStorage → cookie) is authoritative
    // on every navigation, for guests and authenticated users alike. Reading a
    // user prop here would override a fresh toggle after each Inertia visit and
    // reset the theme; the server merely seeds the first paint from the cookie.
    applyThemePreference(readStoredPreference(), { persist: false, transition: false })
}

let revealObserver = null

function observer() {
    if (revealObserver || reducedMotion || ! ('IntersectionObserver' in window)) {
        return revealObserver
    }

    revealObserver = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (! entry.isIntersecting) {
                continue
            }

            entry.target.classList.add('is-visible')
            revealObserver.unobserve(entry.target)
        }
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.04 })

    return revealObserver
}

const revealDirective = {
    mounted(el) {
        el.classList.add('reveal')

        if (reducedMotion || ! ('IntersectionObserver' in window)) {
            el.classList.add('is-visible')
            return
        }

        observer()?.observe(el)
    },
    unmounted(el) {
        revealObserver?.unobserve(el)
    },
}

createInertiaApp({
    title: (title, page) => {
        const shortName = page?.props?.site?.shortName || 'PCDR'

        return title ? `${title} — ${shortName}` : shortName
    },
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })
        return pages[`./Pages/${name}.vue`]
    },
    setup({ el, App, props, plugin }) {
        syncDocument(props.initialProps)
        let activePageComponent = props.initialPage?.component ?? null

        router.on('navigate', (event) => {
            const nextPageComponent = event.detail.page.component

            syncDocument(event.detail.page.props)

            // Validation errors replace the current login page without a
            // navigate event, so only a genuine departure releases the claim.
            if (activePageComponent === AUTH_INTRO_PAGE && nextPageComponent !== AUTH_INTRO_PAGE) {
                releaseLoginIntro()
            }

            activePageComponent = nextPageComponent
        })

        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .directive('reveal', revealDirective)
            .mount(el)

        // A direct visit to an old aggregate-page hash lands on its own page.
        // The query string is preserved and the replacement has no fragment.
        const legacyTarget = legacyRedirectUrl(
            window.location.href,
            props.initialProps?.locale,
        )

        if (legacyTarget) {
            router.visit(legacyTarget, { replace: true })
        }

        return app
    },
})
