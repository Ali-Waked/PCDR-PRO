# Footer Introductory Video CMS

Status: implemented editor and integration guide
Audience: CMS editors, backend and frontend maintainers, QA
Applies to: `resources/js/Pages/Cms/Settings/Index.vue`, `resources/js/Components/Cms/FooterVideoPreview.vue` and `resources/js/Components/RedesignHome/ProPrototypeFooter.vue`

## 1. Single source of truth

The introductory video is configured in the CMS dashboard under **Site settings** (`/{locale}/cms/settings`), in the **Introductory video** card. There is no separate video module, no second database table and no frontend-only setting. Legacy homepage `footer-video` items are left untouched and are not read by the public player.

The video URL is the source of truth. The provider is detected automatically from the URL hostname; editors never choose a provider.

| Canonical key | Type | Default | Purpose |
| --- | --- | --- | --- |
| `footer.video.url` | `video_url` | `null` | HTTPS YouTube or Facebook video URL. Stored as submitted; delivered publicly only after canonicalization. |
| `footer.video.title` | localized `text` | Arabic `الفيلم التعريفي بالجمعية`, English `Association Introduction Film` | Title above the player and accessible name for the play button/iframe. |
| `footer.video.visible` | `boolean` | `1` | Shows or hides the footer section without deleting configuration. |
| `footer.video.poster_media_id` | `media` | `null` | Legacy backward-compatibility value. Kept in storage and in the public payload, but it is no longer exposed in the editor form. |

The keys are declared once in `App\Support\SiteSettingsCatalog`. `SiteSettingsSeeder` initializes only missing values and never overwrites an editor's saved value. The obsolete `footer.video.provider` setting was removed from the catalogue and seeder; a forward migration deletes the old row from existing databases.

## 2. CMS editing and preview

An editor with `settings.update` permission sees the dedicated **Introductory video** card at the top of Site settings. The card contains only:

- Arabic video title;
- English video title;
- video URL;
- a read-only detected-provider indicator (`YouTube`, `Facebook`, `Unsupported URL` or the empty-state hint);
- enable/disable visibility;
- a live backend preview;
- the Save button.

There is no provider dropdown, media-library picker, poster upload, manual iframe field or manual embed-URL field. The detected-provider indicator is immediate and presentation-only; the server remains authoritative.

The preview endpoint is `POST /{locale}/cms/settings/video-preview`. It accepts only `{ url }`, validates it with `PreviewFooterVideoRequest`, detects the provider, and returns the canonical `provider`, `url`, `embedUrl`, `sandbox` and `allow` values. It never accepts raw iframe HTML and never requires the setting to be saved first. A successful preview proves the URL passed the allowlist; it cannot prove that the provider will actually stream the video in a third-party frame.

All form labels and option texts come from `website.ui`, which is shared with the frontend as the Inertia `ui` prop. Translation keys were previously placed in `lang/{locale}/ui.php` while `useI18n()` reads `page.props.ui`, which made selects and labels appear empty; that mismatch has been removed.

Saving any setting flushes the cached public site, homepage and navigation payloads, so public changes appear immediately on the next request.

## 3. Server-side detection, validation and canonicalization

`App\Support\VideoEmbed` is the only authoritative resolver. `VideoEmbed::resolve(null, $url)` detects the provider from an allowlisted HTTPS hostname. An explicit provider argument is accepted only for backwards compatibility with older stored data; it can never bypass the hostname allowlist.

The resolver rejects empty or malformed URLs, whitespace/control characters, `<`, `>`, `"`, `'`, non-HTTPS schemes, non-default ports, embedded credentials, unsupported hosts, arbitrary iframe markup, `javascript:` and `data:` schemes. `resources/js/Support/videoProvider.js` mirrors only the hostname allowlist so the admin indicator can respond without a network request.

### YouTube

Accepted, HTTPS only:

- hosts: `youtube.com`, `www.youtube.com`, `m.youtube.com`, `youtu.be`, `www.youtu.be`, `youtube-nocookie.com`, `www.youtube-nocookie.com`;
- `/watch?v={id}`, `/shorts/{id}`, `/embed/{id}`, `/live/{id}`;
- `youtu.be/{id}` and `www.youtu.be/{id}`.

The ID must be exactly 11 characters matching `[A-Za-z0-9_-]`. The public canonical URL is always `https://www.youtube.com/watch?v={id}` and the embed URL is always `https://www.youtube-nocookie.com/embed/{id}`.

### Facebook

Accepted, HTTPS only:

- hosts: `facebook.com`, `www.facebook.com`, `m.facebook.com`, `fb.com`, `www.fb.com`, `fb.watch`, `www.fb.watch`;
- `/watch?v={id}`, `/video.php?v={id}`, `/photo.php?v={id}`;
- `/reel/{id}`, `/videos/{id}`, `/{profile}/videos/{id}`;
- `fb.watch/{slug}` short links, where the slug is a safely matched `[A-Za-z0-9_-]{6,40}` token. No network request is made to resolve the short link; the canonical short URL is passed to the official plugin endpoint.

Numeric Facebook IDs must be 8–20 digits. The canonical URL is `https://www.facebook.com/watch/?v={id}` (or the original `fb.watch/{slug}` URL) and the embed URL uses the official plugin endpoint:

`https://www.facebook.com/plugins/video.php?href={encoded canonical URL}&show_text=false&width=560`

Vimeo, TikTok, local files and all other providers are rejected by the central setting. The legacy `resources/js/Support/videoEmbed.js` helper still supports Vimeo and same-origin video files for older consumers, but the footer video CMS does not import it and the public footer must not construct its own iframe URL.

## 4. Public payload contract

`SiteSettings::footerVideo()` adds `site.footerVideo` to the shared Inertia `site` prop. The exact shape is:

```json
{
  "visible": true,
  "available": true,
  "provider": "youtube",
  "title": "Association Introduction Film",
  "url": "https://www.youtube.com/watch?v=abcdefghijk",
  "watchUrl": "https://www.youtube.com/watch?v=abcdefghijk",
  "embedUrl": "https://www.youtube-nocookie.com/embed/abcdefghijk",
  "posterUrl": null,
  "sandbox": "allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation",
  "allow": "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
}
```

Field semantics:

- `visible` comes only from `footer.video.visible`.
- `available` means the stored URL resolved to a safe canonical embed. It does **not** mean the provider currently permits playback.
- `provider`, `url`, `watchUrl`, `embedUrl`, `sandbox` and `allow` are produced by `VideoEmbed`, never copied from raw administrator input. `url` and `watchUrl` are canonical provider-facing URLs, not the raw submitted URL.
- `title` is the localized setting value, falling back to `config('website.footer_video')` only when the setting is empty.
- `posterUrl` is resolved inside the cached public payload from the legacy `footer.video.poster_media_id` only when the Media Library record is an image on the `public` disk and is not restricted. An invalid, deleted, restricted or non-image record resolves to `null` without breaking the page.
- `sandbox` and `allow` are fixed per provider. Facebook uses `allow: encrypted-media; picture-in-picture`.

Hiding the section sets only `visible: false`; the URL, titles and preview remain available and editable.

## 5. Public player behavior

`ProPrototypeFooter.vue` renders the section only when both `visible` and `embedUrl` are truthy. It consumes `site.footerVideo` directly and contains no URL parsing or provider allowlist.

- The player is a 16:9 frame with a click-to-load cover. No iframe is created before the visitor clicks play, and nothing autoplays with sound.
- The cover uses a real `<img loading="lazy">` when a legacy poster is available; the play button carries an accessible label including the localized title.
- The iframe uses the server-provided `src`, `sandbox` and `allow`, plus `referrerpolicy="strict-origin-when-cross-origin"` and `loading="lazy"`.
- An always-available `target="_blank" rel="noopener noreferrer"` link labelled `مشاهدة الفيديو` / `Watch video` points to the canonical provider URL.
- Headings and labels are resolved from the same `website.ui` translations used by the admin form, so they work in both RTL and LTR.
- If the iframe emits an error event, a localized fallback message directs visitors to the provider website.
- Layout uses `min-width: 0` and fluid frame sizing; no dialogs, modals or fixed widths are used. Arabic and English inherit the document's RTL/LTR direction. Hover/scaling transitions are disabled under `prefers-reduced-motion: reduce`.

## 6. Exact provider limitations

1. **A valid URL is not a guarantee of an embeddable video.** YouTube and Facebook can refuse third-party playback because of uploader privacy, audience, region, age, copyright, login or embedded-player restrictions. The browser cannot reliably detect those provider-side decisions cross-origin, so the public footer keeps the external watch link visible even when the iframe loads an error page.
2. **Preview is allowlist validation plus an iframe render.** It cannot verify private/unlisted access, playback rights, region availability or Facebook audience permissions. Editors must open the canonical watch URL while logged out to confirm public access.
3. **Facebook embedding depends on the video owner's privacy and embedding settings.** A valid numeric Facebook video ID or `fb.watch` slug may still be blocked in `plugins/video.php`. This app cannot override that restriction or turn a private video public.
4. **The app does not scrape provider metadata or fetch thumbnails.** The editor form no longer offers a poster picker; the legacy poster value is only preserved for existing installations.
5. **Only the two allowlisted providers are supported in the central setting.** Unsupported domains produce the detected-provider state `Unsupported URL` and a validation error on preview/save.
6. **Restricted local media cannot be used as a legacy poster.** Save validation and cached public resolution enforce public images. `DeleteMedia` also blocks deleting an image still referenced by `footer.video.poster_media_id`.

## 7. Verification

```bash
php artisan test --compact \
  tests/Unit/VideoEmbedTest.php \
  tests/Feature/FooterVideoCmsTest.php \
  tests/Feature/TranslationKeysTest.php \
  tests/Feature/PublicFooterIntegrationTest.php \
  tests/Feature/PublicSiteSettingsIntegrationTest.php \
  tests/Feature/CmsSiteSettingsRedesignTest.php \
  tests/Feature/WebsiteCmsScopeTest.php \
  tests/Feature/HomepageBackendIntegrationTest.php \
  tests/Feature/RedesignHomepageCmsTest.php \
  tests/Feature/MediaPublicDeliveryTest.php
node --test tests/videoProvider.test.mjs tests/videoEmbed.test.mjs
php artisan route:list --name=cms.settings
npm run build
```

`tests/e2e/footer-video-cms.spec.mjs` covers admin configure → immediate provider detection → preview → save → reload persistence → guest footer → URL change → hide → re-enable → Facebook switch → unsupported URL → empty URL, plus RTL/LTR and 360/390/430/768/1280/1440px layout checks. It requires a running app and `E2E_EMAIL` / `E2E_PASSWORD` for an already-seeded CMS-capable user; it skips rather than inventing credentials.
