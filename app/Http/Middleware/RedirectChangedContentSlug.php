<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ContentSlugRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves permanent redirects for content URLs that changed after publication.
 *
 * Only a real 404 from the public router is considered, so valid pages are
 * never intercepted and CMS/API requests keep their normal error contract.
 */
final class RedirectChangedContentSlug
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        if ($path === '' || str_contains($path, '/cms/') || str_starts_with($path, 'cms/') || str_starts_with($path, 'api/')) {
            return $next($request);
        }

        try {
            $response = $next($request);
        } catch (NotFoundHttpException $exception) {
            return $this->redirect($request, $path) ?? throw $exception;
        }

        if ($response->getStatusCode() !== 404) {
            return $response;
        }

        return $this->redirect($request, $path) ?? $response;
    }

    private function redirect(Request $request, string $path): ?Response
    {
        $redirect = ContentSlugRedirect::query()->where('path', $path)->first();

        if ($redirect === null || $redirect->target_path === $path) {
            return null;
        }

        $redirect->increment('hits');

        $target = '/'.ltrim($redirect->target_path, '/');
        $query = $request->getQueryString();

        if (is_string($query) && $query !== '') {
            $target .= '?'.$query;
        }

        return redirect()->to($target, $redirect->status_code ?: 301);
    }
}
