<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\SiteSettings;

/**
 * Maps the fixed Website Settings contact/social fields into the single
 * channel list rendered by the public footer.
 *
 * Telegram, RSS and a contact person's name have no CMS field yet. The mapper
 * still accepts them from explicitly supplied values so fixtures and future
 * settings can drive the same renderer without changing the public component.
 */
final class ContactChannelMapper
{
    /** @var list<string> */
    private const ORDER = [
        'phone',
        'whatsapp',
        'email',
        'facebook',
        'instagram',
        'x',
        'youtube',
        'linkedin',
        'telegram',
        'tiktok',
        'snapchat',
        'other',
        'rss',
    ];

    /** @var array<string, string> */
    private const SOCIAL_KEYS = [
        'facebook' => 'social.facebook',
        'instagram' => 'social.instagram',
        'x' => 'social.x',
        'youtube' => 'social.youtube',
        'linkedin' => 'social.linkedin',
        'snapchat' => 'social.snapchat',
        'tiktok' => 'social.tiktok',
    ];

    /** @var list<string> */
    private const WHATSAPP_HOSTS = ['wa.me', 'www.wa.me', 'api.whatsapp.com', 'web.whatsapp.com'];

    /** @var list<string> */
    private const TELEGRAM_HOSTS = ['t.me', 'www.t.me', 'telegram.me', 'web.telegram.org'];

    /**
     * @param  array<string, string|null>|null  $values
     * @return array{channels: list<array{key: string, icon: string, label: string, url: string, external: bool}>, address: ?string, hours: ?string}
     */
    public function map(?string $locale = null, ?array $values = null): array
    {
        $locale ??= app()->getLocale();
        $values ??= app(SiteSettings::class)->publicValues($locale);
        $labels = __('website.ui.contact_channels', [], $locale);
        $platformLabels = __('website.ui.social_platforms', [], $locale);
        $name = $this->text($values, 'contact.name') ?: $this->text($values, 'contact.contact_name');

        /** @var list<array{key: string, icon: string, label: string, url: string, external: bool, sort: int}> $entries */
        $entries = [];

        $push = static function (
            string $key,
            string $icon,
            string $label,
            string $url,
            bool $external
        ) use (&$entries, $name, $labels): void {
            if ($name !== '') {
                $template = is_array($labels) ? (string) ($labels['with_name'] ?? '') : '';
                $label = $template !== ''
                    ? str_replace([':channel', ':name'], [$label, $name], $template)
                    : "{$label} — {$name}";
            }

            $sort = array_search($key, self::ORDER, true);
            $entries[] = [
                'key' => $key,
                'icon' => $icon,
                'label' => $label,
                'url' => $url,
                'external' => $external,
                'sort' => $sort === false ? array_search('other', self::ORDER, true) : $sort,
            ];
        };

        $phone = $this->text($values, 'contact.phone');
        if ($phone !== '') {
            $digits = preg_replace('/\D/', '', $phone) ?? '';
            if ($digits !== '') {
                $leadingPlus = str_starts_with($phone, '+') ? '+' : '';
                $push('phone', 'phone', $this->label($labels, 'phone', ':value', ['value' => $phone]), 'tel:'.$leadingPlus.$digits, false);
            }
        }

        $whatsapp = $this->text($values, 'social.whatsapp');
        if ($whatsapp !== '') {
            $url = $this->whatsappUrl($whatsapp);
            if ($url !== null) {
                $push('whatsapp', 'whatsapp', $this->label($labels, 'whatsapp', ':value', ['value' => $whatsapp]), $url, true);
            }
        }

        $email = $this->text($values, 'contact.email');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $push('email', 'email', $this->label($labels, 'email', ':value', ['value' => $email]), 'mailto:'.$email, false);
        }

        foreach (self::SOCIAL_KEYS as $platform => $key) {
            $raw = $this->text($values, $key);
            if ($raw === '') {
                continue;
            }

            $url = app(SocialLinkNormalizer::class)->normalize($key, $raw);
            if ($url === null) {
                continue;
            }

            $label = is_array($platformLabels) ? (string) ($platformLabels[$platform] ?? '') : '';
            $push($platform, $platform, $label !== '' ? $label : $platform, $url, true);
        }

        $telegram = $this->telegramUrl($this->text($values, 'social.telegram'));
        if ($telegram !== null) {
            $platform = is_array($platformLabels) ? (string) ($platformLabels['telegram'] ?? '') : '';
            $label = $platform !== '' ? $platform : $this->label($labels, 'telegram', '', []);
            $push('telegram', 'telegram', $label, $telegram, true);
        }

        $rss = $this->safeHttpUrl($this->text($values, 'social.rss'));
        if ($rss !== null) {
            $push('rss', 'rss', $this->label($labels, 'rss', '', []), $rss, true);
        }

        foreach ($values as $key => $raw) {
            if (! is_string($key) || ! str_starts_with($key, 'social.')) {
                continue;
            }

            $suffix = substr($key, strlen('social.'));
            if ($suffix === '' || str_ends_with($suffix, '_label') || array_key_exists($suffix, self::SOCIAL_KEYS)
                || in_array($suffix, ['whatsapp', 'telegram', 'rss'], true)) {
                continue;
            }

            $label = $this->text($values, "social.{$suffix}_label");
            $label = $label !== '' ? $label : $this->label($labels, 'link', '', []);
            $url = $this->safeHttpUrl($raw);
            if ($url !== null) {
                $push('other', 'link', $label, $url, true);
            }
        }

        usort($entries, static fn (array $first, array $second): int => $first['sort'] <=> $second['sort']);

        $channels = array_map(static function (array $entry): array {
            unset($entry['sort']);

            return $entry;
        }, $entries);

        return [
            'channels' => $channels,
            'address' => $this->text($values, 'contact.address') ?: null,
            'hours' => $this->text($values, 'contact.hours') ?: null,
        ];
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function text(array $values, string $key): string
    {
        $value = $values[$key] ?? null;

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function label(mixed $labels, string $key, string $fallback, array $replace): string
    {
        $template = is_array($labels) ? (string) ($labels[$key] ?? $fallback) : $fallback;

        $placeholders = array_map(static fn (string $key): string => ':'.$key, array_keys($replace));

        return str_replace($placeholders, array_values($replace), $template);
    }

    private function whatsappUrl(string $raw): ?string
    {
        $candidate = str_starts_with($raw, '//') ? 'https:'.$raw : $raw;

        if (preg_match('#^https?://#i', $candidate) === 1) {
            $parts = parse_url($candidate);
            if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                return null;
            }

            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = strtolower(rtrim((string) $parts['host'], '.'));
            if (! in_array($scheme, ['http', 'https'], true) || ! in_array($host, self::WHATSAPP_HOSTS, true)) {
                return null;
            }

            return $candidate;
        }

        if (preg_match('/^[+\d\s().-]+$/', $raw) !== 1) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (str_starts_with($raw, '00')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^\d{7,15}$/', $digits) === 1 ? 'https://wa.me/'.$digits : null;
    }

    private function telegramUrl(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $raw) === 1) {
            $parts = parse_url($raw);
            if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                return null;
            }

            $host = strtolower(rtrim((string) $parts['host'], '.'));
            if (! in_array($host, self::TELEGRAM_HOSTS, true)) {
                return null;
            }

            return $raw;
        }

        $handle = ltrim($raw, '@/');
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,49}$/', $handle) !== 1) {
            return null;
        }

        return 'https://t.me/'.$handle;
    }

    private function safeHttpUrl(?string $raw): ?string
    {
        $url = is_string($raw) ? trim($raw) : '';
        if ($url === '' || preg_match('#^https?://#i', $url) !== 1) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }
}
