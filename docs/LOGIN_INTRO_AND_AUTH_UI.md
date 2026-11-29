# Login introduction and authentication UI

This document describes the branded first-load introduction for the platform
login and the shared authentication shell used by every guest auth page.

## Scope

- User-facing login: `login.show` / `login.store`.
- The same visual shell is reused by password reset, email verification, and
  CMS login, but **only** `Auth/Login` plays the introduction overlay.
- The implementation lives in the main application, not in a worktree.

## First-load sequence

1. The server renders a compact navy boot canvas before CSS and JavaScript are
   available. It uses the official animated SVG with the static PNG as a CSS
   fallback and is removed when Vue mounts.
2. Vue mounts `BrandIntro.vue`, which replaces the boot canvas with the
   accessible, fixed intro overlay.
3. The overlay stays fully opaque while it waits for two independent signals:
   - a minimum visible time of **2400 ms**, measured from the first painted
     frame; and
   - an explicit login-surface readiness signal (form painted, fonts settled,
     and the official logo loaded or failed gracefully).
4. When both signals hold, the overlay fades for **500 ms** and is removed. The
   email field receives focus.
5. An upper-bound readiness timer of **4500 ms** prevents a stalled asset from
   holding the intro forever. The gate uses timers only; it does not rely on
   `animationend`.

The server boot canvas uses the same `2400 ms` delay and `500 ms` fade so the
handoff feels continuous.

## Identity and language

The intro renders the public identity from the shared `site` Inertia prop:

- Arabic: `جمعية العمل التشاركي في الأزمات والكوارث الخيرية – قطاع غزة`
- Arabic tagline: `من الاستجابة الإنسانية إلى التعافي والتنمية المستدامة`
- English: `Participatory Community for Disaster Response` with the region
  `Gaza Strip`
- English tagline: `From humanitarian response to recovery and sustainable
  development`

The region is shown as a separate line only when the published organization name
does not already contain it, which prevents a duplicated `قطاع غزة`. Direction
and locale come from `HandleInertiaRequests` and are applied to `<html>` during
Inertia navigation.

## Intro lifecycle

The intro is claimed once per document with a module-level flag in
`resources/js/Support/authIntro.js`:

- A direct load or refresh claims the intro and plays it.
- A same-document Inertia validation error re-renders `Auth/Login` without a
  `navigate` event. The claim remains held, so the intro does not replay.
- Password visibility toggles and local form input are Vue-local state and do
  not affect the claim.
- `resources/js/app.js` tracks the active page component. It releases the claim
  only when an Inertia `navigate` event moves from `Auth/Login` to a different
  component. Returning to login then plays one fresh intro.
- `sessionStorage` is intentionally not used; it would either replay too often
  or suppress a legitimate new visit.

`prefers-reduced-motion: reduce` skips the Vue intro and hides the server boot
canvas entirely.

## Assets

Only the existing official assets are used for the intro logo:

| Asset | SHA-256 |
| --- | --- |
| `public/assets/pcdr-homepage/logo/pcdr-logo-animated.svg` | `7dc83babf9f49f13e49d381d4c928e616cb41bf1285a6ead3310488aca98a80b` |
| `public/assets/pcdr-homepage/logo/pcdr-logo.png` | `5834fb72446a75cd56ed6a51a06ae1dafcaa56559c62e6906603978eb27ecb9e` |

The SVG is always attempted first. If it fails, the Vue image and the server
boot canvas fall back to the PNG. AuthLayout readiness waits for the same SVG
the intro paints, not for a CMS-configured panel logo.

## Debug console policy

`resources/views/components/devtools.blade.php` loads Eruda only when both of
these hold:

- the environment is `local`; and
- `app.debug` is enabled.

It additionally skips all user-facing auth routes: `login.*`, `password.*`,
`verification.*`, `logout`, `cms.login*`, and `cms.logout`. Production builds
never load the console because the environment check cannot pass.

## Responsive behavior

The intro and auth shell are verified at 320, 360, 390, and 430 px phone widths,
768 px tablet, 1440 px desktop, and short (480 px) and tall (1100 px) viewports.
The intro fills the viewport with safe-area padding; the auth layout collapses
to a single column on small screens and has no horizontal overflow.

## Verification

Run the targeted checks:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/LoginExperienceTest.php
node --test tests/auth-intro.test.mjs
npm run build
BASE_URL=http://127.0.0.1:8070 npm run test:e2e -- login-intro.spec.mjs
```

The E2E suite starts against a separately running Laravel server and checks
timing, RTL/LTR identity, validation and password non-replay, return navigation,
asset fallback, reduced motion, responsive overflow, Eruda absence, and browser
console/network errors.
