<script setup>
import { computed } from 'vue'
import { useHomepageContent } from '../../composables/useHomepageContent'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    sections: { type: Array, default: () => [] },
})

const content = useHomepageContent(() => props.sections)
const { locale } = useI18n()

const section = computed(() => content.section('programs'))
const items = computed(() => {
    const list = [...(section.value?.items || [])]
        .filter((item) => item && item.type === 'program' && item.title)
        .sort((a, b) => (Number(a.sortOrder || 0) - Number(b.sortOrder || 0)) || (Number(a.id || 0) - Number(b.id || 0)))

    return list.map((item, index) => ({
        id: item.id,
        number: String(index + 1).padStart(2, '0'),
        title: item.title,
        summary: typeof item.summary === 'string' ? item.summary : '',
    }))
})

const eyebrow = computed(() => content.text(section.value, 'eyebrow') || (locale.value === 'ar' ? 'محاور عملنا' : 'Our Work Axes'))
const title = computed(() => content.text(section.value, 'title') || (locale.value === 'ar' ? 'برامجنا' : 'Our Programs'))
const sectionNumber = computed(() => content.sectionNumber('programs'))
const headingId = 'home-programs-heading'
</script>

<template>
    <section
        v-if="section && items.length"
        id="programs"
        class="pcdr-pro-home pro-programs"
        :aria-labelledby="headingId"
    >
        <div class="pcdr-container">
            <div class="pro-hdr">
                <div class="pro-hdr__line">
                    <span v-if="sectionNumber" class="pro-section-no">{{ sectionNumber }}</span>
                    <div class="pro-hdr__eyebrow-block">
                        <span v-if="eyebrow" class="ey">{{ eyebrow }}</span>
                        <h2 :id="headingId">{{ title }}</h2>
                    </div>
                </div>
            </div>

            <ul class="pro-programs__grid" role="list">
                <li v-for="item in items" :key="item.id" class="pro-programs__item">
                    <article class="pro-programs__card">
                        <span class="pro-programs__num">{{ item.number }}</span>
                        <h3 class="pro-programs__title">{{ item.title }}</h3>
                        <p v-if="item.summary" class="pro-programs__desc">{{ item.summary }}</p>
                    </article>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.pro-programs {
    background: var(--pcdr-surface-page, #eef3f8);
}

.pro-programs .pro-hdr {
    margin-bottom: 28px;
}

.pro-programs .pro-hdr__line {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.pro-programs .pro-section-no {
    color: var(--pcdr-gold, #c9a84c);
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 800;
    line-height: 1;
    flex: 0 0 auto;
}

.pro-programs .pro-hdr__eyebrow-block {
    min-width: 0;
}

.pro-programs .ey {
    display: block;
    margin: 0 0 6px;
    color: #6b7c8f;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
}

.pro-programs h2 {
    margin: 0;
    color: var(--pcdr-navy, #173a67);
    font-size: clamp(1.8rem, 3.2vw, 2.8rem);
    font-weight: 800;
    line-height: 1.2;
}

.pro-programs__grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 32px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pro-programs__item {
    min-width: 0;
    display: flex;
}

.pro-programs__card {
    width: 100%;
    min-width: 0;
    background: #ffffff;
    border: 1px solid #d8e3ee;
    border-radius: 2px;
    padding: 24px 22px;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.pro-programs__num {
    display: block;
    margin: 0 0 14px;
    color: var(--pcdr-gold, #c9a84c);
    font-size: 1rem;
    font-weight: 800;
    line-height: 1.2;
}

.pro-programs__title {
    margin: 0;
    color: var(--pcdr-navy, #173a67);
    font-size: clamp(1.15rem, 1.8vw, 1.45rem);
    font-weight: 800;
    line-height: 1.45;
}

.pro-programs__desc {
    margin: 12px 0 0;
    color: #5f7083;
    font-size: 0.96rem;
    line-height: 1.85;
    max-width: 100%;
    overflow-wrap: anywhere;
}

@media (min-width: 640px) {
    .pro-programs__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }
}

@media (min-width: 1024px) {
    .pro-programs__grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .pro-programs__card {
        transition: none;
    }
}
</style>
