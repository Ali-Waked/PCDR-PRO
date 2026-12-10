<script setup>
import { computed, h } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import { useBreadcrumbs } from '../../composables/useBreadcrumbs'

const props = defineProps({
    title: { type: String, required: true },
    crumbs: { type: Array, default: () => [] },
    description: { type: String, default: '' },
    next: { type: String, default: 'bg' },
    compact: { type: Boolean, default: false },
    titleId: { type: String, default: 'page-hero-title' },
})

const page = usePage()
const { locale, direction } = useI18n()
const { crumbs } = useBreadcrumbs({ crumbs: props.crumbs, title: props.title })

const NEXT_TOKENS = {
    bg: 'var(--bg)',
    surface: 'var(--surface)',
    stage: 'var(--stage)',
}

const heroStyle = computed(() => ({
    '--hero-next': NEXT_TOKENS[props.next] || props.next || 'var(--bg)',
}))

const breadcrumbLabel = computed(() => locale.value === 'ar' ? 'مسار التنقل' : 'Breadcrumb')

const chevronPath = computed(() => (
    direction.value === 'ltr' ? 'm9 6 6 6-6 6' : 'm15 6-6 6 6 6'
))

const breadcrumbJson = computed(() => {
    const origin = typeof window === 'undefined' ? 'https://pcdr.test' : window.location.origin

    return JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: crumbs.value.map((crumb, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name: crumb.label,
            item: new URL(crumb.url || crumbs.value.at(-1).url, origin).href,
        })),
    })
        .replace(/</g, '\\u003c')
        .replace(/>/g, '\\u003e')
        .replace(/&/g, '\\u0026')
        .replace(/\u2028/g, '\\u2028')
        .replace(/\u2029/g, '\\u2029')
})

// A functional node keeps escaped JSON in the element body when Inertia
// serialises <Head>; a mustache inside a template <script> would be dropped.
const breadcrumbNode = () => h('script', {
    type: 'application/ld+json',
    'head-key': 'page-hero-breadcrumb',
}, breadcrumbJson.value)
</script>

<template>
    <section
        class="page-hero"
        :class="{ 'page-hero--compact': compact }"
        :style="heroStyle"
        :aria-labelledby="titleId"
    >
        <Head>
            <component :is="breadcrumbNode" />
        </Head>

        <div class="wrap">
            <nav class="page-hero__crumbs" :aria-label="breadcrumbLabel">
                <template v-for="(crumb, index) in crumbs" :key="`${crumb.path}-${index}`">
                    <svg
                        v-if="index > 0"
                        class="page-hero__crumb-icon"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            :d="chevronPath"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <component
                        :is="crumb.url.startsWith('http') ? 'a' : Link"
                        v-if="index < crumbs.length - 1"
                        :href="crumb.url"
                    >{{ crumb.label }}</component>
                    <span v-else aria-current="page">{{ crumb.label }}</span>
                </template>
            </nav>

            <h1 :id="titleId">{{ title }}</h1>

            <div v-if="$slots.description || description" class="page-hero__description">
                <slot name="description">{{ description }}</slot>
            </div>
            <div v-if="$slots.meta" class="page-hero__meta">
                <slot name="meta" />
            </div>
        </div>

        <svg class="page-hero__curve" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
            <path class="page-hero__curve-sand" d="M0 40 C 360 0, 1080 0, 1440 28 L1440 80 L0 80 Z" />
            <path class="page-hero__curve-next" d="M0 52 C 360 14, 1080 14, 1440 40 L1440 80 L0 80 Z" />
        </svg>
    </section>
</template>

<style>
.pcdr-prototype .page-hero {
  position: relative;
  background: var(--bg);
  padding-block-start: 28px;
}

.pcdr-prototype .page-hero--compact { padding-block-start: 16px; }

.pcdr-prototype .page-hero .wrap { position: relative; z-index: 1; }

.pcdr-prototype .page-hero__crumbs {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  color: var(--ink-soft);
  font-size: 14px;
}

.pcdr-prototype .page-hero__crumbs a { color: inherit; text-decoration: none; }
.pcdr-prototype .page-hero__crumbs a:hover { color: var(--accent); }
.pcdr-prototype .page-hero__crumbs [aria-current="page"] { color: var(--ink); font-weight: 700; }

.pcdr-prototype .page-hero__crumb-icon {
  flex: none;
  width: 14px;
  height: 14px;
  opacity: .7;
}

.pcdr-prototype .page-hero h1 {
  margin-block-start: 6px;
  color: var(--ink);
  font: 800 clamp(34px, 6vw, 56px) / 1.25 var(--f-head);
  overflow-wrap: anywhere;
}

.pcdr-prototype .page-hero--compact h1 {
  font-size: clamp(28px, 4.6vw, 42px);
}

.pcdr-prototype .page-hero__description {
  max-inline-size: 74ch;
  margin-block-start: 14px;
  color: var(--ink-soft);
  font-size: clamp(16px, 2.2vw, 19px);
  line-height: 1.8;
}

.pcdr-prototype .page-hero__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin-block-start: 16px;
}

.pcdr-prototype .page-hero .wrap > :last-child { margin-block-end: 40px; }
.pcdr-prototype .page-hero--compact .wrap > :last-child { margin-block-end: 26px; }

.pcdr-prototype .page-hero__curve {
  position: relative;
  z-index: 1;
  display: block;
  inline-size: 100%;
  block-size: clamp(28px, 5vw, 56px);
  margin-block-end: -2px;
  background: transparent;
}

.pcdr-prototype .page-hero__curve-sand { fill: var(--sand); }
.pcdr-prototype .page-hero__curve-next { fill: var(--hero-next); }
</style>
