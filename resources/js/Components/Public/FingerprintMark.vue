<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import artwork from './fingerprint-paths.json'

const emit = defineEmits(['intro-start'])

let instances = 0
const uid = `fp-${++instances}`
const host = ref(null)
const phase = ref('pending')
const level = ref('lg')
const inView = ref(false)
const hidden = ref(false)
const padClipId = `${uid}-pad`
const scanClipId = `${uid}-scan`

const levelArt = computed(() => artwork[level.value])
const paused = computed(() => phase.value === 'idle' && (!inView.value || hidden.value))

let observer = null
let resizeObserver = null
let idleTimer = null

function finalize() {
    if (phase.value === 'playing') {
        phase.value = 'idle'
    }
}

function startIntro() {
    if (phase.value !== 'pending') {
        return
    }
    phase.value = 'playing'
    emit('intro-start')
    idleTimer = window.setTimeout(finalize, 3200)
}

function onVisibility() {
    hidden.value = document.hidden
}

onMounted(() => {
    level.value = (host.value?.clientWidth ?? 0) >= 96 ? 'lg' : 'sm'

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    if (reduce || !('IntersectionObserver' in window)) {
        phase.value = 'static'
        return
    }

    hidden.value = document.hidden
    document.addEventListener('visibilitychange', onVisibility)

    resizeObserver = new ResizeObserver(([entry]) => {
        level.value = entry.contentRect.width >= 96 ? 'lg' : 'sm'
    })
    resizeObserver.observe(host.value)

    observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            inView.value = entry.isIntersecting
            if (entry.intersectionRatio >= 0.4) {
                startIntro()
            }
        }
    }, { threshold: [0, 0.4] })
    observer.observe(host.value)
})

onBeforeUnmount(() => {
    observer?.disconnect()
    resizeObserver?.disconnect()
    window.clearTimeout(idleTimer)
    document.removeEventListener('visibilitychange', onVisibility)
})
</script>

<template>
    <span
        ref="host"
        class="fp-mark"
        :class="[
            `is-${phase}`,
            { 'is-paused': paused },
        ]"
        :style="{ '--fp-base': `${levelArt.strokeWidth}px` }"
    >
        <svg
            class="fp-art"
            :viewBox="artwork.viewBox"
            aria-hidden="true"
            focusable="false"
        >
            <defs>
                <clipPath :id="padClipId">
                    <path :d="artwork.pad" />
                </clipPath>
                <clipPath :id="scanClipId">
                    <rect class="fp-scan-clip" x="0" y="-22" width="200" height="22" />
                </clipPath>
            </defs>

            <ellipse class="fp-halo" cx="100" cy="130" rx="82" ry="106" />

            <g :clip-path="`url(#${padClipId})`">
                <g class="fp-ridges fp-ridges--ink">
                    <path
                        v-for="ridge in levelArt.ridges"
                        :key="`ink-${ridge.rank}`"
                        class="fp-ridge fp-ridge--ink"
                        :d="ridge.d"
                        pathLength="1"
                        fill="none"
                        :stroke-width="(levelArt.strokeWidth * ridge.weight).toFixed(2)"
                        :style="{
                            '--rank': ridge.rank,
                            '--fade': ridge.edgeFade,
                            '--fade-low': (ridge.edgeFade * 0.86).toFixed(2),
                        }"
                    />
                </g>
                <g class="fp-ridges fp-ridges--scan" :clip-path="`url(#${scanClipId})`">
                    <path
                        v-for="ridge in levelArt.ridges"
                        :key="`scan-${ridge.rank}`"
                        class="fp-ridge fp-ridge--scan"
                        :d="ridge.d"
                        fill="none"
                        :stroke-width="(levelArt.strokeWidth * ridge.weight).toFixed(2)"
                    />
                </g>
            </g>

            <g class="fp-scan">
                <rect class="fp-scan-band" x="0" y="-22" width="200" height="22" />
                <line class="fp-scan-line" x1="0" y1="0" x2="200" y2="0" />
            </g>
        </svg>
    </span>
</template>

<style scoped>
.fp-mark {
    --fp-ink: #3E5172;
    --fp-halo: #DAC3A3;
    --fp-scan: #71BCB7;
    --fp-scan-deep: #397F7B;
    display: block;
    flex: none;
    inline-size: 72px;
    block-size: 93.6px;
    overflow: hidden;
}

.fp-art {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    overflow: visible;
}

.fp-halo {
    fill: var(--fp-halo);
    opacity: 0;
    transform-box: fill-box;
    transform-origin: center;
}

.fp-ridge {
    stroke-linecap: round;
    stroke-linejoin: round;
}

.fp-ridge--ink {
    stroke: var(--fp-ink);
    stroke-dasharray: 1;
    stroke-dashoffset: 0;
    opacity: var(--fade);
}

.fp-ridge--scan {
    stroke: var(--fp-scan-deep);
}

.fp-ridges--scan,
.fp-scan {
    opacity: 0;
}

.fp-scan-band {
    fill: var(--fp-scan);
    opacity: 0.12;
}

.fp-scan-line {
    stroke: var(--fp-scan);
    stroke-width: 2;
}

.fp-scan-clip,
.fp-scan {
    transform-box: view-box;
    transform-origin: 0 0;
}

.is-playing .fp-art {
    animation: fp-press 0.45s cubic-bezier(.16, 1, .3, 1) both;
    will-change: transform, opacity;
}

.is-playing .fp-halo {
    animation: fp-halo 0.45s cubic-bezier(.16, 1, .3, 1) both;
}

.is-playing .fp-ridge--ink {
    animation: fp-draw 0.7s ease-out both;
    animation-delay: calc(var(--rank) * 18ms);
}

.is-playing .fp-ridges--scan,
.is-playing .fp-scan {
    opacity: 1;
    animation: fp-sweep 1.1s linear 2s both;
}

.is-playing .fp-scan-clip {
    animation: fp-sweep 1.1s linear 2s both;
}

.is-idle .fp-ridge--ink {
    animation: fp-breathe 6s ease-in-out infinite alternate;
    animation-delay: calc(var(--rank) * 120ms);
}

.is-idle.is-paused .fp-ridge--ink {
    animation-play-state: paused;
}

:global(.pcdr-prototype[data-theme="dark"]) .fp-mark {
    --fp-ink: rgba(255, 255, 255, 0.9);
}

@media (prefers-color-scheme: dark) {
    :global(.pcdr-prototype:not([data-theme="light"])) .fp-mark {
        --fp-ink: rgba(255, 255, 255, 0.9);
    }
}

@media (min-width: 768px) {
    .fp-mark {
        inline-size: 96px;
        block-size: 124.8px;
    }
}

@media (min-width: 1280px) {
    .fp-mark {
        inline-size: 104px;
        block-size: 135.2px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fp-mark *,
    .fp-mark *::before,
    .fp-mark *::after {
        animation: none !important;
        transition: none !important;
        will-change: auto !important;
    }

    .fp-scan,
    .fp-ridges--scan,
    .fp-halo {
        display: none;
    }

    .fp-art,
    .fp-ridge--ink {
        opacity: 1;
    }

    .fp-ridge--ink {
        stroke-dashoffset: 0;
        opacity: var(--fade);
    }
}

@keyframes fp-press {
    from { opacity: 0; transform: scale(1.12); }
    to { opacity: 1; transform: scale(1); }
}

@keyframes fp-halo {
    from { opacity: 0.18; transform: scale(0.6); }
    to { opacity: 0; transform: scale(1.08); }
}

@keyframes fp-draw {
    from { stroke-dashoffset: 1; opacity: 0.35; }
    to { stroke-dashoffset: 0; opacity: var(--fade); }
}

@keyframes fp-breathe {
    from { opacity: var(--fade); }
    to { opacity: var(--fade-low); }
}

@keyframes fp-sweep {
    from { transform: translateY(0); }
    to { transform: translateY(260px); }
}
</style>
