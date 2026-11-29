import { defineConfig } from '@playwright/test'

const baseURL = process.env.BASE_URL || 'http://127.0.0.1:8000'
const browserName = process.env.E2E_BROWSER === 'firefox' ? 'firefox' : 'chromium'
const launchOptions = browserName === 'chromium'
  ? {
      args: process.env.E2E_CHROME_ARGS ? process.env.E2E_CHROME_ARGS.trim().split(/\s+/) : [],
    }
  : {}

const LOCALES = [
  { locale: 'ar', direction: 'rtl' },
  { locale: 'en', direction: 'ltr' },
]
const WIDTHS = [390, 1280]
const THEMES = ['light', 'dark']

export default defineConfig({
  testDir: '.',
  testMatch: 'PageHeroTest.mjs',
  fullyParallel: false,
  workers: 1,
  forbidOnly: !!process.env.CI,
  retries: 0,
  timeout: 15 * 60 * 1000,
  expect: { timeout: 10_000 },
  outputDir: './screenshots/page-hero/.artifacts',
  reporter: [['list']],
  use: {
    baseURL,
    browserName,
    trace: 'off',
    screenshot: 'off',
    video: 'off',
    navigationTimeout: 60_000,
    launchOptions,
  },
  projects: LOCALES.flatMap(({ locale, direction }) => WIDTHS.flatMap((width) => THEMES.map((theme) => ({
    name: `${locale}-${width}-${theme}`,
    use: {
      locale: locale === 'ar' ? 'ar' : 'en-US',
      colorScheme: theme,
      viewport: { width, height: width < 640 ? 844 : 900 },
    },
    metadata: { locale, direction, width, theme },
  })))),
})
