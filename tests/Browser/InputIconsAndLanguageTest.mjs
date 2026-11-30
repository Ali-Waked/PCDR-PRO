import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'
import { credentialsMissingReason, getCredentials, gotoWithAuth, waitForApp } from '../e2e/helpers/auth.mjs'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SCREENSHOT_DIR = path.join(HERE, 'screenshots', 'input-icons-and-language')

const WIDTHS = [320, 390, 768, 1280]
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

function routePath(url) {
  const clean = new URL(url).pathname.replace(/^\/(?:ar|en)(?=\/|$)/, '')
  return clean || '/'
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

async function readIconInputs(page) {
  return page.evaluate(() => {
    function rect(element) {
      if (!element) return null
      const box = element.getBoundingClientRect()
      return {
        left: box.left,
        right: box.right,
        top: box.top,
        bottom: box.bottom,
        width: box.width,
        height: box.height,
      }
    }

    const rtl = getComputedStyle(document.documentElement).direction === 'rtl'
    return [...document.querySelectorAll('[data-input-icon]')]
      .filter((wrapper) => wrapper.getClientRects().length > 0)
      .map((wrapper) => {
        const input = wrapper.querySelector('input')
        const styles = input ? getComputedStyle(input) : null
        return {
          label: input?.getAttribute('aria-label') || input?.placeholder || input?.name || 'input',
          classes: wrapper.className || '',
          rtl,
          input: rect(input),
          paddingStart: Number.parseFloat(styles?.paddingInlineStart ?? '0'),
          paddingEnd: Number.parseFloat(styles?.paddingInlineEnd ?? '0'),
          start: rect(wrapper.querySelector('.pc-icon-input__icon--start')),
          end: rect(wrapper.querySelector('.pc-icon-input__icon--end')),
          clear: rect(wrapper.querySelector('.pc-icon-input__action .pc-icon')),
        }
      })
  })
}

function assertIconFits(metrics, icon, side, label) {
  if (!icon || !metrics.input) return
  const inset = metrics.rtl
    ? (side === 'start' ? metrics.input.right - icon.right : icon.left - metrics.input.left)
    : (side === 'start' ? icon.left - metrics.input.left : metrics.input.right - icon.right)
  const size = Math.max(icon.width, icon.height)
  const padding = side === 'start' ? metrics.paddingStart : metrics.paddingEnd
  expect(
    padding,
    `${label}: ${side} padding ${padding}px must fit icon inset ${inset}px + size ${size}px + 8px`,
  ).toBeGreaterThanOrEqual(inset + size + 8)
}

async function assertAllIconInputsFit(page) {
  const inputs = await readIconInputs(page)
  expect(inputs.length, 'expected at least one [data-input-icon] control').toBeGreaterThan(0)
  for (const metrics of inputs) {
    assertIconFits(metrics, metrics.start, 'start', metrics.label)
    assertIconFits(metrics, metrics.end, 'end', metrics.label)
    assertIconFits(metrics, metrics.clear, 'end', `${metrics.label} clear`)
  }
}

async function assertSidebarGap(page) {
  const gap = await page.evaluate(() => {
    const search = document.querySelector('.pc-nav-find')
    const label = document.querySelector('.pc-nav-label')
    if (!search || !label) return null
    return label.getBoundingClientRect().top - search.getBoundingClientRect().bottom
  })
  expect(gap, 'sidebar search must have at least 12px before the first group label').not.toBeNull()
  expect(gap).toBeGreaterThanOrEqual(12)
}

async function assertTriggerShape(page) {
  const box = await page.locator('[data-language-trigger]').boundingBox()
  expect(box, 'language trigger has no bounding box').not.toBeNull()
  expect(box.width).toBeCloseTo(44, 0)
  expect(box.height).toBeCloseTo(44, 0)
  expect(Math.abs(box.width - box.height), 'language trigger must be square').toBeLessThanOrEqual(0.5)

  const styles = await page.locator('[data-language-trigger]').evaluate((element) => {
    const computed = getComputedStyle(element)
    return { radius: computed.borderTopLeftRadius, border: computed.borderTopWidth }
  })
  expect(Number.parseFloat(styles.radius), 'language trigger must not be a circle').toBeLessThan(16)
  expect(styles.border).toBe('1px')
}

async function assertMenuInsideViewport(page) {
  const menu = page.locator('[data-language-menu]')
  await expect(menu).toBeVisible()
  const box = await menu.boundingBox()
  const { innerWidth, innerHeight } = await page.evaluate(() => ({
    innerWidth: window.innerWidth,
    innerHeight: window.innerHeight,
  }))
  expect(box, 'language menu has no bounding box').not.toBeNull()
  expect(box.x, 'language menu starts outside the viewport').toBeGreaterThanOrEqual(-0.5)
  expect(box.y, 'language menu starts above the viewport').toBeGreaterThanOrEqual(-0.5)
  expect(box.x + box.width, 'language menu overflows inline end').toBeLessThanOrEqual(innerWidth + 0.5)
  expect(box.y + box.height, 'language menu overflows the viewport bottom').toBeLessThanOrEqual(innerHeight + 0.5)
  return { menu, box }
}

async function assertMenuRows(page) {
  const rows = page.locator('[data-language-menu] [role="menuitemradio"]')
  await expect(rows).toHaveCount(2)
  await expect(rows.filter({ hasText: 'العربية' })).toHaveCount(1)
  await expect(rows.filter({ hasText: 'English' })).toHaveCount(1)
  const checked = await rows.evaluateAll((elements) => elements.map((element) => ({
    code: element.dataset.languageCode,
    checked: element.getAttribute('aria-checked'),
    hasCheck: Boolean(element.querySelector('.pc-icon')),
  })))
  expect(checked.filter((row) => row.checked === 'true')).toHaveLength(1)
  expect(checked.find((row) => row.checked === 'true')?.hasCheck).toBe(true)
  for (const row of checked) {
    expect(row.code).toMatch(/^(ar|en)$/)
  }
}

test('icon inputs and language menu survive every target viewport, locale and theme', async ({ page }) => {
  const { email, password } = getCredentials()
  test.skip(!email || !password, credentialsMissingReason())

  page.setDefaultTimeout(20_000)
  page.setDefaultNavigationTimeout(60_000)

  for (const testCase of CASES) {
    const pathBefore = '/admin/users'
    const target = await gotoWithAuth(page, `/${testCase.locale}${pathBefore}`, testCase.locale)
    expect(target.redirectedToLogin, `authentication redirected to login: ${JSON.stringify(target)}`).toBeFalsy()
    await waitForApp(page)

    for (const width of WIDTHS) {
      await page.setViewportSize(viewportFor(width))
      await applyTheme(page, testCase.theme)

      const name = caseName(width, testCase)
      await assertNoHorizontalScroll(page)
      await assertAllIconInputsFit(page)
      await assertSidebarGap(page)
      await assertTriggerShape(page)

      const trigger = page.locator('[data-language-trigger]')
      await expect(trigger).toHaveAttribute('aria-haspopup', 'menu')
      await expect(trigger).toHaveAttribute('aria-controls', 'pc-language-menu')
      await expect(trigger).toHaveAttribute('aria-label', 'اللغة')
      await expect(trigger).toHaveAttribute('aria-expanded', 'false')

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${name}-closed.png`) })

      await trigger.click()
      await expect(trigger).toHaveAttribute('aria-expanded', 'true')
      await assertMenuInsideViewport(page)
      await assertMenuRows(page)
      await page.screenshot({ path: path.join(SCREENSHOT_DIR, `${name}-open.png`) })

      await page.keyboard.press('Escape')
      await expect(page.locator('[data-language-menu]')).toHaveCount(0)
      await expect(trigger).toBeFocused()

      if (width === 320 || width === 1280) {
        const isMobile = width === 320
        if (isMobile) {
          await page.locator('[data-topbar-toggle]').click()
          await expect(page.locator('.pc-sidebar')).toHaveClass(/is-open/)
        }
        const sidebar = page.locator('.pc-nav-find input')
        const longText = testCase.locale === 'ar'
          ? 'ابحث عن قسم طويل جدا في لوحة التحكم والمحتوى'
          : 'a very long navigation search phrase for the dashboard sidebar'
        await sidebar.fill(longText)
        const inputs = await readIconInputs(page)
        const sidebarMetrics = inputs.find((metrics) => String(metrics.classes).includes('pc-nav-find'))
        expect(sidebarMetrics, 'sidebar icon input missing').toBeTruthy()
        assertIconFits(sidebarMetrics, sidebarMetrics.start, 'start', 'sidebar long text')
        await page.locator('.pc-nav-find .pc-icon-input__action').click()
        await expect(sidebar).toHaveValue('')
        if (isMobile) {
          await page.keyboard.press('Escape')
          await expect(page.locator('.pc-sidebar')).not.toHaveClass(/is-open/)
        }

        await trigger.focus()
        await page.keyboard.press('ArrowDown')
        await expect(page.locator('[data-language-menu]')).toBeVisible()
        const activeCode = testCase.locale === 'ar' ? 'ar' : 'en'
        const otherCode = activeCode === 'ar' ? 'en' : 'ar'
        const row = (code) => page.locator(`[data-language-menu] [role="menuitemradio"][data-language-code="${code}"]`)
        await expect(row(activeCode)).toBeFocused()
        await page.keyboard.press('ArrowDown')
        await expect(row(otherCode)).toBeFocused()
        await page.keyboard.press('Home')
        await expect(row('ar')).toBeFocused()
        await page.keyboard.press('End')
        await expect(row('en')).toBeFocused()
        await row(otherCode).focus()
        await page.keyboard.press('Enter')

        await expect.poll(() => new URL(page.url()).pathname).toContain(`/${otherCode}`)
        await waitForApp(page)
        await expect(page.locator('html')).toHaveAttribute('lang', otherCode)
        await expect(page.locator('html')).toHaveAttribute('dir', otherCode === 'ar' ? 'rtl' : 'ltr')
        expect(routePath(page.url()), 'language switch must keep the same page path').toBe(pathBefore)
        await expect(page.locator('[data-language-menu]')).toHaveCount(0)

        await page.reload({ waitUntil: 'domcontentloaded' })
        await waitForApp(page)
        await expect(page.locator('html')).toHaveAttribute('lang', otherCode)
        expect(new URL(page.url()).pathname).toContain(`/${otherCode}`)

        await gotoWithAuth(page, `/${testCase.locale}${pathBefore}`, testCase.locale)
        await waitForApp(page)
        await page.setViewportSize(viewportFor(width))
        await applyTheme(page, testCase.theme)
      }

      if (width === 320) {
        const bell = page.locator('.pc-notify__trigger')
        if (await bell.count()) {
          await trigger.click()
          await expect(page.locator('[data-language-menu]')).toBeVisible()
          await bell.click()
          await expect(page.locator('[data-language-menu]')).toHaveCount(0)
          await expect(page.locator('.pc-notify__panel')).toBeVisible()
          await page.keyboard.press('Escape')
          await expect(page.locator('.pc-notify__panel')).toHaveCount(0)
        }
      }
    }
  }
})
