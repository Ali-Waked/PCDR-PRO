import { test, expect } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'
import { mkdirSync } from 'node:fs'

const desktopWidths = [1024, 1280, 1440]
const mobileWidths = [768, 390, 360]
const locales = ['ar', 'en']
const outputDir = 'tests/e2e/screenshots/nav'

function inside(box, container) {
    return Boolean(box && container)
        && box.left >= container.left - 0.5
        && box.right <= container.right + 0.5
        && box.top >= container.top - 0.5
        && box.bottom <= container.bottom + 0.5
}

async function gotoPage(page, locale, path = '') {
    await page.goto(`/${locale}${path}`, { waitUntil: 'domcontentloaded', timeout: 60_000 })
    await page.locator('.pcdr-prototype .head').waitFor()
}

async function gotoHome(page, locale) {
    await gotoPage(page, locale)
}

async function headerState(page) {
    return page.locator('.pcdr-prototype').evaluate((root) => {
        const rect = (element) => {
            if (!element || element.getClientRects().length === 0) {
                return null
            }
            const box = element.getBoundingClientRect()
            return {
                left: box.left, right: box.right, top: box.top, bottom: box.bottom,
                width: box.width, height: box.height,
            }
        }
        const navItems = Array.from(root.querySelectorAll('.desktop-nav .nav-link, .desktop-nav .nav-trigger'))
            .map(rect)
            .filter(Boolean)

        return {
            shell: rect(root),
            pill: rect(root.querySelector('.pill')),
            brand: rect(root.querySelector('.brand')),
            burger: rect(root.querySelector('.burger')),
            desktopNav: rect(root.querySelector('.desktop-nav')),
            navActions: rect(root.querySelector('.nav-actions')),
            navItems,
            menuHidden: root.querySelector('.menu')?.hidden === true,
            scrollWidth: document.documentElement.scrollWidth,
            innerWidth: window.innerWidth,
        }
    })
}

async function expectNoHorizontalScroll(page) {
    const { scrollWidth, innerWidth } = await headerState(page)
    expect(scrollWidth, 'document horizontal scroll').toBeLessThanOrEqual(innerWidth)
}

function desktopTrigger(page, key) {
    return page.locator(`.pcdr-prototype .nav-dropdown[data-nav-key="${key}"] > .nav-trigger`)
}

function desktopPanel(page, key) {
    return page.locator(`.pcdr-prototype [data-dropdown="${key}"]`)
}

test.describe('desktop horizontal navigation', () => {
    for (const locale of locales) {
        test(`${locale}: all widths fit one row without the hamburger`, async ({ page }) => {
            for (const width of desktopWidths) {
                await page.setViewportSize({ width, height: 900 })
                await gotoHome(page, locale)
                const state = await headerState(page)

                expect(state.scrollWidth, `${width} horizontal scroll`).toBeLessThanOrEqual(state.innerWidth)
                expect(state.burger, `${width} hamburger`).toBeNull()
                expect(state.desktopNav, `${width} desktop nav`).not.toBeNull()
                expect(state.navActions, `${width} nav actions`).not.toBeNull()
                expect(state.menuHidden, `${width} drawer hidden`).toBe(true)
                expect(state.navItems.length, `${width} inline links`).toBeGreaterThanOrEqual(5)

                for (const [name, box] of [
                    ['pill', state.pill], ['brand', state.brand],
                    ['desktop nav', state.desktopNav], ['actions', state.navActions],
                ]) {
                    expect(box, `${width} ${name}`).not.toBeNull()
                    expect(inside(box, state.shell), `${width} ${name} inside shell`).toBe(true)
                    expect(inside(box, state.pill), `${width} ${name} inside pill`).toBe(true)
                }

                const tops = state.navItems.map((box) => box.top)
                expect(Math.max(...tops) - Math.min(...tops), `${width} single row`).toBeLessThan(2)

                await expect(page.locator('.pcdr-prototype .burger')).toBeHidden()
                await expect(page.locator('.pcdr-prototype .desktop-nav')).toBeVisible()
            }
        })
    }

    test('dropdowns open on hover, click and keyboard, with one open at a time', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 })
        await gotoHome(page, 'en')
        const aboutTrigger = desktopTrigger(page, 'about')
        const mediaTrigger = desktopTrigger(page, 'media')
        const aboutPanel = desktopPanel(page, 'about')
        const mediaPanel = desktopPanel(page, 'media')

        await aboutTrigger.hover()
        await expect(aboutPanel).toBeVisible()
        await page.mouse.move(4, 600, { steps: 5 })
        await expect(aboutPanel).toBeHidden()

        await aboutTrigger.click()
        await expect(aboutPanel).toBeVisible()
        await aboutTrigger.click()
        await expect(aboutPanel).toBeHidden()

        await aboutTrigger.focus()
        await page.keyboard.press('ArrowDown')
        await expect(aboutPanel).toBeVisible()
        await expect(aboutPanel.locator('a').first()).toBeFocused()
        await page.keyboard.press('ArrowDown')
        await expect(aboutPanel.locator('a').nth(1)).toBeFocused()
        await page.keyboard.press('Escape')
        await expect(aboutPanel).toBeHidden()
        await expect(aboutTrigger).toBeFocused()

        await aboutTrigger.click()
        await expect(aboutPanel).toBeVisible()
        await mediaTrigger.click()
        await expect(mediaPanel).toBeVisible()
        await expect(aboutPanel).toBeHidden()

        await page.mouse.click(640, 700)
        await expect(mediaPanel).toBeHidden()
        await expectNoHorizontalScroll(page)
    })

    for (const locale of locales) {
        test(`${locale}: dropdown panels stay inside the viewport`, async ({ page }) => {
            for (const width of desktopWidths) {
                await page.setViewportSize({ width, height: 900 })
                await gotoHome(page, locale)
                const trigger = desktopTrigger(page, 'about')
                await trigger.click()
                const panel = desktopPanel(page, 'about')
                await expect(panel).toBeVisible()
                const box = await panel.boundingBox()
                expect(box.x, `${width} panel left`).toBeGreaterThanOrEqual(-0.5)
                expect(box.x + box.width, `${width} panel right`).toBeLessThanOrEqual(width + 0.5)
                await expectNoHorizontalScroll(page)
                await page.keyboard.press('Escape')
            }
        })
    }

    test('compact lg layout collapses actions into a more dropdown', async ({ page }) => {
        for (const locale of locales) {
            await page.setViewportSize({ width: 1024, height: 900 })
            await gotoHome(page, locale)
            const more = desktopTrigger(page, 'more')
            await expect(more).toBeVisible()
            await expect(page.locator('.pcdr-prototype .cta--contact')).toBeHidden()

            await more.click()
            const panel = desktopPanel(page, 'more')
            await expect(panel).toBeVisible()
            await expect(panel.locator('[data-nav-key="contact"]')).toHaveCount(1)
            await expect(panel.locator('[data-nav-key="complaints"]')).toHaveCount(1)
        }

        await page.setViewportSize({ width: 1280, height: 900 })
        await gotoHome(page, 'en')
        await expect(desktopTrigger(page, 'more')).toBeHidden()
        await expect(page.locator('.pcdr-prototype .cta--contact')).toBeVisible()
        await expect(page.locator('.pcdr-prototype .cta--complaints')).toBeVisible()
    })

    test('active route highlights links and their parent group', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 })

        await gotoPage(page, 'en', '/about/vision')
        await expect(page.locator('.pcdr-prototype .nav-dropdown[data-nav-key="about"]'))
            .toHaveClass(/is-active/)
        await expect(desktopTrigger(page, 'about')).toHaveAttribute('aria-current', 'true')
        await desktopTrigger(page, 'about').click()
        await expect(desktopPanel(page, 'about').locator('[data-nav-key="about_vision"]'))
            .toHaveAttribute('aria-current', 'page')

        await gotoPage(page, 'en', '/projects')
        await expect(page.locator('.pcdr-prototype .desktop-nav a[data-nav-key="projects"]'))
            .toHaveAttribute('aria-current', 'page')
        await expect(page.locator('.pcdr-prototype .desktop-nav a[data-nav-key="projects"]'))
            .toContainText('Projects')
        await expect(page.locator('.pcdr-prototype .desktop-nav li[data-nav-key="projects"]'))
            .toHaveClass(/is-active/)

        await gotoPage(page, 'ar', '/media/news')
        await expect(page.locator('.pcdr-prototype .nav-dropdown[data-nav-key="media"]'))
            .toHaveClass(/is-active/)
        await desktopTrigger(page, 'media').click()
        await expect(desktopPanel(page, 'media').locator('[data-nav-key="media_news"]'))
            .toHaveAttribute('aria-current', 'page')
    })

    test('language switcher is available and marks the current locale', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 })
        await gotoHome(page, 'en')
        const row = page.locator('.pcdr-prototype .lang-switch')
        await expect(row.locator('a')).toHaveCount(2)
        await expect(row.locator('a[aria-current="page"]')).toHaveAttribute('lang', 'en')
        await expect(row.locator('a[lang="ar"]')).toHaveAttribute('href', /\/ar\/?$/)
    })
})

test.describe('mobile drawer below lg', () => {
    for (const locale of locales) {
        for (const width of mobileWidths) {
            test(`${locale} ${width}: hamburger drawer uses the same menu data`, async ({ page }) => {
                await page.setViewportSize({ width, height: 844 })
                await gotoHome(page, locale)
                const burger = page.locator('.pcdr-prototype .burger')
                const menu = page.locator('.pcdr-prototype .menu')

                await expect(burger).toBeVisible()
                await expect(page.locator('.pcdr-prototype .desktop-nav')).toBeHidden()
                await expect(menu).toBeHidden()

                await burger.click()
                await expect(menu).toBeVisible()
                await expect(menu.locator(':scope > .mi[data-nav-key]')).toHaveCount(7)
                await expect(menu.locator('.lang-row a')).toHaveCount(2)
                await expectNoHorizontalScroll(page)
            })
        }
    }

    test('groups open as accordions and the active child is route-driven', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 })
        await gotoHome(page, 'en')
        await page.locator('.pcdr-prototype .burger').click()
        const menu = page.locator('.pcdr-prototype .menu')
        const about = menu.locator('.mi[data-nav-key="about"] > .mi-h')
        const media = menu.locator('.mi[data-nav-key="media"] > .mi-h')

        await about.click()
        await expect(about).toHaveAttribute('aria-expanded', 'true')
        await expect(menu.locator('#mobile-sub-about')).toBeVisible()
        await expect(media).toHaveAttribute('aria-expanded', 'false')

        await media.click()
        await expect(media).toHaveAttribute('aria-expanded', 'true')
        await expect(menu.locator('#mobile-sub-media')).toBeVisible()
        await expect(about).toHaveAttribute('aria-expanded', 'false')
        await expect(menu.locator('#mobile-sub-about')).toBeHidden()

        await page.keyboard.press('Escape')
        await expect(menu).toBeHidden()
        await expect(page.locator('.pcdr-prototype .burger')).toBeFocused()

        await gotoPage(page, 'ar', '/about/vision')
        await page.locator('.pcdr-prototype .burger').click()
        await expect(menu.locator('.mi[data-nav-key="about"] > .mi-h'))
            .toHaveAttribute('aria-expanded', 'true')
        await expect(menu.locator('[data-nav-key="about_vision"]'))
            .toHaveAttribute('aria-current', 'page')
    })

    test('outside click closes the drawer', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 844 })
        await gotoHome(page, 'ar')
        await page.locator('.pcdr-prototype .burger').click()
        const menu = page.locator('.pcdr-prototype .menu')
        await expect(menu).toBeVisible()
        await page.mouse.click(180, 700)
        await expect(menu).toBeHidden()
    })
})

test.describe('axe-core on the public header', () => {
    test('desktop header with the dropdown closed and open', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 })
        await gotoHome(page, 'en')
        const analyze = () => new AxeBuilder({ page })
            .include('.pcdr-prototype .head')
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
            .analyze()

        expect((await analyze()).violations).toEqual([])
        await desktopTrigger(page, 'about').click()
        await expect(desktopPanel(page, 'about')).toBeVisible()
        expect((await analyze()).violations).toEqual([])
    })

    test('mobile drawer closed and open', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 })
        await gotoHome(page, 'ar')
        const analyze = () => new AxeBuilder({ page })
            .include('.pcdr-prototype .head')
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
            .analyze()

        expect((await analyze()).violations).toEqual([])
        await page.locator('.pcdr-prototype .burger').click()
        await expect(page.locator('.pcdr-prototype .menu')).toBeVisible()
        expect((await analyze()).violations).toEqual([])
    })
})

test('capture header screenshots for visual review', async ({ page }) => {
    mkdirSync(`${outputDir}/after`, { recursive: true })
    for (const locale of locales) {
        for (const width of [1024, 1280, 1440, 390]) {
            await page.setViewportSize({ width, height: 900 })
            await gotoHome(page, locale)
            await page.screenshot({
                path: `${outputDir}/after/${locale}-${width}-header.png`,
                clip: { x: 0, y: 0, width, height: 130 },
            })
        }
    }
})
