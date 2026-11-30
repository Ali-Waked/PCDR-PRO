import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'
import { credentialsMissingReason, getCredentials, gotoWithAuth } from '../e2e/helpers/auth.mjs'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SCREENSHOT_DIR = path.join(HERE, 'screenshots', 'forms')

const WIDTHS = [390, 1280]
const CASES = [
  { locale: 'ar', dir: 'rtl', theme: 'light' },
  { locale: 'ar', dir: 'rtl', theme: 'dark' },
  { locale: 'en', dir: 'ltr', theme: 'light' },
  { locale: 'en', dir: 'ltr', theme: 'dark' },
]

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true })

function viewportFor(width) {
  return { width, height: width < 640 ? 844 : 900 }
}

function caseName(width, testCase) {
  return `${width}-${testCase.locale}-${testCase.theme}`
}

async function applyCase(page, { locale, dir, theme }) {
  await page.evaluate(({ locale: code, dir: direction, theme: name }) => {
    document.documentElement.lang = code
    document.documentElement.dir = direction
    document.documentElement.dataset.theme = name
    document.documentElement.classList.toggle('dark', name === 'dark')
    document.documentElement.classList.toggle('light', name === 'light')
  }, { locale, dir, theme })
  await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))))
}

function parseColor(value) {
  const text = String(value).trim()
  const srgb = text.match(/^color\(srgb\s+([^/)]+)(?:\s*\/\s*([^)]+))?\)$/)
  if (srgb) {
    const channels = srgb[1].trim().split(/[\s,]+/).map((part) => Number.parseFloat(part))
    return {
      r: channels[0] * 255,
      g: channels[1] * 255,
      b: channels[2] * 255,
      a: srgb[2] ? Number.parseFloat(srgb[2]) : 1,
    }
  }

  const match = text.match(/rgba?\(([^)]+)\)/)
  if (! match) return null
  const parts = match[1].split(',').map((part) => Number.parseFloat(part.trim()))
  return { r: parts[0], g: parts[1], b: parts[2], a: parts.length > 3 ? parts[3] : 1 }
}

function luminance({ r, g, b }) {
  const channels = [r, g, b].map((value) => {
    const normalized = value / 255
    return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4
  })
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2]
}

function contrastRatio(foreground, background) {
  const first = luminance(foreground)
  const second = luminance(background)
  return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05)
}

async function readStyles(locator, properties) {
  return locator.evaluate((element, props) => {
    const computed = getComputedStyle(element)
    return Object.fromEntries(props.map((property) => [property, computed.getPropertyValue(property)]))
  }, properties)
}

function boxShadowSpread(value) {
  const match = String(value).match(/(-?[\d.]+)px\s*$/)
  return match ? Number.parseFloat(match[1]) : Number.NaN
}

async function assertControlShape(page, selector, label, { width, paddingStart = '12px', paddingEnd = '12px' } = {}) {
  const control = page.locator(selector).first()
  await expect(control, `${label}: missing control`).toHaveCount(1)

  const styles = await readStyles(control, [
    'box-sizing',
    'min-block-size',
    'padding-inline-start',
    'padding-inline-end',
    'border-top-width',
    'border-top-left-radius',
    'background-color',
    'color',
  ])

  expect(styles['box-sizing'], `${label}: border-box`).toBe('border-box')
  expect(Number.parseFloat(styles['min-block-size']), `${label}: minimum height`).toBeGreaterThanOrEqual(width < 640 ? 46 : 44)
  expect(styles['padding-inline-start'], `${label}: logical start padding`).toBe(paddingStart)
  expect(styles['padding-inline-end'], `${label}: logical end padding`).toBe(paddingEnd)
  expect(styles['border-top-width'], `${label}: border width`).toBe('1px')
  expect(styles['border-top-left-radius'], `${label}: border radius`).not.toBe('0px')

  const foreground = parseColor(styles.color)
  const background = parseColor(styles['background-color'])
  expect(foreground, `${label}: unreadable text ${styles.color}`).not.toBeNull()
  expect(background, `${label}: unreadable surface ${styles['background-color']}`).not.toBeNull()
  expect(background.a, `${label}: surface must be opaque`).toBeGreaterThan(0.95)
  const ratio = contrastRatio(foreground, background)
  expect(ratio, `${label}: contrast ${ratio.toFixed(2)}:1 is below 4.5:1`).toBeGreaterThanOrEqual(4.5)
}

async function assertInteractiveStates(page, selector, label) {
  const control = page.locator(selector).first()

  await control.evaluate((element) => { element.blur() })
  await page.waitForTimeout(200)
  const before = await readStyles(control, ['border-top-color', 'box-shadow'])
  await control.click()
  await page.waitForTimeout(200)
  const focused = await readStyles(control, ['border-top-color', 'box-shadow', 'outline-width'])
  expect(focused['box-shadow'], `${label}: focus ring`).not.toBe('none')
  expect(boxShadowSpread(focused['box-shadow']), `${label}: focus ring width`).toBeCloseTo(3, 0)
  expect(focused['outline-width'], `${label}: focus must use box-shadow`).toBe('0px')
  expect(focused['border-top-color'], `${label}: focus border`).not.toBe(before['border-top-color'])

  await control.evaluate((element) => { element.setAttribute('aria-invalid', 'true') })
  await page.waitForTimeout(200)
  const invalid = await readStyles(control, ['border-top-color', 'background-color'])
  expect(invalid['border-top-color'], `${label}: invalid border`).not.toBe(before['border-top-color'])
  expect(invalid['background-color'], `${label}: invalid surface`).not.toBe(before['background-color'])
  await control.evaluate((element) => { element.removeAttribute('aria-invalid') })

  await control.evaluate((element) => { element.disabled = true })
  await page.waitForTimeout(200)
  const disabled = await readStyles(control, ['background-color', 'color', 'cursor', 'opacity'])
  expect(disabled.cursor, `${label}: disabled cursor`).toBe('not-allowed')
  expect(disabled.opacity, `${label}: disabled opacity`).toBe('1')
  expect(disabled['background-color'], `${label}: disabled surface`).not.toBe(before['background-color'])
  await control.evaluate((element) => { element.disabled = false })
  await control.evaluate((element) => { element.blur() })
}

async function assertToggleAndChoiceStates(page) {
  const checkbox = page.locator('#pcdr-form-matrix input[type="checkbox"]').first()
  const radio = page.locator('#pcdr-form-matrix input[type="radio"]').first()
  const toggle = page.locator('#pcdr-form-matrix .pc-toggle input[type="checkbox"]').first()

  for (const [name, input] of [['checkbox', checkbox], ['radio', radio]]) {
    const styles = await readStyles(input, ['inline-size', 'block-size', 'appearance', 'border-top-left-radius'])
    expect(Number.parseFloat(styles['inline-size']), `${name}: width`).toBeCloseTo(18, 0)
    expect(Number.parseFloat(styles['block-size']), `${name}: height`).toBeCloseTo(18, 0)
    expect(styles.appearance, `${name}: custom indicator`).toBe('none')
    expect(styles['border-top-left-radius'], `${name}: radius`).not.toBe('0px')

    const unfocused = await readStyles(input, ['background-color'])
    await input.check()
    const checked = await readStyles(input, ['background-color'])
    expect(checked['background-color'], `${name}: selected surface`).not.toBe(unfocused['background-color'])

    if (name === 'checkbox') {
      const tick = await input.evaluate((element) => {
        const style = getComputedStyle(element, '::before')
        return {
          left: style.borderLeftWidth,
          bottom: style.borderBottomWidth,
          origin: style.transformOrigin,
        }
      })
      expect(tick.left, 'checkbox tick: physical left edge').toBe('2px')
      expect(tick.bottom, 'checkbox tick: physical bottom edge').toBe('2px')
      expect(tick.origin, 'checkbox tick: centered transform').toContain(' ')
    }
  }

  const toggleStyles = await readStyles(toggle, ['inline-size', 'block-size', 'border-top-left-radius'])
  expect(Number.parseFloat(toggleStyles['inline-size']), 'toggle: width').toBeCloseTo(38, 0)
  expect(Number.parseFloat(toggleStyles['block-size']), 'toggle: height').toBeCloseTo(22, 0)
  expect(Number.parseFloat(toggleStyles['border-top-left-radius']), 'toggle: pill radius').toBeGreaterThan(8)
}

async function assertSelectionSystem(page) {
  const trigger = page.locator('.pc-selection--dashboard .pc-selection__trigger').first()
  await expect(trigger, 'dashboard selection trigger').toHaveCount(1)

  const styles = await readStyles(trigger, [
    'min-block-size',
    'padding-inline-start',
    'padding-inline-end',
    'border-top-width',
    'border-top-color',
    'border-top-left-radius',
    'background-color',
    'color',
  ])
  expect(Number.parseFloat(styles['min-block-size']), 'selection: minimum height').toBeGreaterThanOrEqual(44)
  expect(styles['padding-inline-start'], 'selection: logical start padding').toBe('12px')
  expect(styles['padding-inline-end'], 'selection: chevron space').toBe('36px')
  expect(styles['border-top-width'], 'selection: border width').toBe('1px')
  expect(styles['border-top-left-radius'], 'selection: radius').not.toBe('0px')

  const surface = parseColor(styles['background-color'])
  const ink = parseColor(styles.color)
  expect(surface, `selection: unreadable surface ${styles['background-color']}`).not.toBeNull()
  expect(ink, `selection: unreadable text ${styles.color}`).not.toBeNull()
  expect(surface.a, 'selection: opaque surface').toBeGreaterThan(0.95)
  expect(contrastRatio(ink, surface), 'selection: text contrast').toBeGreaterThanOrEqual(4.5)

  await trigger.click()
  const panel = page.locator('.pc-selection__panel--dashboard').first()
  await expect(panel, 'selection panel').toBeVisible()
  const search = panel.locator('.pc-selection__search-input').first()
  await expect(search, 'teleported selection search').toBeVisible()
  const searchStyles = await readStyles(search, ['background-color', 'color'])
  const searchSurface = parseColor(searchStyles['background-color'])
  const searchInk = parseColor(searchStyles.color)
  expect(searchSurface, 'teleported search surface').not.toBeNull()
  expect(searchInk, 'teleported search text').not.toBeNull()
  expect(searchSurface.a, 'teleported search: opaque surface').toBeGreaterThan(0.95)
  expect(contrastRatio(searchInk, searchSurface), 'teleported search: text contrast').toBeGreaterThanOrEqual(4.5)

  await page.keyboard.press('Escape')
  await expect(panel, 'selection panel closes').toBeHidden()
}

async function injectMatrix(page) {
  await page.evaluate(() => {
    if (document.querySelector('#pcdr-form-matrix')) return

    const matrix = document.createElement('section')
    matrix.id = 'pcdr-form-matrix'
    matrix.className = 'pc-card'
    matrix.setAttribute('aria-label', 'Form control design matrix')
    matrix.innerHTML = `
      <div class="pc-card__head"><h2 class="pc-card__title">Form controls</h2></div>
      <div class="pc-card__body pc-form-grid">
        <label class="pc-field"><span class="pc-label">Text</span><input class="pc-input" type="text" value="Sample"></label>
        <label class="pc-field"><span class="pc-label">Email</span><input class="pc-input" type="email" dir="ltr" placeholder="name@example.test"></label>
        <label class="pc-field"><span class="pc-label">Password</span><input class="pc-input" type="password" value="secret"></label>
        <label class="pc-field"><span class="pc-label">Number</span><input class="pc-input" type="number" value="12"></label>
        <label class="pc-field"><span class="pc-label">Search</span><span class="pc-search"><input type="search" placeholder="Search"></span></label>
        <label class="pc-field"><span class="pc-label">Date</span><input class="pc-input" type="date"></label>
        <label class="pc-field"><span class="pc-label">Time</span><input class="pc-input" type="time"></label>
        <label class="pc-field"><span class="pc-label">File</span><input class="pc-input" type="file"></label>
        <label class="pc-field"><span class="pc-label">Textarea</span><textarea class="pc-textarea" rows="3">Notes</textarea></label>
        <label class="pc-field"><span class="pc-label">Select</span><select class="pc-select"><option>One</option><option>Two</option></select></label>
        <label class="pc-check"><input type="checkbox"> <span>Checkbox</span></label>
        <label class="pc-check"><input type="radio" name="matrix-radio"> <span>Radio</span></label>
        <label class="pc-toggle"><input type="checkbox" checked> <span>Toggle</span></label>
      </div>
    `

    const app = document.querySelector('.pc-app')
    app.prepend(matrix)
  })
}

async function assertMatrix(page, width, testCase) {
  const name = caseName(width, testCase)
  await injectMatrix(page)

  const scope = '#pcdr-form-matrix'
  await assertControlShape(page, `${scope} input[type="text"]`, `${name} text`, { width })
  await assertControlShape(page, `${scope} input[type="email"]`, `${name} email`, { width })
  await assertControlShape(page, `${scope} input[type="password"]`, `${name} password`, { width })
  await assertControlShape(page, `${scope} input[type="number"]`, `${name} number`, { width })
  await assertControlShape(page, `${scope} input[type="search"]`, `${name} search`, { width, paddingStart: '38px' })
  await assertControlShape(page, `${scope} input[type="date"]`, `${name} date`, { width })
  await assertControlShape(page, `${scope} input[type="time"]`, `${name} time`, { width })
  await assertControlShape(page, `${scope} input[type="file"]`, `${name} file`, { width })
  await assertControlShape(page, `${scope} textarea`, `${name} textarea`, { width })
  await assertControlShape(page, `${scope} select`, `${name} select`, { width })

  await assertInteractiveStates(page, `${scope} input[type="text"]`, `${name} text`)
  await assertToggleAndChoiceStates(page)
  await assertSelectionSystem(page)

  const colorScheme = await page.evaluate(() => getComputedStyle(document.querySelector('.pc-app')).colorScheme)
  expect(colorScheme, `${name}: native picker theme`).toContain(testCase.theme)

  await page.locator(scope).screenshot({ path: path.join(SCREENSHOT_DIR, `${name}-controls.png`) })
  await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${name}-page.png`) })
}

test('auth login controls follow the shared design system', async ({ page }) => {
  for (const testCase of CASES) {
    for (const width of WIDTHS) {
      await page.setViewportSize(viewportFor(width))
      const response = await page.goto(`/${testCase.locale}/login`, { waitUntil: 'domcontentloaded' })
      expect(response.status(), `GET /${testCase.locale}/login`).toBeLessThan(500)
      await applyCase(page, testCase)

      const name = caseName(width, testCase)
      await expect(page.locator('.pc-auth')).toBeVisible()
      await assertControlShape(page, '.pc-auth input[name="email"]', `${name} auth email`, { width })
      await assertControlShape(page, '.pc-auth input[name="password"]', `${name} auth password`, { width })
      await assertInteractiveStates(page, '.pc-auth input[name="email"]', `${name} auth email`)

      const checkbox = page.locator('.pc-auth input[name="remember"]')
      await expect(checkbox).toHaveCount(1)
      const checkboxStyles = await readStyles(checkbox, ['inline-size', 'block-size', 'appearance'])
      expect(Number.parseFloat(checkboxStyles['inline-size']), `${name} auth checkbox`).toBeCloseTo(18, 0)
      expect(checkboxStyles.appearance, `${name} auth checkbox`).toBe('none')

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${name}-auth.png`) })
    }
  }
})

test('dashboard and CMS form controls pass the responsive, theme and direction matrix', async ({ page }) => {
  const { email, password } = getCredentials()
  test.skip(! email || ! password, credentialsMissingReason())

  page.setDefaultTimeout(20_000)
  page.setDefaultNavigationTimeout(60_000)

  for (const testCase of CASES) {
    for (const width of WIDTHS) {
      await page.setViewportSize(viewportFor(width))

      const dashboard = await gotoWithAuth(page, `/${testCase.locale}/admin/users/create`, testCase.locale)
      expect(
        dashboard.redirectedToLogin,
        `dashboard authentication failed for ${testCase.locale}: ${JSON.stringify(dashboard)}`,
      ).toBeFalsy()
      await applyCase(page, testCase)

      await expect(page.locator('#pcdr-form-matrix')).toHaveCount(0)
      await assertControlShape(page, 'input[name="name"]', `${caseName(width, testCase)} real text`, { width })
      await assertControlShape(page, 'input[name="email"]', `${caseName(width, testCase)} real email`, { width })
      await assertControlShape(page, 'input[name="password"]', `${caseName(width, testCase)} real password`, { width })
      await assertMatrix(page, width, testCase)

      const cms = await gotoWithAuth(page, `/${testCase.locale}/cms/settings`, testCase.locale)
      expect(
        cms.redirectedToLogin,
        `CMS authentication failed for ${testCase.locale}: ${JSON.stringify(cms)}`,
      ).toBeFalsy()
      await applyCase(page, testCase)

      await expect(page.locator('.pc-app .pc-input').first()).toBeVisible()
      await assertControlShape(page, '.pc-app .pc-input', `${caseName(width, testCase)} CMS input`, { width })
      await assertControlShape(page, '.pc-app .pc-textarea', `${caseName(width, testCase)} CMS textarea`, { width })
      await expect(page.locator('.pc-app input[type="file"]').first(), 'CMS file control').toHaveCount(1)
      await expect(page.locator('.pc-selection--dashboard .pc-selection__trigger').first(), 'CMS selection').toHaveCount(1)
      await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${caseName(width, testCase)}-cms.png`) })
    }
  }
})
