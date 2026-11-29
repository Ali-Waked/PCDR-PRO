import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { expect, test } from '@playwright/test'

const HERE = path.dirname(fileURLToPath(import.meta.url))
const SCREENSHOT_DIR = path.join(HERE, 'screenshots', 'page-hero')

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true })

const OLD_HERO_SELECTORS = [
  '.about-hero',
  '.standalone-hero',
  '.programs-hero',
  '.media-hero',
  '.public-gallery__hero',
  '.album-hero',
  '.partner-hero',
  '.contact-hero',
  '.complaints-hero',
  '.board-titleband',
].join(',')

const COMPARISON_PATHS = new Set([
  '/about/board',
  '/about/objectives',
  '/news',
])

const detailCache = new Map()

function innerPaths(locale) {
  const base = `/${locale}`

  return [
    `${base}/about`,
    `${base}/about/vision`,
    `${base}/about/objectives`,
    `${base}/about/achievements`,
    `${base}/about/board`,
    `${base}/programs`,
    `${base}/media`,
    `${base}/media/news`,
    `${base}/media/albums`,
    `${base}/media/stories`,
    `${base}/news`,
    `${base}/projects`,
    `${base}/success-stories`,
    `${base}/partners`,
    `${base}/contact`,
    `${base}/complaints`,
  ]
}

async function firstDetailPaths(page, locale) {
  if (detailCache.has(locale)) {
    return detailCache.get(locale)
  }

  const details = []
  for (const index of ['news', 'projects', 'success-stories', 'media/albums']) {
    const indexPath = `/${locale}/${index}`
    const response = await page.goto(indexPath, { waitUntil: 'domcontentloaded' })
    if (!response?.ok()) {
      continue
    }

    const hrefs = await page.locator('a[href]').evaluateAll((links) => links.map((link) => link.getAttribute('href')))
    const detail = hrefs.find((href) => {
      if (!href || href.startsWith('#')) {
        return false
      }

      const pathname = new URL(href, page.url()).pathname.replace(/\/+$/, '')
      return pathname.startsWith(`${indexPath}/`) && pathname.split('/').length === indexPath.split('/').length + 1
    })

    if (detail) {
      const detailUrl = new URL(detail, page.url())
      details.push(`${detailUrl.pathname}${detailUrl.search}`)
    }
  }

  detailCache.set(locale, details)

  return details
}

async function assertSharedHero(page, locale, targetPath) {
  await expect(page.locator('.page-hero')).toHaveCount(1, `${targetPath} must use exactly one shared hero`)
  await expect(page.locator('h1')).toHaveCount(1, `${targetPath} must use exactly one h1`)
  await expect(page.locator(OLD_HERO_SELECTORS)).toHaveCount(0, `${targetPath} must not keep an old hero`)

  const heading = (await page.locator('h1').innerText()).trim()
  expect(heading.length, `${targetPath} must have a non-empty h1`).toBeGreaterThan(0)
  expect(heading, `${targetPath} must not repeat the site suffix in the h1`).not.toMatch(/(?:\||—|\s-\s)\s*PCDR/i)

  const crumbLabels = await page.locator('.page-hero__crumbs').evaluate((nav) => (
    [...nav.children]
      .filter((child) => child.tagName !== 'svg')
      .map((child) => child.textContent.trim())
  ))
  expect(crumbLabels.length, `${targetPath} must have at least home and current crumbs`).toBeGreaterThanOrEqual(2)
  expect(crumbLabels[0], `${targetPath} must start with the localized home crumb`).toBe(locale === 'ar' ? 'الرئيسية' : 'Home')
  expect(crumbLabels.at(-1), `${targetPath} must end with the current page`).toBe(heading)

  const current = page.locator('.page-hero__crumbs [aria-current="page"]')
  await expect(current).toHaveCount(1, `${targetPath} must mark one current crumb`)
  expect((await current.innerText()).trim()).toBe(heading)

  const schemas = await page.locator('script[type="application/ld+json"]').evaluateAll((nodes) => (
    nodes
      .map((node) => {
        try {
          return JSON.parse(node.textContent || '')
        } catch {
          return null
        }
      })
      .filter((value) => value?.['@type'] === 'BreadcrumbList')
  ))
  expect(schemas, `${targetPath} must emit one BreadcrumbList`).toHaveLength(1)
  expect(schemas[0].itemListElement.at(-1).name).toBe(heading)

  const dimensions = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }))
  expect(dimensions.scrollWidth, `${targetPath} must not scroll horizontally`).toBeLessThanOrEqual(dimensions.innerWidth + 1)
}

async function captureComparison(page, testInfo, locale, targetPath) {
  const slug = targetPath.replace(/^\//, '').replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '')
  await page.screenshot({
    path: path.join(SCREENSHOT_DIR, `${testInfo.project.name}-${slug}.png`),
    animations: 'disabled',
  })

  const styles = await page.locator('.page-hero').evaluate((hero) => ({
    background: getComputedStyle(hero).backgroundColor,
    next: getComputedStyle(hero).getPropertyValue('--hero-next').trim(),
    curveFill: getComputedStyle(hero.querySelector('.page-hero__curve-next')).fill,
  }))

  expect(styles.background, `${targetPath} must paint the shared hero background`).not.toBe('rgba(0, 0, 0, 0)')
  expect(styles.next, `${targetPath} must expose --hero-next`).not.toBe('')
  expect(styles.curveFill, `${targetPath} must paint the wave`).not.toBe('none')
}

test('every public inner page uses the shared hero', async ({ page }, testInfo) => {
  const { locale } = testInfo.project.metadata
  const details = await firstDetailPaths(page, locale)
  const paths = [...innerPaths(locale), ...details]

  for (const targetPath of paths) {
    const response = await page.goto(targetPath, { waitUntil: 'networkidle' })
    if (response?.status() === 404) {
      continue
    }

    expect(response?.ok(), `${targetPath} responded with ${response?.status()}`).toBeTruthy()
    await assertSharedHero(page, locale, targetPath)

    const relativePath = targetPath.slice(`/${locale}`.length)
    const isArticleDetail = targetPath.startsWith(`/${locale}/news/`)
    if (COMPARISON_PATHS.has(relativePath) || isArticleDetail) {
      await captureComparison(page, testInfo, locale, targetPath)
    }
  }
})

test('homepage keeps its original slider hero', async ({ page }, testInfo) => {
  const { locale } = testInfo.project.metadata
  const response = await page.goto(`/${locale}`, { waitUntil: 'networkidle' })

  expect(response?.ok()).toBeTruthy()
  await expect(page.locator('.page-hero')).toHaveCount(0)
  await expect(page.locator('.hero')).toHaveCount(1)
})
