import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'
import { credentialsMissingReason, getCredentials, gotoWithAuth } from '../e2e/helpers/auth.mjs'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SCREENSHOT_DIR = path.join(HERE, 'screenshots')

const WIDTHS = [320, 360, 390, 414, 768, 1024, 1440]
const LOCALES = ['ar', 'en']
const THEMES = ['light', 'dark']

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true })

function viewportFor(width) {
  return { width, height: width < 640 ? 844 : 900 }
}

async function applyTheme(page, theme) {
  await page.evaluate((value) => {
    document.documentElement.dataset.theme = value
    document.documentElement.classList.toggle('dark', value === 'dark')
    document.documentElement.classList.toggle('light', value === 'light')
  }, theme)
  await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))))
}

async function assertNoHorizontalScroll(page) {
  const { scrollWidth, innerWidth } = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }))

  expect(scrollWidth, `horizontal scroll at ${innerWidth}px`).toBeLessThanOrEqual(innerWidth)
}

async function assertSquareMenuButton(page, minSize) {
  const box = await page.locator('[data-topbar-toggle]').boundingBox()
  expect(box, 'menu button has no bounding box').not.toBeNull()
  expect(box.width, `menu button is narrower than ${minSize}px`).toBeGreaterThanOrEqual(minSize)
  expect(box.height, `menu button is shorter than ${minSize}px`).toBeGreaterThanOrEqual(minSize)
  expect(Math.abs(box.width - box.height), 'menu button must be square').toBeLessThanOrEqual(0.5)
}

async function assertPanelInsideViewport(page) {
  const panel = page.locator('.pc-notify__panel')
  await expect(panel).toBeVisible()

  const box = await panel.boundingBox()
  const { innerWidth, innerHeight } = await page.evaluate(() => ({
    innerWidth: window.innerWidth,
    innerHeight: window.innerHeight,
  }))

  expect(box, 'notification panel has no bounding box').not.toBeNull()
  expect(box.x, 'notification panel starts outside the viewport').toBeGreaterThanOrEqual(-0.5)
  expect(box.y, 'notification panel starts above the viewport').toBeGreaterThanOrEqual(-0.5)
  expect(box.x + box.width, 'notification panel overflows the inline end').toBeLessThanOrEqual(innerWidth + 0.5)
  expect(box.y + box.height, 'notification panel overflows the viewport bottom').toBeLessThanOrEqual(innerHeight + 0.5)

  const markAll = panel.locator('.pc-notify__mark-all')
  await expect(markAll, 'mark-all button must be readable').toBeVisible()
  await markAll.click({ trial: true })

  return { panel, box, innerWidth, innerHeight }
}

test('admin top bar and notifications panel survive every target viewport', async ({ page }) => {
  const { email, password } = getCredentials()
  test.skip(!email || !password, credentialsMissingReason())

  page.setDefaultTimeout(20_000)
  page.setDefaultNavigationTimeout(60_000)

  for (const locale of LOCALES) {
    const target = await gotoWithAuth(page, `/${locale}/admin/users`, locale)
    expect(target.redirectedToLogin, `authentication redirected to login for ${locale}: ${JSON.stringify(target)}`).toBeFalsy()

    for (const width of WIDTHS) {
      await page.setViewportSize(viewportFor(width))

      for (const theme of THEMES) {
        await applyTheme(page, theme)
        const caseName = `${width}-${locale}-${theme}`

        await assertNoHorizontalScroll(page)
        await assertSquareMenuButton(page, width < 640 ? 44 : 38)

        await page.screenshot({ path: path.join(SCREENSHOT_DIR, `topbar-${caseName}-closed.png`) })

        const bell = page.locator('.pc-notify__trigger')
        await bell.click()
        const { innerWidth, innerHeight } = await assertPanelInsideViewport(page)

        if (width < 640) {
          const locked = await page.evaluate(() => document.body.style.overflow === 'hidden')
          expect(locked, 'mobile panel must lock body scroll').toBe(true)
        }

        await page.screenshot({ path: path.join(SCREENSHOT_DIR, `topbar-${caseName}-open.png`) })

        await page.keyboard.press('Escape')
        await expect(page.locator('.pc-notify__panel')).toHaveCount(0)
        await expect(bell).toBeFocused()

        await bell.click()
        await expect(page.locator('.pc-notify__panel')).toBeVisible()
        await page.mouse.click(innerWidth - 2, innerHeight - 2)
        await expect(page.locator('.pc-notify__panel')).toHaveCount(0)

        if (width < 640) {
          const unlocked = await page.evaluate(() => document.body.style.overflow !== 'hidden')
          expect(unlocked, 'body scroll must be restored after close').toBe(true)
        }
      }
    }
  }
})
