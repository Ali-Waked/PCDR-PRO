@php
    $authSurfaceRoute = request()->routeIs(
        'login.*',
        'password.*',
        'verification.*',
        'logout',
        'cms.login*',
        'cms.logout',
    );
@endphp

@if (! $authSurfaceRoute && app()->environment('local') && config('app.debug') && request()->boolean('devtools'))
    <script src="https://cdn.jsdelivr.net/npm/eruda"></script>
    <script>
        eruda.init();
    </script>
@endif
