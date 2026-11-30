import { test, expect } from '@playwright/test'

const HOME_PATH = '/ar'
const RELEVANT_ANIMATION = /^(fp-|pcdr-line-grow|pcdr-title-rise)/

async function goToImpact(page) {
    await page.goto(HOME_PATH, { waitUntil: 'networkidle' })
    await page.evaluate(() => document.fonts.ready)
    await page.evaluate(() => {
        const impact = document.querySelector('#impact')
        window.scrollTo(0, impact.getBoundingClientRect().top + window.scrollY - 220)
    })
}

function parseColor(value) {
    const match = value.match(/[\d.]+/g)?.map(Number) || []
    if (value.trim().startsWith('#')) {
        const hex = value.trim().slice(1)
        const full = hex.length === 3 ? hex.split('').map((character) => character.repeat(2)).join('') : hex
        return [0, 2, 4].map((offset) => Number.parseInt(full.slice(offset, offset + 2), 16))
    }

    return match.slice(0, 3)
}

function luminance([red, green, blue]) {
    const channels = [red, green, blue].map((channel) => {
        const normalized = channel / 255
        return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4
    })

    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2]
}

function contrastRatio(first, second) {
    const a = luminance(parseColor(first))
    const b = luminance(parseColor(second))

    return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)
}

test('fingerprint intro completes once and never replays', async ({ page }) => {
    await goToImpact(page)
    await expect(page.locator('.fp-mark')).toHaveClass(/is-playing/)
    await test.step('ink ridge animations are registered', async () => {
        await expect.poll(async () => page.evaluate(() => document.querySelector('.fp-mark')
            .getAnimations({ subtree: true })
            .filter((animation) => animation.animationName.startsWith('fp-draw'))
            .length)).toBeGreaterThanOrEqual(26)
    })

    await expect(page.locator('.fp-mark')).toHaveClass(/is-idle/, { timeout: 6000 })
    const afterIntro = await page.evaluate(() => {
        const names = document.querySelector('.fp-mark')
            .getAnimations({ subtree: true })
            .map((animation) => animation.animationName)

        return {
            intro: names.filter((name) => /^fp-(press|halo|draw|sweep)/.test(name)),
            idle: names.filter((name) => name.startsWith('fp-breathe')).length,
        }
    })
    expect(afterIntro.intro).toEqual([])
    expect(afterIntro.idle).toBeGreaterThanOrEqual(26)

    await page.evaluate(() => window.scrollTo(0, 0))
    await page.waitForTimeout(200)
    await page.evaluate(() => {
        const impact = document.querySelector('#impact')
        window.scrollTo(0, impact.getBoundingClientRect().top + window.scrollY - 220)
    })
    await page.waitForTimeout(300)

    await expect(page.locator('.fp-mark')).toHaveClass(/is-idle/)
    const afterReturn = await page.evaluate(() => document.querySelector('.fp-mark')
        .getAnimations({ subtree: true })
        .map((animation) => animation.animationName)
        .filter((name) => /^fp-(press|halo|draw|sweep)/.test(name)))
    expect(afterReturn).toEqual([])
})

test('reduced motion renders the final artwork without animations', async ({ browser }) => {
    const context = await browser.newContext({
        reducedMotion: 'reduce',
        viewport: { width: 390, height: 844 },
    })
    const page = await context.newPage()
    await goToImpact(page)

    await expect(page.locator('.fp-mark')).toHaveClass(/is-static/)
    const result = await page.evaluate((pattern) => {
        const mark = document.querySelector('.fp-mark')
        const ridge = mark.querySelector('.fp-ridge--ink')
        const styles = getComputedStyle(ridge)

        return {
            localAnimations: mark.getAnimations({ subtree: true }).length,
            globalAnimations: document.getAnimations()
                .filter((animation) => new RegExp(pattern).test(animation.animationName)).length,
            ridges: mark.querySelectorAll('.fp-ridge--ink').length,
            opacity: Number(styles.opacity),
            dashOffset: Number.parseFloat(styles.strokeDashoffset),
        }
    }, RELEVANT_ANIMATION.source)

    expect(result.localAnimations).toBe(0)
    expect(result.globalAnimations).toBe(0)
    expect(result.ridges).toBeGreaterThanOrEqual(16)
    expect(result.opacity).toBeGreaterThan(0)
    expect(result.dashOffset).toBe(0)
    await context.close()
})

test('fingerprint does not cause horizontal overflow', async ({ browser }) => {
    for (const width of [390, 1440]) {
        for (const path of ['/ar', '/en']) {
            const context = await browser.newContext({ viewport: { width, height: 900 } })
            const page = await context.newPage()
            await page.goto(path, { waitUntil: 'networkidle' })
            await page.evaluate(() => document.fonts.ready)
            const result = await page.evaluate(() => ({
                scrollWidth: document.documentElement.scrollWidth,
                innerWidth: window.innerWidth,
            }))

            expect(result.scrollWidth, `${path} at ${width}px`).toBeLessThanOrEqual(result.innerWidth)
            await context.close()
        }
    }
})

test('ridge colour has at least 3:1 contrast against the section background', async ({ page }) => {
    await goToImpact(page)
    const colors = await page.evaluate(() => ({
        ink: getComputedStyle(document.querySelector('.fp-mark')).getPropertyValue('--fp-ink').trim(),
        background: getComputedStyle(document.querySelector('.pcdr-prototype')).backgroundColor,
    }))
    const ratio = contrastRatio(colors.ink, colors.background)
    console.log(`Task 1 ridge contrast: ${ratio.toFixed(2)}:1 (${colors.ink} on ${colors.background})`)

    expect(ratio).toBeGreaterThanOrEqual(3)
})
