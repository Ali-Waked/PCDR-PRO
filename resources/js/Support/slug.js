const ARABIC_MAP = {
    لآ: 'la', لأ: 'la', لإ: 'la', لا: 'la',
    آ: 'a', أ: 'a', إ: 'a', ٱ: 'a', ا: 'a',
    ب: 'b', ت: 't', ث: 'th', ج: 'j', ح: 'h',
    خ: 'kh', د: 'd', ذ: 'dh', ر: 'r', ز: 'z',
    س: 's', ش: 'sh', ص: 's', ض: 'd', ط: 't',
    ظ: 'z', ع: 'a', غ: 'gh', ف: 'f', ق: 'q',
    ك: 'k', ل: 'l', م: 'm', ن: 'n', ه: 'h',
    و: 'w', ي: 'y', ى: 'a', ة: 'a', ء: '',
    ئ: 'y', ؤ: 'w',
}

const DIGITS = {
    '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
    '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
    '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
    '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
}

// Longest keys first so ligatures such as "لا" win over single letters.
const ARABIC_KEYS = Object.keys(ARABIC_MAP).sort((a, b) => b.length - a.length)

export function stripArabicMarks(value) {
    return String(value ?? '')
        .replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/g, '')
        .replace(/\u0640/g, '')
}

export function transliterateArabic(value) {
    let output = stripArabicMarks(value)

    for (const key of ARABIC_KEYS) {
        output = output.split(key).join(ARABIC_MAP[key])
    }

    return output
}

/**
 * Mirrors App\Services\SlugService::normalize() for instant previews. The
 * backend remains the source of truth and re-normalizes every value.
 */
export function normalizeSlug(value) {
    let output = String(value ?? '')

    output = output.replace(/&[a-z#0-9]+;/gi, ' ')
    output = transliterateArabic(output)
    output = output.replace(/[٠-٩۰-۹]/g, (digit) => DIGITS[digit] ?? digit)
    output = output.normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
    output = output.toLowerCase()
    output = output.replace(/[^a-z0-9]+/g, '-')
    output = output.replace(/-{2,}/g, '-').replace(/^-+|-+$/g, '')

    return output.slice(0, 180)
}

/** English title first, Arabic title second, matching the server strategy. */
export function generateSlug(englishTitle, arabicTitle) {
    return normalizeSlug(englishTitle) || normalizeSlug(arabicTitle)
}
