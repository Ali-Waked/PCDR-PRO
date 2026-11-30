import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'
import { credentialsMissingReason, getCredentials, gotoWithAuth } from '../e2e/helpers/auth.mjs'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SCREENSHOT_DIR = path.join(HERE, 'screenshots', 'notifications')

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

function createFixture() {
  const state = {
    items: [],
    reset() {
      state.items = [
        {
          id: 101,
          category: 'complaint',
          priority: 'high',
          title_key: 'complaint_submitted_title',
          preview_key: 'complaint_submitted_preview',
          resource_type: 'complaint',
          resource_id: 7,
          url: `/${currentLocale}/operations/phase5/complaints/7`,
          sensitive: true,
          read_at: null,
          created_at: new Date(Date.now() - 2 * 60_000).toISOString(),
        },
        {
          id: 102,
          category: 'content',
          priority: 'normal',
          title_key: 'content_published_title',
          preview_key: 'content_published_preview',
          resource_type: 'content',
          resource_id: 12,
          url: `/${currentLocale}/cms/content-management`,
          sensitive: false,
          read_at: new Date(Date.now() - 90 * 60_000).toISOString(),
          created_at: new Date(Date.now() - 120 * 60_000).toISOString(),
        },
      ]
    },
    unreadCount() {
      return state.items.filter((item) => ! item.read_at).length
    },
    summary() {
      return { unread_count: state.unreadCount(), notifications: state.items }
    },
  }

  let currentLocale = 'ar'
  state.setLocale = (locale) => { currentLocale = locale }
  state.reset()
  return state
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

async function assertContrast(page, label, foregroundSelector, backgroundSelector, minimum) {
  const colors = await page.evaluate(({ foregroundSelector: fg, backgroundSelector: bg }) => {
    const foreground = document.querySelector(fg)
    const background = bg ? document.querySelector(bg) : foreground
    if (! foreground || ! background) return null

    return {
      text: getComputedStyle(foreground).color,
      surface: getComputedStyle(background).backgroundColor,
    }
  }, { foregroundSelector, backgroundSelector })

  expect(colors, `${label}: missing element`).not.toBeNull()
  const foreground = parseColor(colors.text)
  const background = parseColor(colors.surface)
  expect(foreground, `${label}: unreadable foreground ${colors.text}`).not.toBeNull()
  expect(background, `${label}: unreadable surface ${colors.surface}`).not.toBeNull()
  expect(background.a, `${label}: surface must be opaque`).toBeGreaterThan(0.95)

  const ratio = contrastRatio(foreground, background)
  expect(ratio, `${label}: contrast ${ratio.toFixed(2)}:1 is below ${minimum}:1`).toBeGreaterThanOrEqual(minimum)
}

async function assertBellMatrix(page, locale, width) {
  const bell = page.locator('.pc-notify__trigger')
  const badge = page.locator('[data-notify-badge]')
  const topbar = page.locator('.pc-topbar')
  const expectedLabel = locale === 'ar' ? 'الإشعارات، 1 غير مقروءة' : 'Notifications, 1 unread'

  await expect(bell).toBeVisible()
  await expect(badge).toBeVisible()
  await expect(badge).toHaveText('1')
  await expect(bell).toHaveAttribute('aria-label', expectedLabel)
  await expect(bell).toHaveAttribute('aria-expanded', 'false')

  const bellBox = await bell.boundingBox()
  expect(bellBox, 'bell has no bounding box').not.toBeNull()
  expect(bellBox.width, `bell width at ${width}px`).toBeCloseTo(44, 0)
  expect(bellBox.height, `bell height at ${width}px`).toBeCloseTo(44, 0)

  const badgeBox = await badge.boundingBox()
  expect(badgeBox, 'badge has no bounding box').not.toBeNull()
  expect(badgeBox.height, `badge height at ${width}px`).toBeCloseTo(18, 0)
}

async function assertPanelMatrix(page, width, caseName) {
  const panel = page.locator('.pc-notify__panel')
  const topbar = page.locator('.pc-topbar')
  await expect(panel).toBeVisible()

  const topbarBox = await topbar.boundingBox()
  const panelBox = await panel.boundingBox()
  expect(topbarBox, 'top bar has no bounding box').not.toBeNull()
  expect(panelBox, 'panel has no bounding box').not.toBeNull()
  expect(panelBox.y, 'panel must start below the top bar').toBeGreaterThanOrEqual(topbarBox.y + topbarBox.height - 1)

  const backdrop = page.locator('.pc-notify__backdrop')
  if (width < 640) {
    await expect(backdrop, 'mobile panel must have a scrim').toBeVisible()
    const backdropBox = await backdrop.boundingBox()
    expect(backdropBox, 'scrim has no bounding box').not.toBeNull()
    expect(backdropBox.y, 'scrim must not cover the top bar').toBeGreaterThanOrEqual(topbarBox.y + topbarBox.height - 1)

    const bellBox = await page.locator('.pc-notify__trigger').boundingBox()
    expect(bellBox.y + bellBox.height, 'scrim must not cover the bell').toBeLessThanOrEqual(backdropBox.y + 1)
  } else {
    await expect(backdrop, 'desktop panel must not have a scrim').toBeHidden()
  }

  const rows = page.locator('li[data-notify-row]')
  await expect(rows, 'one row per notification').toHaveCount(2)
  await expect(page.locator('[data-notify-time]'), 'one time per notification').toHaveCount(2)
  await expect(rows.locator('[data-notify-time]')).toHaveCount(2)

  for (const row of await rows.all()) {
    await expect(row.locator('[data-notify-time]')).toHaveCount(1)
  }

  const unreadRow = page.locator('li[data-notify-row="unread"]')
  const readRow = page.locator('li[data-notify-row="read"]')
  await expect(unreadRow).toHaveCount(1)
  await expect(readRow).toHaveCount(1)
  await expect(unreadRow.locator('.pc-notify__read')).toBeVisible()
  await expect(readRow.locator('.pc-notify__read')).toHaveCount(0)

  const unreadBorder = await unreadRow.evaluate((element) => getComputedStyle(element).borderInlineStartColor)
  expect(unreadBorder, 'unread row must show the accent bar').not.toBe('rgba(0, 0, 0, 0)')
  expect(unreadBorder, 'unread row must show the accent bar').not.toBe('transparent')

  await assertContrast(page, `${caseName} badge`, '[data-notify-badge]', '[data-notify-badge]', 4.5)
  await assertContrast(page, `${caseName} bell icon`, '.pc-notify__trigger .pc-icon', '.pc-notify__trigger', 3)
  await assertContrast(page, `${caseName} panel title`, '.pc-notify__title-group strong', '.pc-notify__panel', 4.5)
  await assertContrast(page, `${caseName} notification time`, 'li[data-notify-row="read"] [data-notify-time]', 'li[data-notify-row="read"]', 4.5)
  await assertContrast(page, `${caseName} mark all`, '.pc-notify__mark-all', '.pc-notify__head', 4.5)

  await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${caseName}-open.png`) })
}

async function expectFocusReturned(page, bell) {
  await expect(page.locator('.pc-notify__panel')).toHaveCount(0)
  await expect(bell).toBeFocused()
}

test('notification bell and panel pass the responsive, theme and direction matrix', async ({ page }) => {
  const { email, password } = getCredentials()
  test.skip(! email || ! password, credentialsMissingReason())

  page.setDefaultTimeout(20_000)
  page.setDefaultNavigationTimeout(60_000)

  const fixture = createFixture()
  await page.route(/\/operations\/phase5\/notifications\/summary(?:\?|$)/, async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify(fixture.summary()),
    })
  })
  await page.route(/\/operations\/phase5\/notifications\/\d+\/read-json(?:\?|$)/, async (route) => {
    const id = Number(route.request().url().match(/\/notifications\/(\d+)\/read-json/)?.[1])
    const item = fixture.items.find((entry) => entry.id === id)
    if (item && ! item.read_at) {
      item.read_at = new Date().toISOString()
    }
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ ok: true, unread_count: fixture.unreadCount() }),
    })
  })
  await page.route(/\/operations\/phase5\/notifications\/read-all-json(?:\?|$)/, async (route) => {
    const now = new Date().toISOString()
    fixture.items.forEach((item) => { item.read_at = item.read_at ?? now })
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ ok: true, unread_count: fixture.unreadCount() }),
    })
  })

  for (const testCase of CASES) {
    fixture.setLocale(testCase.locale)

    for (const width of WIDTHS) {
      fixture.reset()
      await page.setViewportSize(viewportFor(width))

      const target = await gotoWithAuth(page, `/${testCase.locale}/admin/users`, testCase.locale)
      expect(
        target.redirectedToLogin,
        `authentication redirected to login for ${testCase.locale}: ${JSON.stringify(target)}`,
      ).toBeFalsy()
      await applyCase(page, testCase)

      const caseName = `${width}-${testCase.locale}-${testCase.theme}`
      const bell = page.locator('.pc-notify__trigger')

      await assertBellMatrix(page, testCase.locale, width)
      await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${caseName}-closed.png`) })

      await bell.click()
      await expect(page.locator('li[data-notify-row]')).toHaveCount(2)
      await expect(page.locator('.pc-notify__mark-all')).toBeFocused()
      await assertPanelMatrix(page, width, caseName)

      await page.keyboard.press('Escape')
      await expectFocusReturned(page, bell)

      await bell.click()
      await expect(page.locator('.pc-notify__panel')).toBeVisible()
      const viewport = page.viewportSize()
      await page.mouse.click(viewport.width - 2, viewport.height - 2)
      await expectFocusReturned(page, bell)

      await bell.click()
      await expect(page.locator('li[data-notify-row]')).toHaveCount(2)
      await page.locator('li[data-notify-row="unread"] .pc-notify__read').click()
      await expect(page.locator('[data-notify-badge]')).toHaveCount(0)
      await expect(page.locator('li[data-notify-row="unread"]')).toHaveCount(0)
      await expect(page.locator('li[data-notify-row="read"]')).toHaveCount(2)
      await expect(page.locator('.pc-notify__mark-all')).toBeDisabled()

      fixture.reset()
      await page.keyboard.press('Escape')
      await expectFocusReturned(page, bell)

      await bell.click()
      await expect(page.locator('[data-notify-badge]')).toHaveText('1')
      await page.locator('.pc-notify__mark-all').click()
      await expect(page.locator('[data-notify-badge]')).toHaveCount(0)
      await expect(page.locator('li[data-notify-row="unread"]')).toHaveCount(0)
      await expect(page.locator('.pc-notify__mark-all')).toBeDisabled()

      await page.keyboard.press('Escape')
      await expectFocusReturned(page, bell)
    }
  }
})

test('notification badge caps large unread counts at nine plus', async ({ page }) => {
  const { email, password } = getCredentials()
  test.skip(! email || ! password, credentialsMissingReason())

  page.setDefaultTimeout(20_000)
  page.setDefaultNavigationTimeout(60_000)

  await page.route(/\/operations\/phase5\/notifications\/summary(?:\?|$)/, async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        unread_count: 12,
        notifications: [{
          id: 201,
          category: 'complaint',
          priority: 'high',
          title_key: 'complaint_submitted_title',
          preview_key: 'complaint_submitted_preview',
          resource_type: 'complaint',
          resource_id: 9,
          url: '/ar/operations/phase5/complaints/9',
          sensitive: true,
          read_at: null,
          created_at: new Date().toISOString(),
        }],
      }),
    })
  })

  const target = await gotoWithAuth(page, '/ar/admin/users', 'ar')
  expect(target.redirectedToLogin, `authentication redirected to login: ${JSON.stringify(target)}`).toBeFalsy()

  await page.setViewportSize(viewportFor(390))
  await applyCase(page, CASES[0])

  const badge = page.locator('[data-notify-badge]')
  await expect(badge).toHaveText('9+')
  await expect(page.locator('.pc-notify__trigger')).toHaveAttribute('aria-label', 'الإشعارات، 12 غير مقروءة')

  const badgeBox = await badge.boundingBox()
  expect(badgeBox.height).toBeCloseTo(18, 0)

  await page.locator('.pc-notify__trigger').click()
  await expect(page.locator('[data-notify-count]')).toHaveText('9+')
  await page.screenshot({ path: path.join(SCREENSHOT_DIR, '390-ar-light-nine-plus.png') })
})
