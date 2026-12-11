import assert from 'node:assert/strict'
import test from 'node:test'

import { HOMEPAGE_NUMBERED_SECTION_KEYS, sectionNumber } from '../resources/js/Support/sectionNumbering.js'

const baseSections = [
    { key: 'hero', enabled: true, order: 0 },
    { key: 'ticker', enabled: true, order: 1 },
    { key: 'impact', enabled: true, order: 2, title: 'Impact' },
    { key: 'programs', enabled: true, order: 3, title: 'Programs' },
    { key: 'news', enabled: true, order: 4, title: 'News' },
    { key: 'albums', enabled: true, order: 5, title: 'Albums' },
    { key: 'about', enabled: true, order: 6, title: 'About' },
    { key: 'stories', enabled: true, order: 9, title: 'Stories' },
    { key: 'knowledge_center', enabled: true, order: 10, title: 'Knowledge Center' },
    { key: 'footer', enabled: true, order: 20 },
]

test('numbered homepage keys include programs and knowledge_center', () => {
    assert.deepEqual([...HOMEPAGE_NUMBERED_SECTION_KEYS], [
        'impact',
        'programs',
        'news',
        'albums',
        'about',
        'stories',
        'knowledge_center',
    ])
})

test('programs and knowledge_center get section numbers in visible order', () => {
    assert.equal(sectionNumber(baseSections, 'impact'), '01')
    assert.equal(sectionNumber(baseSections, 'programs'), '02')
    assert.equal(sectionNumber(baseSections, 'news'), '03')
    assert.equal(sectionNumber(baseSections, 'albums'), '04')
    assert.equal(sectionNumber(baseSections, 'about'), '05')
    assert.equal(sectionNumber(baseSections, 'stories'), '06')
    assert.equal(sectionNumber(baseSections, 'knowledge_center'), '07')
})

test('disabled sections do not create visible numbering gaps', () => {
    const sections = baseSections.map((s) => (
        s.key === 'programs' ? { ...s, enabled: false } : s
    ))

    assert.equal(sectionNumber(sections, 'impact'), '01')
    assert.equal(sectionNumber(sections, 'programs'), '')
    assert.equal(sectionNumber(sections, 'news'), '02')
    assert.equal(sectionNumber(sections, 'knowledge_center'), '06')
})

test('hidden knowledge_center is not numbered but others remain stable', () => {
    const sections = baseSections.map((s) => (
        s.key === 'knowledge_center' ? { ...s, enabled: false } : s
    ))

    assert.equal(sectionNumber(sections, 'stories'), '06')
    assert.equal(sectionNumber(sections, 'knowledge_center'), '')
})
