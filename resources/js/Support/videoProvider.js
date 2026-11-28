const YOUTUBE_HOSTS = new Set([
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtu.be',
    'www.youtu.be',
    'youtube-nocookie.com',
    'www.youtube-nocookie.com',
])

const FACEBOOK_HOSTS = new Set([
    'facebook.com',
    'www.facebook.com',
    'm.facebook.com',
    'fb.com',
    'www.fb.com',
    'fb.watch',
    'www.fb.watch',
])

/**
 * Presentation-only provider hint. The server-side App\Support\VideoEmbed
 * resolver remains authoritative for validation and embed generation; this
 * mirrors its hostname allowlist so the admin form can show an immediate,
 * read-only detected-provider indicator without a network round trip.
 */
export function detectVideoProvider(value) {
    if (typeof value !== 'string') {
        return null
    }

    const url = value.trim()
    if (url === '' || /[\u0000-\u0020<>"']/.test(url)) {
        return null
    }

    let parsed
    try {
        parsed = new URL(url)
    } catch {
        return null
    }

    if (parsed.protocol !== 'https:' || parsed.username || parsed.password || parsed.port) {
        return null
    }

    const host = parsed.hostname.toLowerCase()
    if (YOUTUBE_HOSTS.has(host)) {
        return 'youtube'
    }
    if (FACEBOOK_HOSTS.has(host)) {
        return 'facebook'
    }

    return null
}
