<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\VideoEmbed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VideoEmbedTest extends TestCase
{
    private const SANDBOX = 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation';

    private const YOUTUBE_ALLOW = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';

    private const FACEBOOK_ALLOW = 'encrypted-media; picture-in-picture';

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function youtubeUrlProvider(): array
    {
        return [
            'watch url' => ['https://www.youtube.com/watch?v=abcdefghijk', 'https://www.youtube.com/watch?v=abcdefghijk', 'https://www.youtube-nocookie.com/embed/abcdefghijk'],
            'short url with timestamp' => ['https://youtu.be/abcDEF-1234?t=12', 'https://www.youtube.com/watch?v=abcDEF-1234', 'https://www.youtube-nocookie.com/embed/abcDEF-1234'],
            'embed url' => ['https://www.youtube.com/embed/zyxwvutsrqp', 'https://www.youtube.com/watch?v=zyxwvutsrqp', 'https://www.youtube-nocookie.com/embed/zyxwvutsrqp'],
            'shorts url' => ['https://www.youtube.com/shorts/zyxwvutsrqp', 'https://www.youtube.com/watch?v=zyxwvutsrqp', 'https://www.youtube-nocookie.com/embed/zyxwvutsrqp'],
            'privacy enhanced host' => ['https://www.youtube-nocookie.com/embed/abcdefghijk', 'https://www.youtube.com/watch?v=abcdefghijk', 'https://www.youtube-nocookie.com/embed/abcdefghijk'],
            'mobile host' => ['https://m.youtube.com/watch?v=abcdefghijk', 'https://www.youtube.com/watch?v=abcdefghijk', 'https://www.youtube-nocookie.com/embed/abcdefghijk'],
        ];
    }

    #[DataProvider('youtubeUrlProvider')]
    public function test_it_resolves_supported_youtube_urls_without_a_provider_hint(string $input, string $url, string $embedUrl): void
    {
        $this->assertSame('youtube', VideoEmbed::detectProvider($input));
        $this->assertSame([
            'provider' => 'youtube',
            'url' => $url,
            'embedUrl' => $embedUrl,
            'sandbox' => self::SANDBOX,
            'allow' => self::YOUTUBE_ALLOW,
        ], VideoEmbed::resolve(null, $input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function facebookUrlProvider(): array
    {
        return [
            'watch url' => ['https://www.facebook.com/watch?v=123456789012345', 'https://www.facebook.com/watch/?v=123456789012345'],
            'watch url with trailing slash' => ['https://facebook.com/watch/?v=123456789012345', 'https://www.facebook.com/watch/?v=123456789012345'],
            'reel url' => ['https://www.facebook.com/reel/123456789012345/', 'https://www.facebook.com/watch/?v=123456789012345'],
            'profile video url' => ['https://m.facebook.com/pcdr/videos/123456789012345/', 'https://www.facebook.com/watch/?v=123456789012345'],
            'short link' => ['https://fb.watch/abcDEF-123', 'https://fb.watch/abcDEF-123'],
        ];
    }

    #[DataProvider('facebookUrlProvider')]
    public function test_it_resolves_supported_facebook_urls_without_a_provider_hint(string $input, string $canonical): void
    {
        $this->assertSame('facebook', VideoEmbed::detectProvider($input));
        $this->assertSame([
            'provider' => 'facebook',
            'url' => $canonical,
            'embedUrl' => 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($canonical).'&show_text=false&width=560',
            'sandbox' => self::SANDBOX,
            'allow' => self::FACEBOOK_ALLOW,
        ], VideoEmbed::resolve(null, $input));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function unsafeUrlProvider(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'whitespace' => ['   '],
            'plain http' => ['http://www.youtube.com/watch?v=abcdefghijk'],
            'spoofed youtube host' => ['https://youtube.com.evil.test/watch?v=abcdefghijk'],
            'spoofed facebook host' => ['https://facebook.com.evil.test/watch?v=123456789012345'],
            'youtube path without id' => ['https://www.youtube.com/watch'],
            'youtube id too short' => ['https://www.youtube.com/watch?v=short'],
            'facebook id too short' => ['https://www.facebook.com/watch?v=abc'],
            'unsupported provider' => ['https://vimeo.com/123456789'],
            'unsupported social video' => ['https://www.tiktok.com/@pcdr/video/123456789012345'],
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html,<script>alert(1)</script>'],
            'raw iframe markup' => ['<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>'],
            'custom port' => ['https://www.youtube.com:8443/watch?v=abcdefghijk'],
            'embedded credentials' => ['https://user:pass@www.youtube.com/watch?v=abcdefghijk'],
        ];
    }

    #[DataProvider('unsafeUrlProvider')]
    public function test_it_rejects_unsupported_or_unsafe_urls(?string $input): void
    {
        $this->assertNull(VideoEmbed::resolve(null, $input));
        $this->assertNull(VideoEmbed::detectProvider($input));
    }

    public function test_an_explicit_provider_cannot_bypass_the_host_allowlist(): void
    {
        $this->assertNull(VideoEmbed::resolve('facebook', 'https://www.youtube.com/watch?v=abcdefghijk'));
        $this->assertNull(VideoEmbed::resolve('youtube', 'https://www.facebook.com/watch?v=123456789012345'));
        $this->assertNull(VideoEmbed::resolve('vimeo', 'https://vimeo.com/123456789'));
    }
}
