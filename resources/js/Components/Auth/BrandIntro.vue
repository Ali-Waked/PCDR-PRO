<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '../../composables/useI18n'
import {
    ANIMATED_LOGO_SRC,
    AUTH_INTRO_READY_FALLBACK_MS,
    STATIC_LOGO_SRC,
    claimLoginIntro,
    createAuthIntroGate,
} from '../../Support/authIntro'

const emit = defineEmits(['finish'])

const { t, site } = useI18n()
const authSurface = inject('pcdr-auth-ready', null)

const siteName = computed(() => String(site.value?.name || t('site.name', 'PCDR')).trim())
const siteRegion = computed(() => String(site.value?.region || t('site.region', '')).trim())

/* Published settings may already include the region in the legal name. */
const organizationName = computed(() => siteName.value)
const organizationRegion = computed(() => (
    siteRegion.value && !siteName.value.includes(siteRegion.value) ? siteRegion.value : ''
))
const tagline = computed(() => t('site.slogan', ''))

const reducedMotion = typeof window !== 'undefined'
    && (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false)

const shouldPlay = claimLoginIntro()
const visible = ref(shouldPlay && !reducedMotion)
const leaving = ref(false)
const logoSrc = ref(ANIMATED_LOGO_SRC)

let finished = false
let mainElement = null
let frameIds = []
let visibilityListener = null
let readyFallbackTimer = null

const gate = createAuthIntroGate({
    onLeave() {
        leaving.value = true
    },
    onFinish() {
        if (finished) {
            return
        }

        finished = true
        visible.value = false
        restoreMain()
        emit('finish')
    },
})

function restoreMain() {
    if (mainElement) {
        mainElement.removeAttribute('inert')
        mainElement = null
    }
}

function cancelFrames() {
    frameIds.forEach((id) => window.cancelAnimationFrame(id))
    frameIds = []
}

function clearVisibilityListener() {
    if (visibilityListener) {
        document.removeEventListener('visibilitychange', visibilityListener)
        visibilityListener = null
    }
}

function clearReadyFallback() {
    if (readyFallbackTimer !== null) {
        window.clearTimeout(readyFallbackTimer)
        readyFallbackTimer = null
    }
}

function markShown() {
    clearVisibilityListener()
    gate.markShown()
}

function waitForVisibleFrame() {
    if (typeof window === 'undefined') {
        return
    }

    const requestFrame = window.requestAnimationFrame
    if (typeof requestFrame !== 'function') {
        markShown()

        return
    }

    frameIds.push(requestFrame.call(window, () => {
        frameIds.push(requestFrame.call(window, () => {
            if (document.visibilityState === 'hidden') {
                visibilityListener = () => {
                    if (document.visibilityState === 'visible') {
                        markShown()
                    }
                }
                document.addEventListener('visibilitychange', visibilityListener)

                return
            }

            markShown()
        }))
    }))
}

function useStaticLogo() {
    logoSrc.value = STATIC_LOGO_SRC
}

onMounted(() => {
    if (typeof window === 'undefined') {
        return
    }

    /* The Vue overlay replaces the server-rendered boot intro in the same commit. */
    document.getElementById('pcdr-boot-intro')?.remove()

    if (reducedMotion) {
        /* No overlay is shown, so hand focus to the form directly. */
        window.requestAnimationFrame(() => {
            document.querySelector('#pc-auth-main input[name="email"]')?.focus()
        })

        return
    }

    /* Validation errors re-render this page in the same document. The module
       claim keeps the single intro from replaying; no storage is involved. */
    if (!shouldPlay) {
        return
    }

    mainElement = document.getElementById('pc-auth-main')
    mainElement?.setAttribute('inert', '')

    const ready = authSurface?.readyPromise ?? Promise.resolve()
    Promise.resolve(ready).then(
        () => {
            clearReadyFallback()
            gate.markReady()
        },
        () => {
            clearReadyFallback()
            gate.markReady()
        },
    )

    /* Fail-safe only: the layout normally resolves readiness well before this. */
    readyFallbackTimer = window.setTimeout(() => {
        readyFallbackTimer = null
        gate.markReady()
    }, AUTH_INTRO_READY_FALLBACK_MS + 1000)

    waitForVisibleFrame()
})

onBeforeUnmount(() => {
    if (typeof window === 'undefined') {
        return
    }

    cancelFrames()
    clearVisibilityListener()
    clearReadyFallback()
    gate.destroy()

    if (!finished) {
        restoreMain()
    }
})
</script>

<template>
    <!-- Teleport keeps the fixed overlay outside transformed auth ancestors. -->
    <Teleport to="body">
        <div
            v-if="visible"
            class="auth-intro"
            :class="{ 'is-leaving': leaving }"
            :data-intro-state="leaving ? 'leaving' : 'visible'"
            data-auth-intro
            aria-hidden="true"
        >
            <div class="auth-intro__center">
                <div class="auth-intro__glyph">
                    <img
                        :src="logoSrc"
                        alt="PCDR"
                        width="1130"
                        height="1130"
                        fetchpriority="high"
                        @error="useStaticLogo"
                    >
                </div>
                <p class="auth-intro__identity" data-auth-intro-identity>
                    <strong>
                        <span>{{ organizationName }}</span>
                        <span v-if="organizationRegion" class="auth-intro__region">{{ organizationRegion }}</span>
                    </strong>
                    <span v-if="tagline" data-auth-intro-tagline>{{ tagline }}</span>
                </p>
            </div>
        </div>
    </Teleport>
</template>
