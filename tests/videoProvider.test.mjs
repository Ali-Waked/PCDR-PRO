import assert from 'node:assert/strict'
import test from 'node:test'

import { detectVideoProvider } from '../resources/js/Support/videoProvider.js'

test('detects supported YouTube hosts from the URL alone', () => {
    for (const url of [
        'https://www.youtube.com/watch?v=abcdefghijk',
        'https://youtu.be/abcdefghijk?t=12',
        'https://www.youtube.com/embed/abcdefghijk',
        'https://www.youtube.com/shorts/abcdefghijk',
        'https://m.youtube.com/watch?v=abcdefghijk',
        'https://www.youtube-nocookie.com/embed/abcdefghijk',
    ]) {
        assert.equal(detectVideoProvider(url), 'youtube', url)
    }
})

test('detects supported Facebook hosts from the URL alone', () => {
    for (const url of [
        'https://www.facebook.com/watch?v=123456789012345',
        'https://facebook.com/watch/?v=123456789012345',
        'https://m.facebook.com/reel/123456789012345/',
        'https://fb.watch/abcDEF-123',
    ]) {
        assert.equal(detectVideoProvider(url), 'facebook', url)
    }
})

test('returns null for empty, unsafe or unsupported values', () => {
    for (const value of [
        '',
        '   ',
        null,
        42,
        'http://www.youtube.com/watch?v=abcdefghijk',
        'https://youtube.com.evil.test/watch?v=abcdefghijk',
        'https://vimeo.com/123456789',
        'javascript:alert(1)',
        'data:text/html,<script>alert(1)</script>',
        '<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>',
    ]) {
        assert.equal(detectVideoProvider(value), null, String(value))
    }
})
