<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Compatibility endpoint for the retired combined submission-email screen.
 *
 * Template editing now happens in the general Email Templates manager and the
 * automatic sending flags live in Website Settings. The old URL is kept only
 * as a redirect so saved bookmarks do not become dead links.
 */
final class SubmissionEmailController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return to_route('cms.email-templates.index', [
            'locale' => (string) request()->route('locale'),
        ]);
    }
}
