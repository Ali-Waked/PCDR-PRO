import { defineConfig } from '@playwright/test'

const baseURL = process.env.BASE_URL || 'http://127.0.0.1:8000'
const browserName = process.env.E2E_BROWSER === 'firefox' ? 'firefox' : 'chromium'
const launchOptions = browserName === 'chromium'
  ? {
      args: process.env.E2E_CHROME_ARGS ? process.env.E2E_CHROME_ARGS.trim().split(/\s+/) : [],
    }
  : {}

export default defineConfig({
  testDir: '.',
  testMatch: 'PublicLayoutFixesTest.mjs',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 10 * 60 * 1000,
  expect: { timeout: 10_000 },
  outputDir: './screenshots/public-layout-fixes/.artifacts',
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
  projects: [
    { name: 'chromium', use: { viewport: { width: 1440, height: 900 }, locale: 'ar', } },
  ],
})
