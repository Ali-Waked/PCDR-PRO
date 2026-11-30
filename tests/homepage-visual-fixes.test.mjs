import assert from 'node:assert/strict'
import { existsSync, readFileSync } from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath } from 'node:url'

import {
    HOMEPAGE_NUMBERED_SECTION_KEYS,
    isNumberedSection,
    isVisibleSection,
    orderedNumberedSections,
    padSectionNumber,
    sectionNumber,
    sectionNumbers,
} from '../resources/js/Support/sectionNumbering.js'

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const source = (relativePath) => readFileSync(path.join(projectRoot, relativePath), 'utf8')

test('homepage numbering excludes chrome, unrendered sections and hidden sections', () => {
    const sections = [
        { key: 'hero', order: 0 },
        { key: 'ticker', order: 1 },
        { key: 'impact', order: 2 },
        { key: 'areas', order: 3 },
        { key: 'news', order: 4, status: 'draft' },
        { key: 'albums', order: 5 },
        { key: 'about', order: 6 },
        { key: 'stories', order: 7 },
        { key: 'footer', order: 8 },
    ]

    assert.deepEqual(HOMEPAGE_NUMBERED_SECTION_KEYS, ['impact', 'news', 'albums', 'about', 'stories'])
    assert.deepEqual(orderedNumberedSections(sections).map((section) => section.key), [
        'impact', 'albums', 'about', 'stories',
    ])
    assert.deepEqual(sectionNumbers(sections), {
        impact: '01',
        albums: '02',
        about: '03',
        stories: '04',
    })
    assert.equal(sectionNumber(sections, 'impact'), '01')
    assert.equal(sectionNumber(sections, 'albums'), '02')
    assert.equal(sectionNumber(sections, 'about'), '03')
    assert.equal(sectionNumber(sections, 'stories'), '04')
    assert.equal(sectionNumber(sections, 'news'), '')
    assert.equal(sectionNumber(sections, 'areas'), '')
    assert.equal(sectionNumber(sections, 'hero'), '')
    assert.equal(sectionNumber(sections, 'footer'), '')
})

test('section visibility honours CMS flags and status values', () => {
    assert.equal(isVisibleSection(null), false)
    assert.equal(isVisibleSection({ key: 'about', status: 'published' }), true)
    assert.equal(isVisibleSection({ key: 'about', is_enabled: false }), false)
    assert.equal(isVisibleSection({ key: 'about', published: false }), false)
    assert.equal(isVisibleSection({ key: 'about', status: 'pending_review' }), false)
    assert.equal(isNumberedSection({ key: 'hero' }), false)
    assert.equal(isNumberedSection({ key: 'about', status: 'draft' }), false)
    assert.equal(padSectionNumber(7), '07')
})

test('shared numbering keeps custom page blocks contiguous when blocks are hidden', () => {
    const blocks = [
        { key: 'hero' },
        { key: 'overview', visible: false },
        { key: 'vision' },
        { key: 'mission' },
        { key: 'board' },
    ]
    const keys = blocks.map((block) => block.key)

    assert.deepEqual(sectionNumbers(blocks, keys), {
        vision: '01',
        mission: '02',
        board: '03',
    })
})

test('homepage components consume the shared visible numbering', () => {
    const components = {
        'resources/js/Components/RedesignHome/ProImpact.vue': 'impact',
        'resources/js/Components/RedesignHome/ProNewsTabs.vue': 'news',
        'resources/js/Components/RedesignHome/ProMediaGallery.vue': 'albums',
        'resources/js/Components/RedesignHome/ProAboutTabs.vue': 'about',
        'resources/js/Components/RedesignHome/ProStories.vue': 'stories',
    }

    for (const [file, key] of Object.entries(components)) {
        const component = source(file)
        assert.ok(component.includes(`content.sectionNumber('${key}')`), `${file} must use shared numbering`)
        assert.ok(!component.includes("content.text(") || component.includes(`content.sectionNumber('${key}') || content.text(`), `${file} must prefer derived numbering`)
    }

    const standalone = source('resources/js/Components/RedesignHome/ProStandalonePage.vue')
    assert.ok(standalone.includes("from '../../Support/sectionNumbering'"))
    assert.ok(standalone.includes('function blockNumber(index)'))
    assert.ok(standalone.includes('{{ blockNumber(index) }}'))
    assert.ok(standalone.includes('{{ padSectionNumber(itemIndex + 1) }}'))
    assert.ok(!standalone.includes('{{ pad(index + 2) }}'))
})

test('public pages derive numbering instead of hardcoding it', () => {
    const pages = [
        'resources/js/Pages/Public/About.vue',
        'resources/js/Pages/Public/Contact.vue',
        'resources/js/Pages/Public/About/Achievements.vue',
    ]

    for (const file of pages) {
        const page = source(file)
        assert.ok(page.includes("from '../../Support/sectionNumbering'") || page.includes("from '../../../Support/sectionNumbering'"), `${file} must import shared numbering`)
        assert.ok(page.includes('sectionNumbers('), `${file} must derive visible numbers`)
        assert.equal(/<b>\d{2}<\/b>/.test(page), false, `${file} must not hardcode section numbers`)
    }
})

test('board layouts suppress the duplicated page header', () => {
    const layouts = [
        'resources/js/Pages/Admin/Board/Members/Index.vue',
        'resources/js/Pages/Admin/Board/Members/Form.vue',
        'resources/js/Pages/Admin/Board/Terms/Index.vue',
        'resources/js/Pages/Admin/Board/Terms/Form.vue',
    ]

    for (const file of layouts) {
        assert.ok(source(file).includes('showHeader: false'), `${file} must hide the duplicate header`)
    }
})

test('homepage Goals tab presents titles only', () => {
    const component = source('resources/js/Components/RedesignHome/ProAboutTabs.vue')

    assert.ok(!component.includes('description: content.text(item, \'shortDescription\')'))
    assert.ok(!component.includes('<small v-if="objective.description">'))
    assert.ok(!component.includes('.goals small{'))
    assert.ok(component.includes('<span class="goal-title">{{ objective.title }}</span>'))
})

test('Impact section wires the reconstructed fingerprint and intro animation', () => {
    const impact = source('resources/js/Components/RedesignHome/ProImpact.vue')
    const css = source('resources/css/pcdr-prototype.css')

    assert.ok(impact.includes("import FingerprintMark from '../Public/FingerprintMark.vue'"))
    assert.ok(impact.includes('<FingerprintMark class="impact-fingerprint" @intro-start="introStarted = true" />'))
    assert.ok(impact.includes("'is-intro': introStarted"))
    assert.ok(css.includes('.pcdr-prototype .imprint-head.is-intro h2::before'))
    assert.ok(css.includes('@keyframes pcdr-line-grow'))
    assert.ok(css.includes('@keyframes pcdr-title-rise'))
    assert.ok(css.includes('prefers-reduced-motion:reduce'))
    assert.ok(css.includes('.pcdr-prototype[dir="rtl"] .imprint-head h2::before'))
    assert.ok(css.includes('.pcdr-prototype .imprint-head .impact-fingerprint'))

    for (const file of [
        'resources/js/Components/Public/FingerprintMark.vue',
        'resources/js/Components/Public/fingerprint-paths.json',
        'scripts/make-fingerprint.mjs',
    ]) {
        assert.ok(existsSync(path.join(projectRoot, file)), `${file} must exist`)
    }

    assert.ok(source('package.json').includes('"fingerprint": "node scripts/make-fingerprint.mjs"'))
})

test('prototype seeder no longer stores hardcoded eyebrow numbers', () => {
    const seeder = source('database/seeders/HomepagePrototypeContentSeeder.php')

    assert.equal(/'eyebrow'\s*=>\s*'\d{2}'/.test(seeder), false)
    assert.ok(seeder.includes("preg_match('/^\\d{2}$/', trim($eyebrow))"))
})

test('demo dataset stays opt-in and includes the success-story seeder', () => {
    const demo = source('database/seeders/Demo/DemoDatabaseSeeder.php')
    const database = source('database/seeders/DatabaseSeeder.php')

    assert.ok(demo.includes('$this->call(DemoSuccessStoriesSeeder::class)'))
    assert.ok(demo.includes("Artisan::call('pcdr:permissions:sync')"))
    assert.ok(!demo.includes("'--force' => true"))
    assert.ok(!database.includes('$this->call(DemoDatabaseSeeder::class)'))
    assert.ok(source('docs/DEMO_SEEDERS_EXECUTION_GUIDE.md').includes('pcdr:preview:initialize'))
})
