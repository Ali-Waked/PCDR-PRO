<script setup>
defineProps({
    label: { type: String, default: '' },
    ratio: { type: String, default: '' },
    compact: { type: Boolean, default: false },
    shimmer: { type: Boolean, default: true },
    watermark: { type: Boolean, default: true },
})
</script>

<template>
    <div
        class="image-placeholder"
        :class="{ 'is-compact': compact, 'is-shimmer': shimmer }"
        :style="ratio ? { '--ph-ratio': ratio } : undefined"
        :role="label ? 'img' : undefined"
        :aria-label="label || undefined"
    >
        <span v-if="watermark && !compact" class="image-placeholder__watermark" aria-hidden="true">PCDR</span>

        <span class="image-placeholder__body">
            <svg class="image-placeholder__mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <circle cx="24" cy="24" r="19" fill="none" stroke="currentColor" stroke-width="2.2" opacity=".5" />
                <path d="M14 30c5-1 7-6 10-9s5-7 10-8" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" opacity=".85" />
                <circle cx="30" cy="18" r="3.4" fill="currentColor" opacity=".8" />
            </svg>
            <span v-if="label && !compact" class="image-placeholder__label">{{ label }}</span>
        </span>
    </div>
</template>

<style scoped>
.image-placeholder {
    --ph-navy-deep: #0b1424;
    --ph-navy: #14213b;
    --ph-blue: #1f3a5f;
    --ph-blue-soft: #2f5a8a;
    --ph-teal: #237e7a;
    position: relative;
    display: grid;
    place-items: center;
    inline-size: 100%;
    block-size: 100%;
    min-block-size: 100%;
    overflow: hidden;
    isolation: isolate;
    aspect-ratio: var(--ph-ratio, auto);
    color: rgba(226, 236, 248, .78);
    background:
        radial-gradient(120% 90% at 16% 0%, rgba(47, 90, 138, .55), transparent 62%),
        radial-gradient(110% 85% at 100% 100%, rgba(35, 126, 122, .22), transparent 60%),
        linear-gradient(135deg, var(--ph-navy-deep) 0%, #16283f 48%, var(--ph-blue) 100%);
}

.image-placeholder::before {
    content: "";
    position: absolute;
    inset: 0;
    background: repeating-linear-gradient(135deg, rgba(255, 255, 255, .05) 0 1px, transparent 1px 22px);
    opacity: .8;
    pointer-events: none;
}

.image-placeholder::after {
    content: "";
    position: absolute;
    inset: -45%;
    background: linear-gradient(105deg, transparent 38%, rgba(255, 255, 255, .16) 50%, transparent 62%);
    transform: translateX(-65%);
    pointer-events: none;
}

.image-placeholder.is-shimmer::after {
    animation: image-placeholder-shimmer 2.6s ease-in-out infinite;
}

.image-placeholder__body {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
    gap: 8px;
    padding-inline: 12px;
    text-align: center;
}

.image-placeholder__mark {
    inline-size: clamp(30px, 26%, 54px);
    block-size: auto;
    aspect-ratio: 1;
    color: rgba(226, 236, 248, .62);
}

.image-placeholder__label {
    font-size: .78rem;
    font-weight: 700;
    line-height: 1.4;
    color: rgba(230, 238, 248, .82);
}

.image-placeholder__watermark {
    position: absolute;
    inset-block-end: 8px;
    inset-inline-end: 12px;
    z-index: 1;
    color: rgba(226, 236, 248, .32);
    font-family: Cairo, "Segoe UI", Tahoma, Arial, sans-serif;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .2em;
    line-height: 1;
}

.image-placeholder.is-compact {
    min-block-size: 0;
}

.image-placeholder.is-compact .image-placeholder__mark {
    inline-size: clamp(18px, 34%, 30px);
}

.image-placeholder.is-compact .image-placeholder__body {
    gap: 0;
}

@keyframes image-placeholder-shimmer {
    0% { transform: translateX(-65%); }
    60%, 100% { transform: translateX(65%); }
}

@media (prefers-reduced-motion: reduce) {
    .image-placeholder.is-shimmer::after {
        animation: none;
        opacity: .4;
        transform: none;
    }
}
</style>
