import { expect, test } from '@playwright/test';

const LOGIN_URL = '/en/login';
const INTRO = '[data-auth-intro]';
const NAVY = 'rgb(62, 81, 114)';
const MIN_VISIBLE_MS = 2400;
const READY_FALLBACK_MS = 4500;

test.beforeEach(async ({ page }) => {
    await page.route('https://fonts.googleapis.com/**', (route) => route.fulfill({
        status: 200,
        contentType: 'text/css',
        body: '',
    }));
    await page.route('https://fonts.gstatic.com/**', (route) => route.fulfill({
        status: 200,
        contentType: 'font/woff2',
        body: '',
    }));
});

function watchRuntime(page) {
    const runtime = { consoleErrors: [], pageErrors: [], failedRequests: [] };

    page.on('console', (message) => {
        if (message.type() !== 'error') {
            return;
        }

        const source = message.location().url;
        runtime.consoleErrors.push(source ? `${message.text()} (${source})` : message.text());
    });
    page.on('pageerror', (error) => runtime.pageErrors.push(error.message));
    page.on('requestfailed', (request) => {
        const failure = request.failure()?.errorText ?? 'unknown';
        runtime.failedRequests.push(`${request.method()} ${request.url()} :: ${failure}`);
    });

    return runtime;
}

function expectCleanRuntime(runtime, allow = []) {
    const isAllowed = (text) => allow.some((pattern) => pattern.test(text));

    expect(runtime.consoleErrors.filter((text) => !isAllowed(text)), 'unexpected console errors').toEqual([]);
    expect(runtime.pageErrors.filter((text) => !isAllowed(text)), 'unexpected page errors').toEqual([]);
    expect(runtime.failedRequests.filter((text) => !isAllowed(text)), 'unexpected failed requests').toEqual([]);
}

async function isAuthReady(page) {
    return page.evaluate(() => Boolean(document.querySelector('.pc-auth.is-ready')));
}

async function hasHorizontalOverflow(page) {
    return page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
}

async function readCircleGeometry(selector, page) {
    return page.locator(selector).evaluate((node) => {
        const rect = node.getBoundingClientRect();
        return {
            width: rect.width,
            height: rect.height,
            radius: getComputedStyle(node).borderRadius,
        };
    });
}

function expectPerfectCircle(geometry, label) {
    const radius = geometry.radius.split(/\s+/)[0];
    const isCircle = radius === '50%' || Math.abs(parseFloat(radius) - geometry.width / 2) < 1;

    expect(Math.abs(geometry.width - geometry.height), `${label} width/height difference`).toBeLessThan(1);
    expect(isCircle, `${label} border radius (${geometry.radius})`).toBe(true);
}

async function expectLogoCenteredAndContained(selector, page) {
    const geometry = await page.locator(selector).evaluate((container) => {
        const image = container.querySelector('img');
        const outer = container.getBoundingClientRect();
        const inner = image.getBoundingClientRect();

        return {
            centeredX: Math.abs((inner.left + inner.right) / 2 - (outer.left + outer.right) / 2) < 1,
            centeredY: Math.abs((inner.top + inner.bottom) / 2 - (outer.top + outer.bottom) / 2) < 1,
            fits: inner.width <= outer.width + 1 && inner.height <= outer.height + 1,
            objectFit: getComputedStyle(image).objectFit,
        };
    });

    expect(geometry.centeredX, 'logo centered horizontally').toBe(true);
    expect(geometry.centeredY, 'logo centered vertically').toBe(true);
    expect(geometry.fits, 'logo fully visible').toBe(true);
    expect(geometry.objectFit, 'logo object-fit').toBe('contain');
}

async function traceAuthIntro(page) {
    await page.addInitScript(() => {
        window.__authIntroTrace = { shownAt: null, readyAt: null, leaveAt: null, removedAt: null };

        const record = () => {
            const trace = window.__authIntroTrace;
            const intro = document.querySelector('[data-auth-intro]');

            if (intro && trace.shownAt === null) {
                trace.shownAt = performance.now();
            }
            if (trace.readyAt === null && document.querySelector('.pc-auth.is-ready')) {
                trace.readyAt = performance.now();
            }
            if (intro?.dataset.introState === 'leaving' && trace.leaveAt === null) {
                trace.leaveAt = performance.now();
            }
            if (!intro && trace.shownAt !== null && trace.removedAt === null) {
                trace.removedAt = performance.now();
            }
        };

        new MutationObserver(record).observe(document, {
            attributes: true,
            attributeFilter: ['class', 'data-intro-state'],
            childList: true,
            subtree: true,
        });
        record();
    });
}

test('holds the navy logo and identity intro for at least 2.4 seconds on fast direct access', async ({ page }) => {
    const runtime = watchRuntime(page);
    await traceAuthIntro(page);
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toHaveCount(1);
    await expect(intro).toBeVisible();
    expect(await intro.evaluate((node) => getComputedStyle(node).backgroundColor)).toBe(NAVY);
    expectPerfectCircle(await readCircleGeometry('.auth-intro__glyph', page), 'intro logo container');
    await expectLogoCenteredAndContained('.auth-intro__glyph', page);
    await expect(intro.locator('img')).toHaveAttribute('src', /pcdr-logo-animated\.svg$/);
    expect(await page.evaluate(() => Boolean(
        document.elementFromPoint(innerWidth / 2, innerHeight / 2)?.closest('[data-auth-intro]'),
    ))).toBe(true);

    const identity = await intro.locator('[data-auth-intro-identity]').innerText();
    expect(identity).toContain('Participatory Community for Disaster Response');
    expect(identity).toContain('Gaza Strip');
    expect(identity).toContain('From humanitarian response to recovery and sustainable development');

    await expect.poll(() => page.evaluate(() => window.__authIntroTrace.readyAt), { timeout: 10_000 }).toBeGreaterThan(0);
    await expect.poll(() => page.evaluate(() => window.__authIntroTrace.leaveAt), { timeout: 10_000 }).toBeGreaterThan(0);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });

    const trace = await page.evaluate(() => window.__authIntroTrace);
    expect(trace.shownAt).toBeGreaterThan(0);
    expect(trace.leaveAt - trace.shownAt).toBeGreaterThanOrEqual(MIN_VISIBLE_MS);
    expect(trace.leaveAt).toBeGreaterThanOrEqual(trace.readyAt);
    expect(trace.removedAt).toBeGreaterThanOrEqual(trace.leaveAt);
    await expect(page.locator('input[name="email"]')).toBeFocused();
    expectCleanRuntime(runtime);
});

test('keeps the intro opaque while a slow official logo delays readiness', async ({ page }) => {
    const runtime = watchRuntime(page);
    await traceAuthIntro(page);
    await page.route('**/pcdr-logo-animated.svg', async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 3200));
        await route.continue();
    });

    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toBeVisible();
    expect(await isAuthReady(page)).toBe(false);

    await page.waitForTimeout(MIN_VISIBLE_MS + 100);
    await expect(intro).toBeVisible();
    await expect(intro).toHaveAttribute('data-intro-state', 'visible');

    await expect.poll(() => isAuthReady(page), { timeout: 10_000 }).toBe(true);
    await expect.poll(() => page.evaluate(() => window.__authIntroTrace.leaveAt), { timeout: 10_000 }).toBeGreaterThan(0);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });

    const trace = await page.evaluate(() => window.__authIntroTrace);
    expect(trace.leaveAt - trace.shownAt).toBeGreaterThanOrEqual(3200);
    expect(trace.leaveAt).toBeGreaterThanOrEqual(trace.readyAt);
    await expect(page.locator('input[name="email"]')).toBeVisible();
    expectCleanRuntime(runtime);
});

test('timer fallback dismisses the intro when readiness stalls past the logo delay', async ({ page }) => {
    const runtime = watchRuntime(page);
    await traceAuthIntro(page);
    await page.route('**/pcdr-logo-animated.svg', async (route) => {
        await new Promise((resolve) => setTimeout(resolve, READY_FALLBACK_MS + 2000));
        await route.abort();
    });

    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toBeVisible();
    await expect(intro).toHaveCount(0, { timeout: 12_000 });

    const trace = await page.evaluate(() => window.__authIntroTrace);
    expect(trace.leaveAt - trace.shownAt).toBeGreaterThanOrEqual(READY_FALLBACK_MS - 100);
    expect(trace.leaveAt - trace.shownAt).toBeLessThan(READY_FALLBACK_MS + 2000);
    expectCleanRuntime(runtime, [/pcdr-logo-animated\.svg/, /net::ERR_FAILED/]);
});

test('shows a navy boot canvas instead of a blank screen while CSS and JS are slow', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.route('**/build/assets/*.js', async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 4000));
        await route.continue();
    });

    await page.goto(LOGIN_URL, { waitUntil: 'commit' });

    const boot = page.locator('#pcdr-boot-intro');
    await expect(boot).toBeVisible();
    expectPerfectCircle(await readCircleGeometry('.pcdr-boot-intro__disc', page), 'boot logo container');

    const bootState = await page.evaluate(() => ({
        backgroundColor: getComputedStyle(document.querySelector('#pcdr-boot-intro')).backgroundColor,
        coversViewport: Boolean(document.elementFromPoint(innerWidth / 2, innerHeight / 2)?.closest('#pcdr-boot-intro')),
        scrollY: window.scrollY,
    }));

    expect(bootState.backgroundColor).toBe(NAVY);
    expect(bootState.coversViewport).toBe(true);
    expect(bootState.scrollY).toBe(0);

    await expect(page.locator(INTRO)).toBeVisible({ timeout: 15_000 });
    await expect(boot).toHaveCount(0);
    expectCleanRuntime(runtime);
});

test('falls back to the static logo when the animated asset fails', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.route('**/pcdr-logo-animated.svg', (route) => route.abort());
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toBeVisible();
    await expect(intro.locator('img')).toHaveAttribute('src', /pcdr-logo\.png$/);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });
    await expect(page.locator('input[name="email"]')).toBeVisible();
    expectCleanRuntime(runtime, [/pcdr-logo-animated\.svg/, /net::ERR_FAILED/]);
});

test('replays one fresh intro on Inertia return navigation and refresh', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toBeVisible();
    await expect(intro).toHaveCount(1);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });
    await expect(page.locator('input[name="email"]')).toBeFocused();

    await page.getByRole('link', { name: 'Forgot your password?' }).click();
    await expect(page).toHaveURL(/\/en\/forgot-password/);
    await expect(intro).toHaveCount(0);

    await page.goBack();
    await expect(page).toHaveURL(/\/en\/login/);
    await expect(intro).toBeVisible();
    await expect(intro).toHaveCount(1);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });

    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(intro).toBeVisible();
    await expect(intro).toHaveCount(1);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });
    expectCleanRuntime(runtime);
});

test('validation errors and password toggles do not replay the intro', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    const intro = page.locator(INTRO);
    await expect(intro).toHaveCount(0, { timeout: 10_000 });

    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.locator('input[name="email"][aria-invalid="true"]')).toHaveCount(1);
    await expect(intro).toHaveCount(0);

    const password = page.locator('input[name="password"]');
    await expect(password).toHaveAttribute('type', 'password');
    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(password).toHaveAttribute('type', 'text');
    await expect(intro).toHaveCount(0);

    await page.getByRole('button', { name: 'Hide password' }).click();
    await expect(password).toHaveAttribute('type', 'password');
    await page.locator('input[name="email"]').fill('editor@example.test');
    await expect(intro).toHaveCount(0);
    expectCleanRuntime(runtime);
});

test('official identity and tagline are exact in Arabic RTL and English LTR', async ({ page }) => {
    const runtime = watchRuntime(page);
    const cases = [
        {
            url: '/ar/login',
            direction: 'rtl',
            identity: 'جمعية العمل التشاركي في الأزمات والكوارث الخيرية – قطاع غزة',
            tagline: 'من الاستجابة الإنسانية إلى التعافي والتنمية المستدامة',
        },
        {
            url: '/en/login',
            direction: 'ltr',
            identity: 'Participatory Community for Disaster Response',
            region: 'Gaza Strip',
            tagline: 'From humanitarian response to recovery and sustainable development',
        },
    ];

    for (const item of cases) {
        await page.goto(item.url, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('html')).toHaveAttribute('dir', item.direction);

        const intro = page.locator(INTRO);
        await expect(intro).toBeVisible();
        const text = await intro.locator('[data-auth-intro-identity]').innerText();
        expect(text).toContain(item.identity);
        if (item.region) {
            expect(text).toContain(item.region);
        }
        expect(text).toContain(item.tagline);
        await expect(intro).toHaveCount(0, { timeout: 10_000 });
    }

    expectCleanRuntime(runtime);
});

test('auth shell fits phones, tablets, desktop and short or tall viewports without overflow', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.route('**/pcdr-logo-animated.svg', async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 3200));
        await route.continue();
    });
    const viewports = [
        { width: 320, height: 568 },
        { width: 360, height: 640 },
        { width: 390, height: 844 },
        { width: 430, height: 932 },
        { width: 768, height: 1024 },
        { width: 1440, height: 900 },
        { width: 390, height: 480 },
        { width: 390, height: 1100 },
    ];

    for (const viewport of viewports) {
        await page.setViewportSize(viewport);
        await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

        const intro = page.locator(INTRO);
        await expect(intro).toBeVisible();
        const introBox = await intro.boundingBox();
        expect(introBox.width).toBeGreaterThanOrEqual(viewport.width - 1);
        expect(introBox.height).toBeGreaterThanOrEqual(viewport.height - 1);
        expectPerfectCircle(await readCircleGeometry('.auth-intro__glyph', page), `${viewport.width}px logo container`);
        await expectLogoCenteredAndContained('.auth-intro__glyph', page);
        expect(await hasHorizontalOverflow(page)).toBe(false);

        await expect(intro).toHaveCount(0, { timeout: 10_000 });
        await expect(page.locator('input[name="email"]')).toBeVisible();
        await expect(page.locator('input[name="password"]')).toBeVisible();
        expect(await hasHorizontalOverflow(page)).toBe(false);
    }

    expectCleanRuntime(runtime);
});

test('does not expose the debug console on the login surface', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    await expect(page.locator(INTRO)).toHaveCount(0, { timeout: 10_000 });
    await expect(page.locator('script[src*="cdn.jsdelivr.net/npm/eruda"]')).toHaveCount(0);
    expect(await page.evaluate(() => typeof window.eruda)).toBe('undefined');
    expectCleanRuntime(runtime);
});

test('skips the intro entirely for reduced-motion visitors', async ({ page }) => {
    const runtime = watchRuntime(page);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(LOGIN_URL, { waitUntil: 'domcontentloaded' });

    await expect(page.locator('.pc-auth')).toBeVisible();
    await expect(page.locator('#pcdr-boot-intro')).toHaveCount(0);
    await expect(page.locator(INTRO)).toHaveCount(0);
    await expect(page.locator('input[name="email"]')).toBeFocused();
    expectCleanRuntime(runtime);
});
