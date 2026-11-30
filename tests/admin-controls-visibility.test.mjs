import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import path from 'node:path'
import test from 'node:test'
import { fileURLToPath } from 'node:url'

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')
const read = (relativePath) => readFileSync(path.join(root, relativePath), 'utf8')

const dashboardCss = read('resources/css/dashboard.css')
const formCss = read('resources/css/form-controls.css')
const selectionCss = read('resources/css/selection.css')
const membersPage = read('resources/js/Pages/Admin/Board/Members/Index.vue')
const achievementsPage = read('resources/js/Pages/Admin/Achievements/Index.vue')

test('raw dashboard buttons inherit the institutional identity palette', () => {
    for (const variant of ['primary', 'secondary', 'ghost', 'danger']) {
        const selector = `html .pc-app .pc-btn--${variant}`
        assert.ok(dashboardCss.includes(selector), `missing identity bridge for ${selector}`)
    }

    for (const token of [
        '--pcdr-id-action',
        '--pcdr-id-action-hover',
        '--pcdr-id-action-contrast',
        '--pcdr-id-surface',
        '--pcdr-id-surface-sunken',
        '--pcdr-id-border-strong',
        '--pcdr-id-text',
        '--pcdr-id-state-danger',
    ]) {
        assert.ok(dashboardCss.includes(token), `button bridge is missing ${token}`)
    }

    assert.match(dashboardCss, /html \.pc-app \.pc-btn--primary[\s\S]{0,240}color: var\(--pcdr-id-action-contrast\)/)
})

test('selection triggers reserve chevron space with logical padding in every direction', () => {
    assert.match(formCss, /html :is\(\.pc-app, \.pc-auth, \.pc-modal, \.pc-confirm\)[\s\S]{0,320}\.pc-selection__trigger \{/)
    assert.match(formCss, /padding-block: 12px;\s*padding-inline: 12px 36px;/)
    assert.match(formCss, /background: var\(--pcdr-form-surface\);[\s\S]{0,120}color: var\(--pcdr-form-text\);/)
    assert.match(formCss, /\.pc-selection__value\.is-placeholder[\s\S]{0,160}color: var\(--pcdr-form-placeholder\)/)
    assert.match(formCss, /\.pc-selection--sm[\s\S]{0,200}min-block-size: 36px/)
    assert.match(formCss, /\.pc-selection--lg[\s\S]{0,200}min-block-size: 48px/)

    assert.match(selectionCss, /\.pc-selection__trigger \{[\s\S]{0,260}padding-block: 8px;\s*padding-inline: 12px 36px;/)
    assert.doesNotMatch(selectionCss, /\[dir='rtl'\] \.pc-selection__trigger/)
    assert.match(selectionCss, /\.pc-selection__chevron[\s\S]{0,160}inset-inline-end: 11px/)
})

test('teleported selection panels keep readable surfaces, text and placeholders', () => {
    for (const marker of [
        'html :is(.pc-selection__panel--dashboard, .pc-selection__panel--auth) {',
        '--pcdr-form-surface: var(--pcdr-id-form-surface);',
        '--pcdr-form-text: var(--pcdr-id-form-text);',
        '--pcdr-form-placeholder: var(--pcdr-id-form-placeholder);',
        '.pc-selection__search-input::placeholder',
        '.pc-selection__search-input:focus',
    ]) {
        assert.ok(formCss.includes(marker), `teleported panel authority is missing: ${marker}`)
    }
})

test('checkbox ticks use physical edges so RTL cannot mirror them', () => {
    assert.match(formCss, /input\[type='checkbox'\]::before \{[\s\S]{0,360}border-left: 2px solid var\(--pcdr-form-selected-contrast\);\s*border-bottom: 2px solid var\(--pcdr-form-selected-contrast\);[\s\S]{0,160}transform-origin: center;/)
    assert.doesNotMatch(formCss, /input\[type='checkbox'\]::before \{[\s\S]{0,260}border-inline-start/)
})

test('board and achievements admin pages expose visible controls without template errors', () => {
    assert.match(membersPage, /const savingOrder = ref\(false\)/)
    assert.match(membersPage, /onFinish: \(\) => \{\s*savingOrder\.value = false/s)
    assert.match(membersPage, /class="pc-btn pc-btn--primary pc-btn--sm"/)
    assert.match(membersPage, /class="pc-btn pc-btn--secondary"/)
    assert.match(achievementsPage, /const \{ t, locale, localePath \} = useLocale\(\)/)

    assert.doesNotMatch(achievementsPage, /locale === 'ar'[\s\S]{0,40}t\('ui\.new'/)
})
