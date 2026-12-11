@php
    $routeName = (string) optional(request()->route())->getName();
    $isPublic = str_starts_with($routeName, 'public.');
    $isComplaints = str_starts_with($routeName, 'public.complaints');
    $show = $isPublic && ! $isComplaints;
    $locale = \App\Support\Locale::sanitize(request()->route('locale')) ?: app()->getLocale();
    $href = $show ? route('public.complaints', ['locale' => $locale]) : null;
    $label = __('website.complaints_fab_label');
    $aria = __('website.complaints_fab_aria');
    if ($label === 'website.complaints_fab_label') {
        $label = $locale === 'ar' ? 'الشكاوى' : 'Complaints';
    }
    if ($aria === 'website.complaints_fab_aria') {
        $aria = $locale === 'ar' ? 'تقديم شكوى أو ملاحظة' : 'Submit a complaint or feedback';
    }
@endphp
@if($show && $href)
<a
    class="complaints-fab"
    href="{{ $href }}"
    aria-label="{{ $aria }}"
    data-complaints-fab
>
    <span class="complaints-fab__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            <path d="M4 6h16v9a2 2 0 0 1-2 2H9l-5 4v-4H6a2 2 0 0 1-2-2V6Z"/>
            <path d="m8 9 4 3 4-3"/>
        </svg>
    </span>
    <span class="complaints-fab__label">{{ $label }}</span>
</a>
<script>
(function () {
    var fab = document.querySelector('[data-complaints-fab]');
    if (!fab) return;
    var mq = window.matchMedia('(max-width: 767px)');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    var lastY = window.scrollY || 0;
    var ticking = false;

    function update() {
        ticking = false;
        if (!mq.matches) {
            fab.classList.remove('is-collapsed');
            lastY = window.scrollY || 0;
            return;
        }
        var y = window.scrollY || 0;
        var delta = y - lastY;
        if (y < 40) {
            fab.classList.remove('is-collapsed');
        } else if (delta > 8) {
            fab.classList.add('is-collapsed');
        } else if (delta < -8) {
            fab.classList.remove('is-collapsed');
        }
        lastY = y;
    }

    function onScroll() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(update);
    }

    function syncMode() {
        if (!mq.matches) {
            fab.classList.remove('is-collapsed');
        } else {
            update();
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    if (mq.addEventListener) mq.addEventListener('change', syncMode); else mq.addListener(syncMode);
    syncMode();
})();
</script>
@endif
