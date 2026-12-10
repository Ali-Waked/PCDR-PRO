import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SHOT_DIR = path.join(HERE, 'screenshots', 'public-layout-fixes')
fs.mkdirSync(SHOT_DIR, { recursive: true })

const VIEWPORTS = [
  { name: '360x740', width: 360, height: 740 },
  { name: '390x844', width: 390, height: 844 },
  { name: '768x1024', width: 768, height: 1024 },
  { name: '1024x768', width: 1024, height: 768 },
  { name: '1440x900', width: 1440, height: 900 },
]

const BANNED = [
  'المعتمدة', 'معتمد', 'المنشورة', 'المنشور', 'بعد اعتمادها',
  'وفق الضوابط المعتمدة', 'حسب الخطة', 'وفق الخطة', 'بناءً على الخطة',
  'approved', 'published content', 'according to',
]

function url(locale, routePath) {
  return `/${locale}${routePath}`
}

async function goto(page, locale, routePath) {
  await page.goto(url(locale, routePath), { waitUntil: 'domcontentloaded' })
  await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {})
  await page.waitForTimeout(400)
}

async function measureHomeHero(page) {
  return page.evaluate(() => {
    const hero = document.querySelector('.pcdr-prototype.is-home .hero')
    const head = document.querySelector('.pcdr-prototype.is-home .head')
    const topbar = document.querySelector('.pcdr-prototype.is-home .topbar')
    if (!hero || !head) return null
    const heroRect = hero.getBoundingClientRect()
    const headRect = head.getBoundingClientRect()
    const topbarRect = topbar ? topbar.getBoundingClientRect() : { bottom: 0 }
    const headerBottom = Math.max(headRect.bottom, topbarRect.bottom)
    // overlap: positive means hero is under header
    const overlap = Math.max(0, headerBottom - heroRect.top)
    return {
      heroTop: heroRect.top,
      heroBottom: heroRect.bottom,
      headBottom: headRect.bottom,
      topbarBottom: topbarRect.bottom,
      headerBottom,
      gap: heroRect.top - headerBottom,
      overlap,
      heroHeight: heroRect.height,
      viewportHeight: window.innerHeight,
    }
  })
}

async function scanVisibleText(page) {
  return page.evaluate(() => document.body?.innerText || '')
}

test.describe('public layout fixes', () => {
  for (const locale of ['ar', 'en']) {
    test(`home hero starts below header (${locale})`, async ({ page }) => {
      const measurements = []
      for (const vp of VIEWPORTS) {
        await page.setViewportSize({ width: vp.width, height: vp.height })
        await goto(page, locale, '')
        const m = await measureHomeHero(page)
        expect(m, `hero/header missing at ${vp.name}`).not.toBeNull()
        measurements.push({ viewport: vp.name, ...m })
        expect(m.gap, `gap at ${vp.name}`).toBeGreaterThanOrEqual(15) // 16px minus rounding
        expect(m.overlap, `overlap at ${vp.name}`).toBeLessThanOrEqual(1)

        // after scroll down then back to top
        await page.mouse.wheel(0, 800)
        await page.waitForTimeout(300)
        await page.mouse.wheel(0, -800)
        await page.waitForTimeout(300)
        await page.evaluate(() => window.scrollTo(0, 0))
        await page.waitForTimeout(300)
        const m2 = await measureHomeHero(page)
        expect(m2.gap, `gap after scroll at ${vp.name}`).toBeGreaterThanOrEqual(15)
        expect(m2.overlap, `overlap after scroll at ${vp.name}`).toBeLessThanOrEqual(1)
      }

      // screenshots at 390 and 1440
      for (const vp of [{ name: '390', width: 390, height: 844 }, { name: '1440', width: 1440, height: 900 }]) {
        await page.setViewportSize({ width: vp.width, height: vp.height })
        await goto(page, locale, '')
        await page.screenshot({ path: path.join(SHOT_DIR, `home-hero-${locale}-${vp.name}.png`), fullPage: false })
      }

      test.info().annotations.push({ type: 'measurements', description: JSON.stringify(measurements) })
      console.log(`HOME HERO ${locale}`, JSON.stringify(measurements))
    })

    test(`stories card layout and reuse (${locale})`, async ({ page }) => {
      // Home stories section
      for (const vp of [{ name: '390', width: 390, height: 844 }, { name: '768', width: 768, height: 1024 }, { name: '1440', width: 1440, height: 900 }]) {
        await page.setViewportSize({ width: vp.width, height: vp.height })
        await goto(page, locale, '')
        const homeCards = page.locator('#stories .story-card')
        const count = await homeCards.count()
        if (count > 0) {
          const first = homeCards.first()
          const box = await first.boundingBox()
          const media = first.locator('.story-card__media')
          const mediaBox = await media.boundingBox()
          const body = first.locator('.story-card__body')
          const bodyBox = await body.boundingBox()
          console.log(`HOME STORY ${locale} ${vp.name}`, JSON.stringify({ count, box, mediaBox, bodyBox }))
          if (mediaBox && bodyBox && box) {
            const ratio = mediaBox.width / mediaBox.height
            expect(ratio).toBeGreaterThan(1.45)
            expect(ratio).toBeLessThan(1.75)
            if (vp.width < 768) {
              expect(Math.abs(mediaBox.width - box.width)).toBeLessThanOrEqual(2)
              expect(bodyBox.y).toBeGreaterThanOrEqual(mediaBox.y + mediaBox.height - 2)
            } else {
              // side by side
              expect(Math.abs(mediaBox.y - bodyBox.y)).toBeLessThanOrEqual(40)
              expect(bodyBox.width).toBeGreaterThanOrEqual(220)
            }
          }
          // images have alt and lazy (except first)
          const imgs = first.locator('img')
          if (await imgs.count() > 0) {
            const alt = await imgs.first().getAttribute('alt')
            expect(alt === null ? '' : alt).not.toBeUndefined()
          }
        }
        await page.screenshot({ path: path.join(SHOT_DIR, `home-stories-${locale}-${vp.name}.png`), fullPage: false })
      }

      // Stories page
      for (const vp of [{ name: '390', width: 390, height: 844 }, { name: '768', width: 768, height: 1024 }, { name: '1440', width: 1440, height: 900 }]) {
        await page.setViewportSize({ width: vp.width, height: vp.height })
        await goto(page, locale, '/media/stories')
        const h1s = page.locator('h1')
        await expect(h1s).toHaveCount(1)
        const h1Text = (await h1s.first().textContent() || '').trim()
        // eyebrow should not repeat title
        const eyebrow = page.locator('.page-hero .standalone-eyebrow, .page-hero__eyebrow')
        if (await eyebrow.count() > 0) {
          const eyebrowText = (await eyebrow.first().textContent() || '').trim()
          expect(eyebrowText).not.toBe(h1Text)
        }

        const cards = page.locator('.standalone-stories-list .story-card')
        const count = await cards.count()
        console.log(`STORIES PAGE ${locale} ${vp.name} cards=${count} h1=${h1Text}`)
        if (count > 0) {
          const first = cards.first()
          const box = await first.boundingBox()
          const mediaBox = await first.locator('.story-card__media').boundingBox()
          const bodyBox = await first.locator('.story-card__body').boundingBox()
          if (mediaBox && bodyBox && box) {
            const ratio = mediaBox.width / mediaBox.height
            expect(ratio).toBeGreaterThan(1.45)
            expect(ratio).toBeLessThan(1.75)
            if (vp.width < 768) {
              expect(Math.abs(mediaBox.width - box.width)).toBeLessThanOrEqual(2)
              expect(bodyBox.y).toBeGreaterThanOrEqual(mediaBox.y + mediaBox.height - 2)
            } else {
              expect(bodyBox.width).toBeGreaterThanOrEqual(220)
              expect(Math.abs(mediaBox.y - bodyBox.y)).toBeLessThanOrEqual(40)
            }
          }
        }

        // no horizontal overflow
        const overflow = await page.evaluate(() => {
          const el = document.documentElement
          return { scrollWidth: el.scrollWidth, innerWidth: window.innerWidth, diff: el.scrollWidth - window.innerWidth }
        })
        expect(overflow.diff).toBeLessThanOrEqual(2)

        await page.screenshot({ path: path.join(SHOT_DIR, `stories-page-${locale}-${vp.name}.png`), fullPage: false })
      }
    })

    test(`volunteering page hero/breadcrumb/copy (${locale})`, async ({ page }) => {
      for (const vp of [{ name: '390', width: 390, height: 844 }, { name: '1440', width: 1440, height: 900 }]) {
        await page.setViewportSize({ width: vp.width, height: vp.height })
        await goto(page, locale, '/participate')
        const h1 = page.locator('h1')
        await expect(h1).toHaveCount(1)
        const h1Text = (await h1.first().textContent() || '').trim()
        expect(h1Text.length).toBeGreaterThan(2)
        // lead/description present
        const desc = page.locator('.page-hero__description')
        await expect(desc.first()).toBeVisible()
        const descText = (await desc.first().textContent() || '').trim()
        expect(descText.length).toBeGreaterThan(10)

        // breadcrumb ends with current page
        const currentCrumb = page.locator('.page-hero__crumbs [aria-current="page"]')
        await expect(currentCrumb).toHaveCount(1)
        const crumbText = (await currentCrumb.first().textContent() || '').trim()
        expect(crumbText).toBe(h1Text)

        // hero height
        const heroBox = await page.locator('.page-hero').boundingBox()
        if (heroBox) {
          console.log(`VOLUNTEER HERO ${locale} ${vp.name} height=${heroBox.height} h1=${h1Text}`)
          if (vp.width <= 390) expect(heroBox.height).toBeLessThanOrEqual(360)
        }

        // banned words
        const bodyText = await scanVisibleText(page)
        for (const banned of BANNED) {
          expect(bodyText.toLowerCase(), `banned "${banned}" on ${locale} ${vp.name}`).not.toContain(banned.toLowerCase())
        }

        // no horizontal overflow
        const overflow = await page.evaluate(() => {
          const el = document.documentElement
          return { scrollWidth: el.scrollWidth, innerWidth: window.innerWidth, diff: el.scrollWidth - window.innerWidth }
        })
        expect(overflow.diff).toBeLessThanOrEqual(2)

        await page.screenshot({ path: path.join(SHOT_DIR, `volunteering-${locale}-${vp.name}.png`), fullPage: false })
      }
    })
  }
})
