import { expect, test } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'
import fs from 'node:fs'
import path from 'node:path'

const SNAPSHOT_DIR = path.resolve('tests/e2e/screenshots/footer-contact/after')
const viewports = [
  { width: 390, height: 844 },
  { width: 1440, height: 900 },
]
const locales = ['ar', 'en']
const expectedKeys = [
  'phone', 'whatsapp', 'email', 'facebook', 'instagram', 'x',
  'youtube', 'linkedin', 'telegram', 'tiktok', 'snapchat', 'rss',
]

const labels = {
  ar: {
    phone: 'اتصل: +970 82 555 0100 — علي',
    whatsapp: 'واتساب: +970 59 555 0100 — علي',
    email: 'البريد الإلكتروني: hello@example.test — علي',
    facebook: 'فيسبوك — علي',
    instagram: 'إنستغرام — علي',
    x: 'إكس — علي',
    youtube: 'يوتيوب — علي',
    linkedin: 'لينكدإن — علي',
    telegram: 'تيليجرام — علي',
    tiktok: 'تيك توك — علي',
    snapchat: 'سناب شات — علي',
    rss: 'خلاصة RSS — علي',
    complaints: 'الشكاوى',
    group: 'قنوات التواصل',
    heading: 'اتصل بنا / الشكاوى :',
  },
  en: {
    phone: 'Call: +970 82 555 0100 — Ali',
    whatsapp: 'WhatsApp: +970 59 555 0100 — Ali',
    email: 'Email: hello@example.test — Ali',
    facebook: 'Facebook — Ali',
    instagram: 'Instagram — Ali',
    x: 'X — Ali',
    youtube: 'YouTube — Ali',
    linkedin: 'LinkedIn — Ali',
    telegram: 'Telegram — Ali',
    tiktok: 'TikTok — Ali',
    snapchat: 'Snapchat — Ali',
    rss: 'RSS feed — Ali',
    complaints: 'Complaints',
    group: 'Contact channels',
    heading: 'Contact us / complaints:',
  },
}

function channel(key, icon, label, url, external = true) {
  return { key, icon, label, url, external }
}

function fullFixture(locale) {
  const copy = labels[locale]

  return {
    channels: [
      channel('phone', 'phone', copy.phone, 'tel:+970825550100', false),
      channel('whatsapp', 'whatsapp', copy.whatsapp, 'https://wa.me/970595550100'),
      channel('email', 'email', copy.email, 'mailto:hello@example.test', false),
      channel('facebook', 'facebook', copy.facebook, 'https://www.facebook.com/pcdr'),
      channel('instagram', 'instagram', copy.instagram, 'https://www.instagram.com/pcdr/'),
      channel('x', 'x', copy.x, 'https://x.com/pcdr'),
      channel('youtube', 'youtube', copy.youtube, 'https://www.youtube.com/@pcdr'),
      channel('linkedin', 'linkedin', copy.linkedin, 'https://www.linkedin.com/in/pcdr/'),
      channel('telegram', 'telegram', copy.telegram, 'https://t.me/pcdr'),
      channel('tiktok', 'tiktok', copy.tiktok, 'https://www.tiktok.com/@pcdr'),
      channel('snapchat', 'snapchat', copy.snapchat, 'https://www.snapchat.com/add/pcdr'),
      channel('rss', 'rss', copy.rss, 'https://example.test/feed.xml'),
    ],
    address: 'Gaza Strip',
    hours: '09:00 - 17:00',
  }
}

async function openWithFixture(page, locale, contactChannels) {
  await page.unrouteAll()
  await page.route('**/*', async (route) => {
    if (route.request().resourceType() !== 'document') {
      await route.continue()
      return
    }

    const response = await route.fetch()
    const body = (await response.text()).replace(
      /(<script data-page="app" type="application\/json">)([\s\S]*?)(<\/script>)/,
      (match, opening, json, closing) => {
        const data = JSON.parse(json)
        data.props.site = { ...data.props.site, contactChannels }
        return `${opening}${JSON.stringify(data)}${closing}`
      },
    )

    await route.fulfill({ response, body })
  })

  await page.goto(`/${locale}`, { waitUntil: 'domcontentloaded', timeout: 60_000 })
  await expect(page.locator('footer.foot')).toBeAttached()
  await page.evaluate(() => document.fonts.ready)
}

async function metrics(page) {
  return page.evaluate(() => {
    const footer = document.querySelector('footer.foot')
    const base = footer?.querySelector('.foot-base')
    const copyright = base?.querySelector('span > span')
    const fab = document.querySelector('.prototype-footer-wrap .fab')
    const channelButtons = [...(footer?.querySelectorAll('[data-channel-key]') ?? [])]
    const style = fab ? getComputedStyle(fab) : null
    const rect = (element) => {
      const box = element?.getBoundingClientRect()
      return box ? { left: box.left, right: box.right, top: box.top, bottom: box.bottom, width: box.width, height: box.height } : null
    }
    const intersects = (first, second) => Boolean(first && second)
      && !(first.right <= second.left || second.right <= first.left || first.bottom <= second.top || second.bottom <= first.top)

    return {
      viewport: { width: window.innerWidth, height: window.innerHeight },
      direction: document.documentElement.dir,
      overflow: document.documentElement.scrollWidth - window.innerWidth,
      fab: fab ? {
        ...rect(fab),
        text: fab.innerText.trim(),
        accessibleName: fab.getAttribute('aria-label'),
        fontSize: Number.parseFloat(style.fontSize),
        backgroundColor: style.backgroundColor,
        color: style.color,
        insetInlineEnd: style.getPropertyValue('inset-inline-end'),
        borderInlineEndColor: style.getPropertyValue('border-inline-end-color'),
        borderStartStartRadius: style.getPropertyValue('border-start-start-radius'),
        borderEndStartRadius: style.getPropertyValue('border-end-start-radius'),
        borderStartEndRadius: style.getPropertyValue('border-start-end-radius'),
        borderEndEndRadius: style.getPropertyValue('border-end-end-radius'),
      } : null,
      channels: channelButtons.map((element) => ({
        key: element.dataset.channelKey,
        href: element.getAttribute('href'),
        target: element.getAttribute('target'),
        rel: element.getAttribute('rel'),
        accessibleName: element.getAttribute('aria-label'),
        tooltip: element.getAttribute('title'),
        ...rect(element),
      })),
      base: rect(base),
      copyright: rect(copyright),
      fabOverlapsLastRow: intersects(rect(fab), rect(base)),
      fabOverlapsCopyright: intersects(rect(fab), rect(copyright)),
      bottomBarLinks: [...(base?.querySelectorAll('a') ?? [])].map((element) => element.getAttribute('href')),
      bottomBarText: base?.innerText.replace(/\s+/g, ' ').trim() ?? '',
    }
  })
}

function parseColor(value) {
  const channels = value.match(/[\d.]+/g)?.map(Number) ?? []
  if (channels.length < 3) {
    return [0, 0, 0]
  }

  return channels.slice(0, 3)
}

function luminance(color) {
  const [red, green, blue] = color.map((channel) => {
    const normalized = channel / 255
    return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4
  })

  return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

function contrastRatio(foreground, background) {
  const first = luminance(foreground)
  const second = luminance(background)

  return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05)
}

async function assertNoSmallFooterText(page) {
  const small = await page.locator('footer.foot').evaluate((footer) => {
    const rows = []
    const walker = document.createTreeWalker(footer, NodeFilter.SHOW_TEXT)
    let node = walker.nextNode()

    while (node) {
      const text = node.textContent.replace(/\s+/g, ' ').trim()
      const element = node.parentElement
      const style = element ? getComputedStyle(element) : null
      const rect = element?.getBoundingClientRect()
      if (text && element && style && style.visibility === 'visible' && style.display !== 'none' && rect?.width && rect.height) {
        const size = Number.parseFloat(style.fontSize)
        if (size < 13) {
          rows.push(`${size}px "${text.slice(0, 50)}"`)
        }
      }

      node = walker.nextNode()
    }

    return rows
  })

  expect(small, `footer text below 13px: ${small.join(', ')}`).toEqual([])
}

async function assertTooltips(page, expected) {
  const buttons = page.locator('[data-channel-key]')
  await expect(buttons).toHaveCount(expected.length)

  for (let index = 0; index < expected.length; index += 1) {
    const button = buttons.nth(index)
    await button.focus()

    const tooltip = page.locator('[data-channel-tooltip]')
    await expect(tooltip).toBeVisible()
    await expect(tooltip).toHaveText(expected[index].label)

    const details = await button.evaluate((element) => {
      const describedBy = element.getAttribute('aria-describedby')
      const target = describedBy ? document.getElementById(describedBy) : null
      return {
        describedBy,
        role: target?.getAttribute('role'),
        text: target?.textContent?.trim(),
        backgroundColor: target ? getComputedStyle(target).backgroundColor : '',
        color: target ? getComputedStyle(target).color : '',
      }
    })
    expect(details.role).toBe('tooltip')
    expect(details.text).toBe(expected[index].label)
    expect(contrastRatio(parseColor(details.color), parseColor(details.backgroundColor))).toBeGreaterThanOrEqual(4.5)

    const box = await tooltip.boundingBox()
    const viewport = page.viewportSize()
    expect(box.x, `tooltip ${index} left edge`).toBeGreaterThanOrEqual(0)
    expect(box.y, `tooltip ${index} top edge`).toBeGreaterThanOrEqual(0)
    expect(box.x + box.width, `tooltip ${index} right edge`).toBeLessThanOrEqual(viewport.width)
    expect(box.y + box.height, `tooltip ${index} bottom edge`).toBeLessThanOrEqual(viewport.height)

    await button.blur()
  }
}

fs.mkdirSync(SNAPSHOT_DIR, { recursive: true })
const measurements = []

for (const viewport of viewports) {
  for (const locale of locales) {
    test.describe(`footer contacts ${locale} ${viewport.width}x${viewport.height}`, () => {
      test.use({ viewport })

      test('floating button, channel icons, bottom bar and accessibility meet the contract', async ({ page }) => {
        const fixture = fullFixture(locale)
        await openWithFixture(page, locale, fixture)
        await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight))
        await page.waitForTimeout(200)

        const measured = await metrics(page)
        measurements.push({ locale, viewport: `${viewport.width}x${viewport.height}`, ...measured })

        expect(measured.direction).toBe(locale === 'ar' ? 'rtl' : 'ltr')
        expect(measured.overflow).toBe(0)
        expect(measured.fab.text).toBe(labels[locale].complaints)
        expect(measured.fab.text).not.toContain(locale === 'ar' ? 'اتصل بنا' : 'Contact us')
        expect(measured.fab.accessibleName).toBe(labels[locale].complaints)
        expect(measured.fab.height).toBeGreaterThanOrEqual(44)
        expect(measured.fab.fontSize).toBeGreaterThanOrEqual(14)
        expect(contrastRatio(parseColor(measured.fab.color), parseColor(measured.fab.backgroundColor))).toBeGreaterThanOrEqual(4.5)
        expect(measured.fabOverlapsLastRow).toBe(false)
        expect(measured.fabOverlapsCopyright).toBe(false)

        if (locale === 'ar') {
          expect(measured.fab.left).toBe(0)
        } else {
          expect(Math.round(measured.fab.right)).toBe(viewport.width)
        }

        await expect(page.locator('footer.foot [data-contact-channels] [role="group"]')).toHaveAttribute('aria-label', labels[locale].group)
        expect(measured.channels.map((item) => item.key)).toEqual(expectedKeys)
        expect(measured.channels.map((item) => item.href)).toEqual(fixture.channels.map((item) => item.url))
        expect(measured.channels.map((item) => item.accessibleName)).toEqual(fixture.channels.map((item) => item.label))
        expect(measured.channels.map((item) => item.tooltip)).toEqual(fixture.channels.map((item) => item.label))

        for (const item of measured.channels) {
          expect(item.width).toBeGreaterThanOrEqual(44)
          expect(item.height).toBeGreaterThanOrEqual(44)
          if (item.key === 'phone' || item.key === 'email') {
            expect(item.target).toBeNull()
            expect(item.rel).toBeNull()
          } else {
            expect(item.target).toBe('_blank')
            expect(item.rel).toContain('noopener')
            expect(item.rel).toContain('noreferrer')
          }
        }

        await expect(page.locator('[data-contact-address]')).toHaveText('Gaza Strip')
        await expect(page.locator('[data-contact-hours]')).toHaveText('09:00 - 17:00')
        await expect(page.locator('footer.foot [data-contact-channels]')).toHaveCount(1)
        await expect(page.locator('footer.foot .foot-base a[href^="tel:"]')).toHaveCount(0)
        await expect(page.locator('footer.foot .foot-base a[href^="mailto:"]')).toHaveCount(0)
        await expect(page.locator('footer.foot .foot-base a[href*="wa.me"]')).toHaveCount(0)

        for (const forbidden of ['hello@example.test', '+970 82 555 0100', 'Gaza Strip', '09:00 - 17:00', 'Ali', 'علي', 'واتساب', 'WhatsApp']) {
          expect(measured.bottomBarText, `bottom bar contains ${forbidden}`).not.toContain(forbidden)
        }

        await assertNoSmallFooterText(page)

        const firstChannel = page.locator('[data-channel-key]').first()
        await firstChannel.focus()
        await page.keyboard.press('Tab')
        await page.keyboard.press('Shift+Tab')
        const outline = await firstChannel.evaluate((element) => {
          const style = getComputedStyle(element)
          return { width: style.outlineWidth, offset: style.outlineOffset, color: style.outlineColor }
        })
        expect(outline.width).toBe('3px')
        expect(outline.offset).toBe('3px')
        expect(outline.color).toBe('rgb(113, 188, 183)')

        await assertTooltips(page, fixture.channels)

        const axe = await new AxeBuilder({ page }).include('footer.foot').analyze()
        expect(axe.violations, `axe violations: ${JSON.stringify(axe.violations, null, 2)}`).toEqual([])

        await page.locator('footer.foot .foot-grid').screenshot({ path: path.join(SNAPSHOT_DIR, `footer-top-${locale}-${viewport.width}.png`) })
        await page.locator('footer.foot .foot-base').screenshot({ path: path.join(SNAPSHOT_DIR, `footer-bottom-${locale}-${viewport.width}.png`) })
        await page.screenshot({ path: path.join(SNAPSHOT_DIR, `bottom-with-fab-${locale}-${viewport.width}.png`), animations: 'disabled' })
      })

      test('two channels, unknown types, unsafe URLs and empty settings render correctly', async ({ page }) => {
        const two = fullFixture(locale).channels.slice(0, 2)
        await openWithFixture(page, locale, { channels: two, address: '', hours: '' })
        await expect(page.locator('[data-channel-key]')).toHaveCount(2)
        await expect(page.locator('[data-contact-address]')).toHaveCount(0)
        await expect(page.locator('[data-contact-hours]')).toHaveCount(0)
        expect((await metrics(page)).overflow).toBe(0)

        await openWithFixture(page, locale, {
          channels: [
            channel('other', 'link', locale === 'ar' ? 'الصفحة المجتمعية' : 'Community page', 'https://example.test/community'),
          ],
          address: '',
          hours: '',
        })
        await expect(page.locator('[data-channel-key]')).toHaveCount(1)
        await expect(page.locator('[data-channel-key]')).toHaveAttribute('aria-label', locale === 'ar' ? 'الصفحة المجتمعية' : 'Community page')
        expect((await metrics(page)).overflow).toBe(0)

        await openWithFixture(page, locale, { channels: [], address: '', hours: '' })
        await expect(page.locator('[data-contact-channels]')).toHaveCount(0)
        await expect(page.locator('[data-channel-key]')).toHaveCount(0)
        await expect(page.locator('footer.foot section').nth(1)).toContainText(labels[locale].heading)
        expect((await metrics(page)).overflow).toBe(0)
      })
    })
  }
}

test.afterAll(() => {
  fs.writeFileSync(path.join(SNAPSHOT_DIR, 'measurements.json'), JSON.stringify(measurements, null, 2))
})
