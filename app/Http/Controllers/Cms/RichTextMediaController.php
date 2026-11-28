<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\ResolveRichTextVideoRequest;
use App\Support\RichText;
use App\Support\VideoEmbed;
use Illuminate\Http\JsonResponse;

/**
 * Converts an administrator-supplied video URL into server-generated embed
 * markup. The editor never writes raw iframe HTML itself.
 */
final class RichTextMediaController extends Controller
{
    public function video(ResolveRichTextVideoRequest $request): JsonResponse
    {
        $resolved = VideoEmbed::resolve(null, (string) $request->input('url'));

        if ($resolved === null) {
            return response()->json([
                'message' => 'Only YouTube and Facebook video URLs are supported.',
            ], 422);
        }

        $attributes = VideoEmbed::iframeAttributes($resolved['embedUrl']);
        if ($attributes === null) {
            return response()->json(['message' => 'The video embed could not be verified.'], 422);
        }

        $html = RichText::clean('<iframe src="'.e($resolved['embedUrl'], false).'"></iframe>');

        return response()->json([
            'provider' => $resolved['provider'],
            'url' => $resolved['url'],
            'embedUrl' => $resolved['embedUrl'],
            'html' => $html,
        ]);
    }
}
