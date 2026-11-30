# Dashboard and CMS form-control design system

This document records the single visual system used by every dashboard, CMS and
authentication form control. It is deliberately a CSS-first migration: no field
names, validation rules, Inertia submissions, permissions, API payloads or
component contracts were changed.

## Scope

The system covers:

- text, email, password, number, search, URL, date, time and datetime-local inputs;
- textareas and rich-text editors;
- native and unified selects, multi-selects and status controls;
- checkboxes, radios and toggle switches;
- file inputs and their native picker buttons;
- labels, hints, required markers and validation messages;
- controls inside dashboard modals and teleported selection panels.

Public-site forms keep their own approved palette. The selectors in
`resources/css/form-controls.css` are scoped to `.pc-app`, `.pc-auth`,
`.pc-modal`, `.pc-confirm` and dashboard/auth selection panels.

## Palette authority

The immutable palette remains in `resources/css/tokens.css`:

| Role | Value |
| --- | --- |
| Navy | `#3E5172` |
| Teal | `#71BCB7` |
| Sand | `#DAC3A3` |
| Beige / wheat | `#D7C5A1` |
| White | `#FFFFFF` |

`resources/css/pcdr-identity-tokens.css` is the only place that translates those
colours into semantic UI decisions. The form system consumes these tokens:

- `--pcdr-id-form-surface`, `-hover`, `-readonly`, `-disabled`
- `--pcdr-id-form-border`, `-hover`, `--pcdr-id-form-focus`, `-focus-ring`
- `--pcdr-id-form-text`, `-placeholder`, `-disabled-text`
- `--pcdr-id-form-invalid`, `-invalid-surface`, `-valid`
- `--pcdr-id-form-selected`, `-selected-contrast`, `-selected-soft`
- `--pcdr-id-form-accent`, `-accent-soft`, `-sand-soft`
- `--pcdr-id-form-radius`, `-shadow`

Dark-mode and system-dark overrides live in the same token file. Components
never hard-code a colour or a theme-specific value.

## One stylesheet, one component contract

`resources/css/app.css` imports `resources/css/form-controls.css` once. That
file owns the shared shape and interaction states:

- 44px minimum control height, 46px on narrow viewports, and 16px font size on
  mobile to avoid iOS zoom;
- logical properties (`padding-inline`, `inset-inline`, `border-inline-start`)
  so RTL and LTR mirror without `dir` overrides;
- one focus treatment: Navy border plus a soft Navy ring;
- one invalid treatment: danger border and danger-tinted surface;
- one disabled/read-only treatment with full opacity and muted text;
- consistent custom checkboxes, radios, toggles and file-picker buttons.

`SelectionControl` is still the only select/multi-select/status component.
`resources/css/selection.css` maps its existing `--sel-*` variables onto the
same form tokens. No native `<select>` was reintroduced into Vue templates and
no emit, prop or keyboard behaviour changed.

`resources/js/Components/Ui/TextField.vue`, `CheckboxField.vue` and
`Auth/PasswordInput.vue` keep their existing props, emits and DOM structure.
They only opt into the shared class names; existing class names remain as
compatibility aliases.

## Dashboard cleanup

Duplicate form declarations in `resources/css/dashboard.css` were removed. That
file now keeps only layout-specific rules (grid spans, toolbar positioning,
password-toggle placement, page-specific sizing). Focus states use the form
tokens so no legacy teal or blue ring can win the cascade.

## Accessibility and motion

- every control has a visible focus indicator that clears the 3:1 non-text
  contrast threshold;
- invalid and required states do not rely on colour alone;
- checkbox/radio indicators remain connected to their native inputs, so
  keyboard, form submission and validation semantics are unchanged;
- transitions are disabled under `prefers-reduced-motion: reduce`;
- `color-scheme` follows the active theme for native date/time pickers and
  scrollbars.

## Verification

The browser matrix lives in `tests/Browser/FormControlsDesignTest.mjs` and is
registered in `tests/Browser/playwright.config.mjs`. It covers 390px and 1280px
viewports, light and dark themes, RTL and LTR, all control families, focus,
invalid states, disabled states and logical-property alignment. Screenshots are
written to `tests/Browser/screenshots/forms/`.

Run with:

```bash
E2E_BROWSER=firefox E2E_EMAIL='…' E2E_PASSWORD='…' \
  npx playwright test --config=tests/Browser/playwright.config.mjs \
  tests/Browser/FormControlsDesignTest.mjs --reporter=list
```

Static and unit verification for this change:

```bash
vendor/bin/pint --test
php artisan test
npm run lint
npx vue-tsc --noEmit
npm run build
```
