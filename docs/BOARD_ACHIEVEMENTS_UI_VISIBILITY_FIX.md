# Board and achievements admin controls visibility fix

This change repairs the invisible controls on `/ar/admin/board/members` and
`/ar/admin/achievements` at their shared CSS authorities. No page-specific
colour overrides or new component variants were introduced.

## Root causes

1. The identity token bridge covered `.btn-primary`, `.btn-accent` and
   `.btn-danger`, but the affected pages use the raw `.pc-btn--*` family. The
   legacy `--pc-*` values left primary icons and text on a near-identical
   background, so `UiIcon` (`stroke="currentColor"`) disappeared.
2. `form-controls.css` and `selection.css` disagreed on selection-trigger
   padding. `selection.css` used physical `padding: 8px 36px 8px 12px` plus an
   RTL mirror, so the chevron reserved space on the wrong side in RTL. The
   trigger also did not authoritatively set surface, colour and shadow.
3. Teleported selection panels live under `<body>`, outside `.pc-app`, so they
   did not receive the shared form-surface/text/placeholder authority.
4. The custom checkbox tick used logical borders (`border-inline-start` and
   `border-block-end`) with a fixed `-45deg` rotation. In RTL the glyph was
   mirrored and looked tilted backwards.
5. Two template defects made controls fail at runtime: `savingOrder` was
   referenced without being declared, and `locale` was used in the achievements
   template without being destructured from `useLocale()`.

## Fix

### Buttons and icons

`resources/css/dashboard.css` now bridges every `.pc-btn--*` variant to the
institutional identity tokens with specificity `html .pc-app .pc-btn--*`:

- primary: `--pcdr-id-action`, `--pcdr-id-action-hover`,
  `--pcdr-id-action-contrast`;
- secondary/ghost: `--pcdr-id-surface`, `--pcdr-id-surface-sunken`,
  `--pcdr-id-border-strong`, `--pcdr-id-text`;
- danger: `--pcdr-id-state-danger*`;
- all variants: a two-pixel `--pcdr-id-action` focus ring with offset.

Because the icon inherits `currentColor`, restoring the parent colour also
restores every `UiIcon` glyph.

### Selects and filters

`resources/css/form-controls.css` is now the authority for dashboard/auth
selection triggers:

- `padding-block: 12px`, `padding-inline: 12px 36px`;
- explicit `background`, `color`, `border`, `border-radius` and `box-shadow`;
- placeholder text uses `--pcdr-form-placeholder` with `opacity: 1`;
- open/focus and invalid states are explicit;
- `sm` and `lg` size variants are defined.

`resources/css/selection.css` uses the same logical padding longhands and its
RTL padding mirror was removed. The chevron remains at `inset-inline-end: 11px`,
so the reserved end space is correct in both directions.

Teleported dashboard/auth panels now receive the same form tokens, and their
search inputs get an explicit surface, text colour, placeholder colour and
focus ring.

### Checkboxes

`resources/css/form-controls.css` uses physical `border-left` and
`border-bottom` on `input[type='checkbox']::before`, with
`transform: rotate(-45deg)` and `transform-origin: center`. The tick therefore
has one orientation in LTR and RTL. Toggle switches are unaffected because their
pseudo-element resets borders and transforms.

### Template defects

`Admin/Board/Members/Index.vue` declares `savingOrder`, guards duplicate saves,
and clears the state in `onFinish`. `Admin/Achievements/Index.vue` destructures
`locale` from `useLocale()`.

## Contracts preserved

- Button props, classes, click handlers and Inertia routes are unchanged.
- Selection DOM, `role`/`aria-*` attributes, keyboard handling and teleport
  behaviour are unchanged.
- Checkbox `v-model`, native checked semantics and validation are unchanged.
- No public-site palette is remapped; all changes are scoped to dashboard/auth
  contexts and their teleported panels.
- No unrelated staged, unstaged or untracked work was altered or committed.

## Verification

```sh
node --test tests/admin-controls-visibility.test.mjs
node --test tests/selection-system.test.mjs
php artisan test --compact tests/Feature/BoardAdminUiRepairTest.php tests/Feature/AnnualAchievementsSystemTest.php
npm run build
git diff --check
```

The Playwright matrix in `tests/Browser/FormControlsDesignTest.mjs` additionally
checks computed trigger geometry, contrast, teleported-panel search styling and
checkbox tick edges across 390px/1280px, RTL/LTR and light/dark themes.
