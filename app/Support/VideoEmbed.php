<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Safe, centralized resolver for administrator-configured video URLs.
 *
 * The URL is the single source of truth. When no provider is supplied the
 * provider is detected from an allowlisted hostname; administrators never need
 * to choose one. Embed URLs are rebuilt from validated identifiers and fixed
 * provider endpoints, so administrator input is never interpolated into iframe
 * markup.
 */
final class VideoEmbed
{
    private const YOUTUBE_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    private const FACEBOOK_HOSTS = [
        'facebook.com',
        'www.facebook.com',
        'm.facebook.com',
        'fb.com',
        'www.fb.com',
    ];

    private const FACEBOOK_SHORT_HOSTS = ['fb.watch', 'www.fb.watch'];

    private const SANDBOX = 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation';

    private const YOUTUBE_ALLOW = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';

    private const FACEBOOK_ALLOW = 'encrypted-media; picture-in-picture';

    /** @return list<string> */
    public static function providers(): array
    {
        return ['youtube', 'facebook'];
    }

    /**
     * True only for an embed URL this class could have generated itself.
     * Raw HTML from an editor can never introduce an arbitrary iframe.
     */
    public static function isSafeEmbedUrl(?string $url): bool
    {
        if ($url === null || $url === '' || preg_match('/[\x00-\x20<>"\']/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ($parts['port'] ?? 443) !== 443
            || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($host === 'www.youtube-nocookie.com'
            && preg_match('#^/embed/([A-Za-z0-9_-]{11})$#', $path, $matches) === 1) {
            $resolved = self::resolve('youtube', 'https://www.youtube.com/watch?v='.$matches[1]);

            return $resolved !== null && hash_equals($resolved['embedUrl'], $url);
        }

        if ($host === 'www.facebook.com' && $path === '/plugins/video.php') {
            $query = self::query($parts);
            $href = $query['href'] ?? null;
            $resolved = is_string($href) ? self::resolve('facebook', $href) : null;

            return $resolved !== null && hash_equals($resolved['embedUrl'], $url);
        }

        return false;
    }

    /**
     * Fixed, non-author-controlled attributes for a validated embed URL.
     *
     * @return array<string, string>|null
     */
    public static function iframeAttributes(?string $url): ?array
    {
        if (! self::isSafeEmbedUrl($url)) {
            return null;
        }

        return [
            'src' => (string) $url,
            'title' => 'External video',
            'class' => 'pcdr-rich-video',
            'loading' => 'lazy',
            'allow' => str_contains((string) $url, 'youtube-nocookie.com') ? self::YOUTUBE_ALLOW : self::FACEBOOK_ALLOW,
            'allowfullscreen' => 'true',
            'referrerpolicy' => 'strict-origin-when-cross-origin',
        ];
    }

    /**
     * Detect the provider from the URL hostname without trusting any other
     * part of the submitted value.
     */
    public static function detectProvider(?string $url): ?string
    {
        return self::resolve(null, $url)['provider'] ?? null;
    }

    /**
     * Resolve a submitted URL into canonical watch and embed URLs.
     *
     * A null or empty provider means "detect automatically". An explicit
     * provider is still accepted for backwards compatibility with stored
     * settings and older clients, but it can never bypass the host allowlist.
     *
     * @return array{provider: string, url: string, embedUrl: string, sandbox: string, allow: string}|null
     */
    public static function resolve(?string $provider, ?string $url): ?array
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x20<>"\']/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ($parts['port'] ?? 443) !== 443
            || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $provider = $provider === null || trim($provider) === ''
            ? self::providerForHost($host)
            : strtolower(trim($provider));

        if ($provider === null || ! in_array($provider, self::providers(), true)) {
            return null;
        }

        return match ($provider) {
            'youtube' => self::youtube($host, (string) ($parts['path'] ?? ''), self::query($parts)),
            'facebook' => self::facebook($host, (string) ($parts['path'] ?? ''), self::query($parts)),
            default => null,
        };
    }

    private static function providerForHost(string $host): ?string
    {
        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            return 'youtube';
        }

        if (in_array($host, [...self::FACEBOOK_HOSTS, ...self::FACEBOOK_SHORT_HOSTS], true)) {
            return 'facebook';
        }

        return null;
    }

    /**
     * @param  array<string, string|null>  $query
     * @return array{provider: string, url: string, embedUrl: string, sandbox: string, allow: string}|null
     */
    private static function youtube(string $host, string $path, array $query): ?array
    {
        if (! in_array($host, self::YOUTUBE_HOSTS, true)) {
            return null;
        }

        $id = null;
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
            $id = $segments[0] ?? null;
        } elseif ($path === '/watch' || $path === '/watch/') {
            $id = $query['v'] ?? null;
        } elseif (preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $matches) === 1) {
            $id = $matches[1];
        }

        if (! is_string($id) || preg_match('/^[A-Za-z0-9_-]{11}$/', $id) !== 1) {
            return null;
        }

        return [
            'provider' => 'youtube',
            'url' => "https://www.youtube.com/watch?v={$id}",
            'embedUrl' => "https://www.youtube-nocookie.com/embed/{$id}",
            'sandbox' => self::SANDBOX,
            'allow' => self::YOUTUBE_ALLOW,
        ];
    }

    /**
     * @param  array<string, string|null>  $query
     * @return array{provider: string, url: string, embedUrl: string, sandbox: string, allow: string}|null
     */
    private static function facebook(string $host, string $path, array $query): ?array
    {
        $canonical = null;

        if (in_array($host, self::FACEBOOK_SHORT_HOSTS, true)) {
            $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
            $slug = $segments[0] ?? null;
            if (is_string($slug) && preg_match('/^[A-Za-z0-9_-]{6,40}$/', $slug) === 1) {
                $canonical = "https://fb.watch/{$slug}";
            }
        } elseif (in_array($host, self::FACEBOOK_HOSTS, true)) {
            $video = $query['v'] ?? null;
            $id = null;

            if (in_array($path, ['/watch', '/watch/', '/video.php', '/photo.php'], true)) {
                $id = is_string($video) && preg_match('/^\d{8,20}$/', $video) === 1 ? $video : null;
            } elseif (preg_match('#^/(?:reel|videos)/(\d{8,20})(?:/|$)#', $path, $matches) === 1) {
                $id = $matches[1];
            } elseif (preg_match('#^/[^/]+/videos/(\d{8,20})(?:/|$)#', $path, $matches) === 1) {
                $id = $matches[1];
            }

            if ($id !== null) {
                $canonical = "https://www.facebook.com/watch/?v={$id}";
            }
        }

        if ($canonical === null) {
            return null;
        }

        return [
            'provider' => 'facebook',
            'url' => $canonical,
            'embedUrl' => 'https://www.facebook.com/plugins/video.php?href='
                .rawurlencode($canonical).'&show_text=false&width=560',
            'sandbox' => self::SANDBOX,
            'allow' => self::FACEBOOK_ALLOW,
        ];
    }

    /**
     * @param  array<string, mixed>  $parts
     * @return array<string, string|null>
     */
    private static function query(array $parts): array
    {
        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $parsed);

        foreach ($parsed as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $query[$key] = $value;
            }
        }

        return $query;
    }
}
