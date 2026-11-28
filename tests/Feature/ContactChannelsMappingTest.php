<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SiteSettings;
use App\Support\ContactChannelMapper;
use Tests\TestCase;

final class ContactChannelsMappingTest extends TestCase
{
    public function test_maps_every_supported_channel_in_the_required_order(): void
    {
        $values = [
            'contact.name' => 'Ali',
            'contact.phone' => '+970 82 555 0100',
            'contact.email' => 'hello@example.test',
            'contact.address' => 'Gaza Strip',
            'contact.hours' => '09:00 - 17:00',
            'social.whatsapp' => '+970 59 555 0100',
            'social.facebook' => '@pcdr',
            'social.instagram' => '@pcdr',
            'social.x' => '@pcdr',
            'social.youtube' => '@pcdr',
            'social.linkedin' => '@pcdr',
            'social.telegram' => 'https://t.me/pcdr',
            'social.tiktok' => '@pcdr',
            'social.snapchat' => '@pcdr',
            'social.rss' => 'https://example.test/feed.xml',
        ];

        $mapped = app(ContactChannelMapper::class)->map('en', $values);

        $this->assertSame([
            'phone', 'whatsapp', 'email', 'facebook', 'instagram', 'x',
            'youtube', 'linkedin', 'telegram', 'tiktok', 'snapchat', 'rss',
        ], array_column($mapped['channels'], 'key'));
        $this->assertSame('Gaza Strip', $mapped['address']);
        $this->assertSame('09:00 - 17:00', $mapped['hours']);
        $this->assertSame([
            'key' => 'phone',
            'icon' => 'phone',
            'label' => 'Call: +970 82 555 0100 — Ali',
            'url' => 'tel:+970825550100',
            'external' => false,
        ], $mapped['channels'][0]);
        $this->assertSame('https://wa.me/970595550100', $mapped['channels'][1]['url']);
        $this->assertSame('mailto:hello@example.test', $mapped['channels'][2]['url']);
        $this->assertSame('https://www.facebook.com/pcdr', $mapped['channels'][3]['url']);
        $this->assertSame('https://www.instagram.com/pcdr/', $mapped['channels'][4]['url']);
        $this->assertSame('https://x.com/pcdr', $mapped['channels'][5]['url']);
        $this->assertSame('https://www.youtube.com/@pcdr', $mapped['channels'][6]['url']);
        $this->assertSame('https://www.linkedin.com/in/pcdr/', $mapped['channels'][7]['url']);
        $this->assertSame('https://t.me/pcdr', $mapped['channels'][8]['url']);
        $this->assertSame('https://www.tiktok.com/@pcdr', $mapped['channels'][9]['url']);
        $this->assertSame('https://www.snapchat.com/add/pcdr', $mapped['channels'][10]['url']);
        $this->assertSame('https://example.test/feed.xml', $mapped['channels'][11]['url']);

        foreach ($mapped['channels'] as $index => $channel) {
            $this->assertStringEndsWith(' — Ali', $channel['label'], $channel['key']);
            $this->assertSame(! in_array($channel['key'], ['phone', 'email'], true), $channel['external'], $channel['key']);
        }
    }

    public function test_public_identity_exposes_the_mapped_channel_payload(): void
    {
        $values = [
            'contact.phone' => '+970 82 555 0100',
            'social.whatsapp' => '+970 59 555 0100',
        ];

        $expected = app(ContactChannelMapper::class)->map('en', $values);
        $identity = app(SiteSettings::class)->publicIdentity('en', $values);

        $this->assertSame($expected, $identity['contactChannels']);
        $this->assertSame(['phone', 'whatsapp'], array_column($identity['contactChannels']['channels'], 'key'));
    }

    public function test_labels_use_the_current_locale(): void
    {
        $mapped = app(ContactChannelMapper::class)->map('ar', [
            'contact.name' => 'علي',
            'contact.phone' => '+970 82 555 0100',
            'contact.email' => 'hello@example.test',
        ]);

        $this->assertSame('اتصل: +970 82 555 0100 — علي', $mapped['channels'][0]['label']);
        $this->assertSame('البريد الإلكتروني: hello@example.test — علي', $mapped['channels'][1]['label']);
    }

    public function test_whatsapp_urls_are_used_as_is_and_local_numbers_are_not_guessed(): void
    {
        $mapped = app(ContactChannelMapper::class)->map('en', [
            'social.whatsapp' => 'https://web.whatsapp.com/pcdr',
        ]);
        $this->assertSame('https://web.whatsapp.com/pcdr', $mapped['channels'][0]['url']);

        $mapped = app(ContactChannelMapper::class)->map('en', [
            'social.whatsapp' => '00970 59 555 0100',
        ]);
        $this->assertSame('https://wa.me/970595550100', $mapped['channels'][0]['url']);

        $mapped = app(ContactChannelMapper::class)->map('en', [
            'social.whatsapp' => '0567924995',
        ]);
        $this->assertSame('https://wa.me/0567924995', $mapped['channels'][0]['url']);
    }

    public function test_unknown_channels_are_supported_and_unsafe_or_invalid_urls_are_ignored(): void
    {
        $mapped = app(ContactChannelMapper::class)->map('en', [
            'social.community_label' => 'Community page',
            'social.community' => 'https://example.test/community',
            'social.bad' => 'javascript:alert(1)',
            'social.rss' => 'javascript:alert(1)',
            'social.facebook' => 'javascript:alert(1)',
            'social.telegram' => 'https://evil.test/not-telegram',
        ]);

        $this->assertSame([
            'key' => 'other',
            'icon' => 'link',
            'label' => 'Community page',
            'url' => 'https://example.test/community',
            'external' => true,
        ], $mapped['channels'][0]);
        $this->assertCount(1, $mapped['channels']);
    }

    public function test_empty_settings_produce_no_channels_and_no_contact_text(): void
    {
        $mapped = app(ContactChannelMapper::class)->map('en', []);

        $this->assertSame(['channels' => [], 'address' => null, 'hours' => null], $mapped);
    }
}
