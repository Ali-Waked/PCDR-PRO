import assert from 'node:assert/strict'
import fs from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath } from 'node:url'

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const read = (relativePath) => fs.readFileSync(path.join(root, relativePath), 'utf8')

test('homepage news and project cards render CMS media and localized empty states', () => {
    const source = read('resources/js/Components/RedesignHome/ProNewsTabs.vue')

    assert.match(source, /itemsByTab\('news', tab\)/)
    assert.match(source, /content\.mediaUrl\(item\)/)
    assert.match(source, /loading="lazy"/)
    assert.match(source, /decoding="async"/)
    assert.match(source, /@error="markFailed/)
    assert.match(source, /<ContentEmptyState\b/)
    assert.match(source, /لا توجد أخبار متاحة حالياً\./)
    assert.match(source, /No news available at the moment\./)
    assert.match(source, /لا توجد مشاريع منشورة حالياً\./)
    assert.match(source, /No projects published yet\./)
    assert.doesNotMatch(source, /GRADIENTS/)
})

test('success story cards show only actual media, excerpt, title and reading time', () => {
    const source = read('resources/js/Components/RedesignHome/ProStories.vue')

    assert.match(source, /content\.mediaUrl\(item\)/)
    assert.match(source, /loading="lazy"/)
    assert.match(source, /story\.excerpt/)
    assert.match(source, /story\.readingTime/)
    assert.match(source, /<ContentEmptyState\b/)
    assert.match(source, /لا توجد قصص نجاح متاحة حالياً\./)
    assert.match(source, /No success stories available at the moment\./)
    assert.doesNotMatch(source, /story-body/)
    assert.doesNotMatch(source, /strategicGoal/)
    assert.doesNotMatch(source, /GRADIENTS/)
})

test('community impact uses compact white cards without misleading controls', () => {
    const source = read('resources/js/Components/RedesignHome/ProImpact.vue')

    assert.match(source, /نعمل على تحويل أهدافنا إلى أثر ملموس ومستدام في حياة المجتمع\./)
    assert.match(source, /We work to turn our goals into meaningful and sustainable impact for our community\./)
    assert.match(source, /background: #FFFFFF/)
    assert.match(source, /grid-template-columns: repeat\(2, minmax\(0, 1fr\)\)/)
    assert.match(source, /<ContentEmptyState\b/)
    assert.match(source, /لا توجد بيانات لعرضها حالياً\./)
    assert.match(source, /No data available at the moment\./)
    assert.doesNotMatch(source, /from '@inertiajs\/vue3'/)
    assert.doesNotMatch(source, /impact-more/)
    assert.doesNotMatch(source, /viewAllLabel/)
    assert.doesNotMatch(source, /عرض جميع الإنجازات/)
    assert.doesNotMatch(source, /cursor:\s*pointer/)
})

test('editorial detail renderer shows a real hero image and reusable empty states', () => {
    const source = read('resources/js/Components/RedesignHome/ProStandalonePage.vue')

    assert.match(source, /editorial-hero-figure/)
    assert.match(source, /featuredImage\.url/)
    assert.match(source, /loading="lazy"/)
    assert.match(source, /<ContentEmptyState\b/)
    assert.doesNotMatch(source, /standalone-article__media\{[^}]*background:var\(--photo/)
})

test('public achievements page handles a missing published year without a null label', () => {
    const source = read('resources/js/Pages/Public/About/Achievements.vue')

    assert.match(source, /noYearTitle:/)
    assert.match(source, /props\.selectedYear === null/)
    assert.match(source, /<ContentEmptyState\b/)
    assert.doesNotMatch(source, /achievement-year-title[^>]*>\s*<a\b/)
})

test('public empty states reuse the shared dashboard implementation', () => {
    const source = read('resources/js/Components/Public/ContentEmptyState.vue')
    const shared = read('resources/js/Components/Dashboard/EmptyState.vue')

    assert.match(source, /from '..\/Dashboard\/EmptyState\.vue'/)
    assert.match(source, /<EmptyState\b/)
    assert.match(shared, /role="status"/)
})
