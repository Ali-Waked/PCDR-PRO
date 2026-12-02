import fs from 'node:fs'
import path from 'node:path'
import { test, expect } from '@playwright/test'
import { getCredentials, gotoWithAuth, signIn, waitForApp } from './helpers/auth.mjs'
import {
  discoverAdminRoutes,
  loadFixtureIds,
  resolveRoutePath,
  routeSlug,
} from './helpers/routes.mjs'
import { SCREENSHOT_DIR, recordSkip, screenshotPath } from './helpers/report.mjs'

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true })

const LOCALES = ['ar', 'en']
const RAW_KEY = /\b(?:website\.ui|ui|admin_nav|cms|settings_page|users_page|board_page|achievements|auth)\.[a-z0-9_]+(?:\.[a-z0-9_]+)+\b/i
const TEMPLATE_LEAK = /\{\{|\}\}|@lang\(/

const FORM_ROUTES = [
  'admin.achievements.create',
  'admin.achievements.edit',
  'admin.board.terms.create',
  'admin.board.terms.edit',
  'admin.board.members.create',
  'admin.board.members.edit',
  'admin.users.create',
  'admin.users.edit',
  'cms.pillars.create',
  'cms.pillars.edit',
]

let routes = []
let fixtures = {}

function credentialsMessage() {
  const { email, password } = getCredentials()
  return `credentials=${email ? 'set' : 'missing'}/${password ? 'set' : 'missing'}`
}

async function openContext(browser, locale, options = {}) {
  const context = await browser.newContext({
    baseURL: process.env.BASE_URL || 'http://127.0.0.1:8000',
    locale: locale === 'ar' ? 'ar-SA' : 'en-US',
    colorScheme: 'light',
    reducedMotion: 'no-preference',
    viewport: { width: options.width || 1440, height: options.height || 900 },
  })
  const page = await context.newPage()
  const outcome = await signIn(page, locale)
  return { context, page, outcome }
}

function contextPath(route, locale) {
  const resolved = resolveRoutePath(route, locale, fixtures)
  if (!resolved.path) {
    recordSkip('routes', resolved.reason, { name: route.name, uri: route.uri, locale })
    return null
  }

  return resolved.path
}

async function openRoute(page, route, locale) {
  const resolved = contextPath(route, locale)
  if (!resolved) return null

  const outcome = await gotoWithAuth(page, resolved, locale)
  await waitForApp(page).catch(() => {})
  const status = outcome?.response?.status()

  if (outcome?.appError || outcome?.redirectedToLogin || (status && status >= 400)) {
    recordSkip('routes', `unreachable: ${outcome?.appError || `HTTP ${status}`}`, {
      name: route.name,
      locale,
    })
    return null
  }

  return { path: resolved, outcome }
}

test.describe('admin polish', () => {
  test.beforeAll(() => {
    routes = discoverAdminRoutes()
    fixtures = loadFixtureIds()
  })

  test('every admin route renders localized copy without raw keys or template leaks', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const failures = []

    for (const locale of LOCALES) {
      const { context, page, outcome } = await openContext(browser, locale)

      if (outcome?.skipped) {
        await context.close()
        test.skip(true, credentialsMessage())
        return
      }

      for (const route of routes) {
        if (!await openRoute(page, route, locale)) continue

        const visible = await page.evaluate(() => ({
          text: document.body.innerText,
          title: document.title,
        }))

        for (const [field, value] of Object.entries(visible)) {
          const source = String(value || '')
          const leaked = source.match(RAW_KEY)
          const template = source.match(TEMPLATE_LEAK)

          if (leaked || template) {
            failures.push(`${locale} ${route.name} (${route.uri}) ${field}: ${(leaked || template)[0]}`)
          }
        }
      }

      await context.close()
    }

    expect(failures, `Raw translation keys or template syntax were visible:\n${failures.join('\n')}`).toEqual([])
  })

  test('every admin page exposes exactly one page-level h1 and at most one breadcrumb', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const failures = []

    for (const locale of LOCALES) {
      const { context, page, outcome } = await openContext(browser, locale)

      if (outcome?.skipped) {
        await context.close()
        test.skip(true, credentialsMessage())
        return
      }

      for (const route of routes) {
        if (!await openRoute(page, route, locale)) continue

        const counts = await page.evaluate(() => ({
          h1: document.querySelectorAll('.pc-app h1, main h1').length,
          breadcrumb: document.querySelectorAll('.pc-app nav[aria-label*="breadcrumb" i], .pc-app .pc-breadcrumb, .pc-app [data-breadcrumb]').length,
        }))

        if (counts.h1 !== 1) {
          failures.push(`${locale} ${route.name}: h1 count ${counts.h1}`)
        }

        if (counts.breadcrumb > 1) {
          failures.push(`${locale} ${route.name}: breadcrumb count ${counts.breadcrumb}`)
        }
      }

      await context.close()
    }

    expect(failures, failures.join('\n')).toEqual([])
  })

  test('every admin form select exposes options in both locales', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const byName = new Map(routes.map((route) => [route.name, route]))
    const targets = FORM_ROUTES.map((name) => byName.get(name)).filter(Boolean)
    const failures = []

    for (const locale of LOCALES) {
      const { context, page, outcome } = await openContext(browser, locale)

      if (outcome?.skipped) {
        await context.close()
        test.skip(true, credentialsMessage())
        return
      }

      for (const route of targets) {
        if (!await openRoute(page, route, locale)) continue

        const nativeSelects = page.locator('.pc-app select')

        for (let index = 0; index < await nativeSelects.count(); index += 1) {
          const optionCount = await nativeSelects.nth(index).locator('option').count()
          const name = await nativeSelects.nth(index).getAttribute('name')

          if (optionCount < 1) {
            failures.push(`${locale} ${route.name} native select ${name || index}: no options`)
          }
        }

        const controls = page.locator('.pc-app .pc-selection')

        for (let index = 0; index < await controls.count(); index += 1) {
          const control = controls.nth(index)
          const trigger = control.locator('.pc-selection__trigger').first()

          if (await trigger.count() === 0) continue

          await trigger.click()
          await expect(page.locator('.pc-selection__panel').last()).toBeVisible()

          const optionCount = await page.locator('.pc-selection__panel').last().locator('.pc-selection__option').count()
          const label = await trigger.getAttribute('aria-label')
            || await control.locator('.pc-selection__label').first().innerText().catch(() => '')

          if (optionCount < 1) {
            failures.push(`${locale} ${route.name} select ${label || index}: no options`)
          }

          await page.keyboard.press('Escape')
        }
      }

      await context.close()
    }

    expect(failures, failures.join('\n')).toEqual([])
  })

  test('achievements create dialog selects are populated and submit both enum values', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const offer = routes.find((route) => route.name === 'admin.achievements.index')
    test.skip(!offer, 'admin.achievements.index was not discovered')

    const { context, page, outcome } = await openContext(browser, 'ar')

    if (outcome?.skipped) {
      await context.close()
      test.skip(true, credentialsMessage())
      return
    }

    await openRoute(page, offer, 'ar')
    await page.getByRole('button', { name: /جديد|New/i }).first().click()

    const dialog = page.locator('.pc-modal, [role="dialog"]').last()
    await expect(dialog).toBeVisible()

    const selects = dialog.locator('.pc-selection')

    for (let index = 0; index < await selects.count(); index += 1) {
      const trigger = selects.nth(index).locator('.pc-selection__trigger').first()
      await trigger.click()
      await expect(page.locator('.pc-selection__panel').last()).toBeVisible()
      expect(await page.locator('.pc-selection__panel').last().locator('.pc-selection__option').count()).toBeGreaterThan(0)
      // Toggle the panel closed through its trigger. Escape is intentionally
      // avoided because the modal treats it as "close the whole dialog".
      await trigger.click()
      await expect(page.locator('.pc-selection__panel').last()).toBeHidden()
    }

    const reportTypeOptions = dialog.locator('.pc-selection').filter({ hasText: /نوع التقرير|Report type/i }).first()
    await reportTypeOptions.locator('.pc-selection__trigger').click()
    await page.getByRole('option', { name: /مستهدفات مخططة|Planned targets/i }).click()

    const statusOptions = dialog.locator('.pc-selection').filter({ hasText: /الحالة|Status/i }).first()
    await statusOptions.locator('.pc-selection__trigger').click()
    await page.getByRole('option', { name: /مسودة|Draft/i }).click()

    let submitted = null
    await page.route('**/admin/achievements', async (route) => {
      if (route.request().method() === 'POST') {
        submitted = route.request().postDataJSON()
        await route.abort()
        return
      }

      await route.continue()
    })

    await dialog.locator('button[type="submit"], button:not([type])').filter({ hasText: /حفظ|Save|إنشاء|Create/i }).first().click()
    await expect.poll(() => submitted, { timeout: 10_000 }).not.toBeNull()

    expect(submitted?.report_type).toBe('target')
    expect(submitted?.status).toBe('draft')

    await context.close()
  })

  test('form toggle rows meet the shared target, spacing and switch contract', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const settings = routes.find((route) => route.name === 'admin.settings.index')
    test.skip(!settings, 'admin.settings.index was not discovered')

    const { context, page, outcome } = await openContext(browser, 'ar')

    if (outcome?.skipped) {
      await context.close()
      test.skip(true, credentialsMessage())
      return
    }

    await openRoute(page, settings, 'ar')

    const rows = page.locator('.pc-toggle-row')
    expect(await rows.count()).toBeGreaterThan(0)

    for (let index = 0; index < await rows.count(); index += 1) {
      const metrics = await rows.nth(index).evaluate((row) => {
        const style = getComputedStyle(row)
        const input = row.querySelector('.pc-toggle-row__input')

        return {
          height: row.getBoundingClientRect().height,
          paddingBlock: parseFloat(style.paddingTop) + parseFloat(style.paddingBottom),
          gap: parseFloat(style.columnGap || style.gap),
          role: input?.getAttribute('role'),
          ariaChecked: input?.getAttribute('aria-checked'),
          track: input ? input.getBoundingClientRect().width : 0,
          trackHeight: input ? input.getBoundingClientRect().height : 0,
          thumb: input ? parseFloat(getComputedStyle(input, '::before').width) : 0,
        }
      })

      expect(metrics.height, `row ${index} height`).toBeGreaterThanOrEqual(44)
      expect(metrics.paddingBlock, `row ${index} vertical padding`).toBeCloseTo(20, 0)
      expect([12, 14]).toContain(Math.round(metrics.gap))
      expect(metrics.role).toBe('switch')
      expect(['true', 'false']).toContain(metrics.ariaChecked)
      expect(metrics.track).toBeCloseTo(44, 0)
      expect(metrics.trackHeight).toBeCloseTo(26, 0)
      expect(metrics.thumb).toBeCloseTo(22, 0)
    }

    const focusRing = await rows.first().locator('input').evaluate((input) => {
      input.focus()
      const style = getComputedStyle(input)

      return {
        outlineWidth: parseFloat(style.outlineWidth),
        outlineColor: style.outlineColor,
      }
    })

    expect(focusRing.outlineWidth).toBeGreaterThanOrEqual(2)

    await context.close()
  })

  test('shared input icons are vertically centered and controls keep 44px height', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const users = routes.find((route) => route.name === 'admin.users.index')
    test.skip(!users, 'admin.users.index was not discovered')

    const { context, page, outcome } = await openContext(browser, 'ar')

    if (outcome?.skipped) {
      await context.close()
      test.skip(true, credentialsMessage())
      return
    }

    await openRoute(page, users, 'ar')

    const inputs = page.locator('.pc-app .pc-icon-input')

    if (await inputs.count() === 0) {
      await context.close()
      test.skip(true, 'No icon input on the users index; measurement skipped.')
      return
    }

    for (let index = 0; index < await inputs.count(); index += 1) {
      const metrics = await inputs.nth(index).evaluate((wrapper) => {
        const input = wrapper.querySelector('input')
        const icon = wrapper.querySelector('.pc-icon-input__icon')

        if (!input || !icon) return null

        const inputRect = input.getBoundingClientRect()
        const iconRect = icon.getBoundingClientRect()

        return {
          height: inputRect.height,
          centerDelta: Math.abs(
            (inputRect.top + inputRect.height / 2) - (iconRect.top + iconRect.height / 2),
          ),
        }
      })

      if (!metrics) continue

      expect(metrics.height).toBeGreaterThanOrEqual(44)
      expect(metrics.centerDelta).toBeLessThanOrEqual(0.5)
    }

    await context.close()
  })

  test('page-level buttons are opaque, at least 44px tall and use secondary or primary variants', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const targets = ['admin.settings.index', 'admin.achievements.index', 'admin.board.terms.index']
    const byName = new Map(routes.map((route) => [route.name, route]))
    const failures = []

    for (const locale of LOCALES) {
      const { context, page, outcome } = await openContext(browser, locale)

      if (outcome?.skipped) {
        await context.close()
        test.skip(true, credentialsMessage())
        return
      }

      for (const name of targets) {
        const route = byName.get(name)
        if (!route || !await openRoute(page, route, locale)) continue

        const buttons = page.locator('.pc-page-head .pc-btn, .pc-page-actions .pc-btn')

        for (let index = 0; index < await buttons.count(); index += 1) {
          const metrics = await buttons.nth(index).evaluate((button) => {
            const style = getComputedStyle(button)

            return {
              height: button.getBoundingClientRect().height,
              background: style.backgroundColor,
            }
          })

          if (metrics.height < 44) {
            failures.push(`${locale} ${name} button ${index}: height ${metrics.height}`)
          }

          if (/rgba?\([^)]*,\s*0\)/.test(metrics.background)) {
            failures.push(`${locale} ${name} button ${index}: transparent background`)
          }
        }
      }

      await context.close()
    }

    expect(failures, failures.join('\n')).toEqual([])
  })

  test('board navigation is merged, follows members and surfaces the members alias in search', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const members = routes.find((route) => route.name === 'admin.board.members.index')
    test.skip(!members, 'admin.board.members.index was not discovered')

    const { context, page, outcome } = await openContext(browser, 'ar')

    if (outcome?.skipped) {
      await context.close()
      test.skip(true, credentialsMessage())
      return
    }

    await openRoute(page, members, 'ar')

    const boardItems = page.locator('a.pc-nav-item[href*="/admin/board/"]')
    expect(await boardItems.count()).toBe(1)

    const termsLink = page.locator('a.pc-nav-item[href$="/admin/board/terms"]').first()
    await expect(termsLink).toHaveClass(/is-active/)

    const search = page.locator('.pc-nav-find input').first()
    await search.fill('أعضاء')
    await expect(page.locator('a.pc-nav-item[href$="/admin/board/members"]').first()).toBeVisible()

    await context.close()
  })

  test('capture before/after screenshots for the polished admin routes', async ({ browser }) => {
    test.skip(!getCredentials().email || !getCredentials().password, credentialsMessage())

    const names = [
      'admin.achievements.index',
      'admin.settings.index',
      'admin.board.terms.index',
      'admin.board.members.index',
      'admin.users.index',
      'cms.pillars.index',
    ]
    const byName = new Map(routes.map((route) => [route.name, route]))

    for (const locale of LOCALES) {
      for (const width of [390, 1440]) {
        const { context, page, outcome } = await openContext(browser, locale, { width, height: 900 })

        if (outcome?.skipped) {
          await context.close()
          test.skip(true, credentialsMessage())
          return
        }

        for (const name of names) {
          const route = byName.get(name)
          if (!route || !await openRoute(page, route, locale)) continue

          const file = screenshotPath('admin-polish', `${locale}-${width}-${routeSlug(name)}.png`)
          fs.mkdirSync(path.dirname(file), { recursive: true })
          await page.screenshot({ path: file, fullPage: true })
        }

        await context.close()
      }
    }
  })
})
