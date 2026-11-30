import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { ref } from 'vue'

import { useHomepageContent } from '../resources/js/composables/useHomepageContent.js'

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const source = (relativePath) => readFileSync(path.join(projectRoot, relativePath), 'utf8')

const sections = [
    {
        key: 'hero',
        items: [
            { key: 'slide-2', published: true, sortOrder: 2, title: 'Second' },
            { key: 'slide-1', published: true, sortOrder: 1, title: 'First' },
            { key: 'slide-hidden', published: false, sortOrder: 0, title: 'Hidden' },
        ],
    },
]

test('useHomepageContent accepts a getter source without calling filter on the getter', () => {
    const content = useHomepageContent(() => sections)

    assert.deepEqual(content.items('hero', 'slide-').map((item) => item.key), ['slide-1', 'slide-2'])
    assert.equal(content.section('hero')?.key, 'hero')
})

test('useHomepageContent accepts a ref source and tracks updates', () => {
    const source = ref(sections)
    const content = useHomepageContent(source)

    assert.equal(content.items('hero').length, 2)

    source.value = [{ key: 'hero', items: [] }]
    assert.equal(content.items('hero').length, 0)
})

test('useHomepageContent accepts a plain array source', () => {
    const content = useHomepageContent(sections)
    assert.equal(content.items('hero', 'slide-').length, 2)
})

test('useHomepageContent degrades safely when the source is not an array', () => {
    for (const source of [undefined, null, {}, 'sections']) {
        const content = useHomepageContent(source)
        assert.deepEqual(content.sectionsByKey.value, {})
        assert.deepEqual(content.items('hero'), [])
    }
})

test('useHomepageContent groups prototype items by tab', () => {
    const content = useHomepageContent([{
        key: 'news',
        items: [
            { key: 'news-1', tab: 'news', published: true, sortOrder: 2 },
            { key: 'projects-1', tab: 'projects', published: true, sortOrder: 1 },
            { key: 'news-2', tab: 'news', published: true, sortOrder: 1 },
            { key: 'news-draft', tab: 'news', published: false, sortOrder: 0 },
        ],
    }])

    assert.deepEqual(content.itemsByTab('news', 'news').map((item) => item.key), ['news-2', 'news-1'])
    assert.deepEqual(content.itemsByTab('news', 'projects').map((item) => item.key), ['projects-1'])
    assert.deepEqual(content.itemsByTab('missing', 'news'), [])
})

test('useHomepageContent keeps removed public paths inert and allows editorial routes', () => {
    const content = useHomepageContent([])

    assert.equal(content.safeUrl('/complaints'), '/complaints')
    assert.equal(content.safeUrl('/ar/complaints'), '/ar/complaints')
    assert.equal(content.safeUrl('/en/complaints'), '/en/complaints')
    assert.equal(content.safeUrl('/partners'), '/partners')
    assert.equal(content.safeUrl('/ar/partners'), '/ar/partners')
    assert.equal(content.safeUrl('/en/partners'), '/en/partners')
    assert.equal(content.safeUrl('#news'), '#news')
    assert.equal(content.safeUrl('/ar'), '/ar')
    assert.equal(content.safeUrl('/ar/projects'), '/ar/projects')
    assert.equal(content.safeUrl('/en/projects'), '/en/projects')
    assert.equal(content.safeUrl('/en/news'), '/en/news')
    assert.equal(content.safeUrl('/en/news/article'), '/en/news/article')
    assert.equal(content.safeUrl('/ar/projects/project-slug'), '/ar/projects/project-slug')
    assert.equal(content.safeUrl('/en/success-stories'), '/en/success-stories')
    assert.equal(content.safeUrl('/en/success-stories/story-slug'), '/en/success-stories/story-slug')
    assert.equal(content.safeUrl('/en/strategic-areas/health'), '')
    assert.equal(content.safeUrl('/en/publications/report'), '')
    assert.equal(content.safeUrl('https://example.org/page'), 'https://example.org/page')
    assert.equal(content.safeUrl('#'), '')
    assert.equal(content.safeUrl('javascript:alert(1)'), '')
    assert.equal(content.safeUrl('data:text/html,unsafe'), '')
    assert.equal(content.safeUrl('http://example.org'), '')
    assert.equal(content.safeUrl('//evil.example'), '')
    assert.equal(content.safeUrl('/\\evil.example'), '')
    assert.equal(content.safeUrl('/%5Cevil.example'), '')
    assert.equal(content.safeUrl('/ar/page\nX-Evil: 1'), '')
})

test('useHomepageContent accepts Media Library URLs emitted by the backend', () => {
    const content = useHomepageContent([])

    const publicImage = { media: { url: 'http://localhost:8000/storage/media/hero/slide-1.jpg', alt: 'Hero image' } }
    const secureImage = { media: { url: 'https://cdn.example.test/media/hero/slide-2.jpg' } }
    const privateImage = { media: { url: '/en/media/uuid/download?signature=abc' } }

    assert.equal(content.mediaUrl(publicImage), 'http://localhost:8000/storage/media/hero/slide-1.jpg')
    assert.equal(content.mediaUrl(secureImage), 'https://cdn.example.test/media/hero/slide-2.jpg')
    assert.equal(content.mediaUrl(privateImage), '/en/media/uuid/download?signature=abc')
    assert.equal(content.mediaAlt(publicImage), 'Hero image')
})

test('useHomepageContent rejects unsafe media URLs without rejecting configured images', () => {
    const content = useHomepageContent([])

    for (const url of ['javascript:alert(1)', 'data:text/html,unsafe', '//evil.example/image.png', '/\\evil.example', 'http://localhost:8000/storage/bad\nimage.png']) {
        assert.equal(content.mediaUrl({ media: { url } }), '')
    }

    assert.equal(content.mediaUrl({ media: { url: '' } }), '')
    assert.equal(content.mediaUrl({ media: null }), '')
    assert.equal(content.mediaUrl(null), '')
})

test('useHomepageContent keeps CMS slide order and emits renderable media URLs', () => {
    const content = useHomepageContent([{
        key: 'hero',
        items: [
            {
                key: 'slide-second',
                slide: true,
                sortOrder: 2,
                media: { url: 'http://localhost:8000/storage/media/hero/second.jpg' },
            },
            {
                key: 'slide-first',
                slide: true,
                sortOrder: 1,
                media: { url: 'http://localhost:8000/storage/media/hero/first.jpg' },
            },
            {
                key: 'primary',
                slide: false,
                sortOrder: 0,
                media: { url: 'http://localhost:8000/storage/media/hero/control.jpg' },
            },
        ],
    }])

    const slides = content.items('hero').filter((item) => item.slide === true)

    assert.deepEqual(slides.map((item) => content.mediaUrl(item)), [
        'http://localhost:8000/storage/media/hero/first.jpg',
        'http://localhost:8000/storage/media/hero/second.jpg',
    ])
})

test('first hero Swiper renders CMS media and keeps its empty state, controls and responsive styling', () => {
    const carousel = source('resources/js/Components/RedesignHome/ProHeroCarousel.vue')

    for (const needle of [
        "content.items('hero')",
        'item.slide === true',
        'content.mediaUrl(item)',
        ':src="slide.media"',
        'v-if="slides.length"',
        'v-if="hasImage(slide)"',
        '@error="imageFailed(slide)"',
        'hero__image-fallback',
        'class="pp"',
        'class="bars"',
        'role="group"',
        'setInterval(() => {',
        'void show(current.value + 1)',
        '}, 6500)',
        '@touchstart.passive="onTouchStart"',
        '@keydown="onKeydown"',
    ]) {
        assert.ok(carousel.includes(needle), `Missing carousel behavior: ${needle}`)
    }

    assert.ok(!carousel.includes("startsWith('slide-')"))

    const home = source('resources/js/Pages/Public/Home.vue')
    assert.ok(home.includes('hero: ProHeroCarousel'))

    const editor = source('resources/js/Pages/Cms/ContentManagement/HeroSection.vue')
    for (const needle of [
        "media_id: item.mediaId ?? ''",
        ':options="media"',
        'item.isSlide === true',
    ]) {
        assert.ok(editor.includes(needle), `Missing CMS media binding: ${needle}`)
    }

    const css = source('resources/css/pcdr-prototype.css')
    for (const needle of [
        '.pcdr-prototype .hero__image{position:absolute;inset:0;z-index:0;inline-size:100%;block-size:100%;object-fit:cover;object-position:center;backface-visibility:hidden;transform:translateZ(0)}',
        '.pcdr-prototype .hero__image-fallback',
        '.pcdr-prototype .bars button[aria-current="true"]',
        'min-height:clamp(520px,78vh,720px)',
        'width:clamp(30px,7vw,52px)',
    ]) {
        assert.ok(css.includes(needle), `Missing responsive carousel style: ${needle}`)
    }
})

test('useHomepageContent exposes visibility-aware ordered sections', () => {
    const content = useHomepageContent([
        { key: 'late', sort_order: 2, enabled: true },
        { key: 'hidden', sortOrder: 1, enabled: false },
        { key: 'draft', sortOrder: 3, status: 'draft' },
        { key: 'early', sortOrder: 1, enabled: true },
    ])

    assert.deepEqual(content.visibleSections().map((section) => section.key), ['late', 'early'])
    assert.deepEqual(content.orderedSections().map((section) => section.key), ['early', 'late'])
    assert.equal(content.visibleSection('early')?.key, 'early')
    assert.equal(content.visibleSection('hidden'), null)
    assert.equal(content.isVisibleSection({ key: 'draft', status: 'draft' }), false)
})

test('useHomepageContent honours backend order and exposes shared visible numbering', () => {
    const content = useHomepageContent([
        { key: 'hero', order: 0 },
        { key: 'ticker', order: 1 },
        { key: 'news', order: 2, sortOrder: 99, status: 'draft' },
        { key: 'albums', order: 3, sortOrder: 50 },
        { key: 'impact', order: 4, sortOrder: 1 },
        { key: 'about', order: 5 },
        { key: 'stories', order: 6 },
        { key: 'footer', order: 7 },
    ])

    assert.deepEqual(content.orderedSections().map((section) => section.key), [
        'hero', 'ticker', 'albums', 'impact', 'about', 'stories', 'footer',
    ])
    assert.equal(content.sectionNumber('albums'), '01')
    assert.equal(content.sectionNumber('impact'), '02')
    assert.equal(content.sectionNumber('about'), '03')
    assert.equal(content.sectionNumber('stories'), '04')
    assert.equal(content.sectionNumber('news'), '')
    assert.equal(content.sectionNumber('hero'), '')
})
