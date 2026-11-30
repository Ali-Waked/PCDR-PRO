# Homepage Hero Slider Flicker Fix

## Root Cause

The homepage hero "slider" is a custom Vue carousel (`resources/js/Components/RedesignHome/ProHeroCarousel.vue`), not Swiper.js. The blank/background flash between slides was caused by:

1. **Whole-slide crossfade over hero background**: `.slide` used `opacity 0 -> 1` and outgoing slide used `1 -> 0` over the same transition window. During the overlap both slides were partially transparent, exposing the hero `--deep`/`--brand-hero` background.
2. **Image decode timing**: large hero JPEGs (1.3MB–5MB, up to 30MP) were not preloaded/decoded before becoming active. Inactive slides were `visibility:hidden` and images used `decoding="async"`, so the incoming slide could fade in before its bitmap was ready, showing the slide gradient/background.
3. **No next-slide preload**: autoplay advanced on a fixed timer without ensuring the next image was ready.

The previous fix history addressed media URL/selection issues; this issue was transition/decode related.

## Implementation

- `resources/js/Components/RedesignHome/ProHeroCarousel.vue`
  - Added image preload/decode tracking (`readyImages`, `preloadSlide` using `Image` + `decode()`).
  - `show()` now waits for the target slide image to be ready before switching, with a transition token to ignore stale transitions.
  - Keeps `previous` slide visible until the incoming slide transition completes, then clears it.
  - Preloads the next and next+1 slides after activation.
  - First image keeps `loading="eager"` and `fetchpriority="high"`; other images remain lazy but are JS-preloaded before display.
  - Marks images ready on `@load`; marks failed on `@error`.

- `resources/css/pcdr-prototype.css`
  - Changed slide layering so active slide fades in above previous slide.
  - `.slide.on` has `z-index:2`; `.slide.prev` has `z-index:1`, full opacity, no fade-out transition.
  - This prevents hero background bleed-through during crossfade.
  - Added `isolation:isolate` on hero and `backface-visibility/transform` on hero image for stable rendering.

## Image Loading Strategy

- First slide: eager/high priority.
- Next slide: preloaded via JS `Image` before timer/manual transition.
- Next+1 slide: opportunistically preloaded.
- Transition waits for preload/decode success (or failure fallback) before making slide active.
- Failed images keep existing fallback label behavior.

## Tests / Verification

- Code inspection confirms no whole-slide opacity overlap exposes hero background; previous remains opaque under incoming.
- `npm run build` was attempted in this environment but timed out/interrupted before completion; no browser verification could be performed here.
- Pint not applicable (no PHP changed).

## Remaining Limitations

- Source hero media files are still very large full-resolution JPEGs; adding responsive/web-sized derivatives would further improve LCP and decode cost.
- No browser-based visual confirmation was possible in this environment. Verify on desktop/mobile, RTL/LTR, autoplay/manual/loop, and slow network.
