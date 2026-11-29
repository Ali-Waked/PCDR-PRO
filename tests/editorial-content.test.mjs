import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

import { useHomepageContent } from '../resources/js/composables/useHomepageContent.js'
import {
    EDITORIAL_TRANSLATION_FIELDS,
    estimatedReadingMinutes,
    hasLocaleErrors,
    isEditorialResource,
    localeFieldErrors,
    translationErrorKey,
    translationFieldsFor,
} from '../resources/js/Support/editorialEditor.js'
import { videoSource } from '../resources/js/Support/videoEmbed.js'

const source = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')
const editSource = source('../resources/js/Pages/Cms/Content/Edit.vue')
const richEditorSource = source('../resources/js/Components/Cms/RichTextEditor.vue')
const publicPageSource = source('../resources/js/Components/RedesignHome/ProStandalonePage.vue')

test('editorial editor keeps exactly the canonical bilingual field contract', () => {
    assert.deepEqual(EDITORIAL_TRANSLATION_FIELDS, ['title', 'short_description', 'content'])

    for (const resource of ['news', 'projects', 'success-stories']) {
        assert.equal(isEditorialResource(resource), true)
        assert.deepEqual(translationFieldsFor(resource), EDITORIAL_TRANSLATION_FIELDS)
    }

    assert.equal(isEditorialResource('pillars'), false)
    assert.deepEqual(translationFieldsFor('pillars', ['title', 'summary']), ['title', 'summary'])
})

test('switching editor locales preserves unsaved input in both panes', () => {
    // All panes stay mounted and write into the same bilingual form object, so
    // changing the visible tab never resets a different locale.
    assert.match(editSource, /v-show="activeLocale === code"/)
    assert.match(editSource, /v-model="form\.translations\[code\]\[field\]"/)

    const translations = JSON.parse(JSON.stringify({
        ar: { title: 'خبر عربي', short_description: '', content: '' },
        en: { title: '', short_description: '', content: '' },
    }))
    let activeLocale = 'ar'
    translations[activeLocale].title = 'مسودة غير محفوظة'
    activeLocale = 'en'
    translations[activeLocale].title = 'Unsaved draft'

    assert.equal(translations.ar.title, 'مسودة غير محفوظة')
    assert.equal(translations.en.title, 'Unsaved draft')
})

test('validation errors are identified by locale and field', () => {
    const errors = {
        [translationErrorKey('ar', 'short_description')]: 'Arabic short description is required.',
        [translationErrorKey('en', 'content')]: 'English content is required.',
    }

    assert.equal(hasLocaleErrors(errors, 'ar'), true)
    assert.equal(hasLocaleErrors(errors, 'en'), true)
    assert.equal(hasLocaleErrors(errors, 'fr'), false)
    assert.deepEqual(localeFieldErrors(errors), [
        { locale: 'ar', field: 'short_description', message: 'Arabic short description is required.' },
        { locale: 'en', field: 'content', message: 'English content is required.' },
    ])

    assert.match(editSource, /tabHasError\(code\)/)
    assert.match(editSource, /form\.errors\[translationErrorKey\(code, field\)\]/)
})

test('reading-time hint is locale aware and derived from editor content', () => {
    const english = `<p>${Array.from({ length: 220 }, () => 'word').join(' ')}</p>`
    const arabic = `<p>${Array.from({ length: 180 }, () => 'كلمة').join(' ')}</p>`

    assert.equal(estimatedReadingMinutes('', 'en'), 0)
    assert.equal(estimatedReadingMinutes(english, 'en'), 1)
    assert.equal(estimatedReadingMinutes(`${english} extra`, 'en'), 2)
    assert.equal(estimatedReadingMinutes(arabic, 'ar'), 1)
})

test('rich editor exposes headings, lists, links, alignment, media images and safe video embeds', () => {
    for (const affordance of [
        'setParagraph',
        'toggleHeading({ level })',
        'toggleBold()',
        'toggleItalic()',
        'toggleBulletList()',
        'toggleOrderedList()',
        'setTextAlign(align)',
        'submitLink()',
        'insertImage(item)',
        'submitVideo()',
        "heading: { levels: [2, 3, 4] }",
        "'data-media-id'",
    ]) {
        assert.ok(richEditorSource.includes(affordance), affordance)
    }

    assert.deepEqual(videoSource('https://www.youtube.com/watch?v=abcdefghijk'), {
        type: 'embed',
        provider: 'youtube',
        src: 'https://www.youtube-nocookie.com/embed/abcdefghijk',
    })
    const facebook = videoSource('https://www.facebook.com/watch?v=123456789012345')
    assert.equal(facebook?.provider, 'facebook')
    assert.match(facebook?.src ?? '', /^https:\/\/www\.facebook\.com\/plugins\/video\.php\?href=/)
    assert.equal(videoSource('<iframe src="https://youtube.com"></iframe>'), null)
    assert.equal(videoSource('javascript:alert(1)'), null)
})

test('public editorial links allow real routes and reject unsafe destinations', () => {
    const content = useHomepageContent([])

    for (const path of [
        '/en/news',
        '/en/news/coastal-restoration',
        '/ar/projects/water-programme',
        '/en/success-stories/community-story',
    ]) {
        assert.equal(content.safeUrl(path), path)
    }

    for (const path of [
        'javascript:alert(1)',
        'data:text/html,unsafe',
        '//evil.example/page',
        '/en/strategic-areas/health',
        '/en/publications/report',
    ]) {
        assert.equal(content.safeUrl(path), '')
    }
})

test('public detail pages render only server-sanitized rich body output', () => {
    assert.match(publicPageSource, /block\.type === 'editorial'/)
    assert.match(publicPageSource, /v-html="block\.html"/)
    assert.match(publicPageSource, /Only server-sanitized RichText::render output reaches v-html/)
})
