<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Cms\ArticleController;
use App\Http\Controllers\Cms\ContentController;
use App\Http\Controllers\Cms\PillarController;
use App\Http\Controllers\Cms\ProjectController;
use App\Http\Controllers\Cms\SuccessStoryController;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

final class AdminPageTranslationCoverageTest extends TestCase
{
    /**
     * Every CMS content page derives its header copy from a translation key.
     * This mirrors ContentController::pageHeader(), which builds
     * "website.ui.cms_{$key}_page" from $pageTranslationKey ?: $resource.
     */
    #[Test]
    public function every_content_controller_page_has_arabic_and_english_header_copy(): void
    {
        $langs = [];

        foreach (['ar', 'en'] as $locale) {
            $langs[$locale] = require lang_path("{$locale}/website.php");
        }

        $controllers = [
            ArticleController::class,
            PillarController::class,
            ProjectController::class,
            SuccessStoryController::class,
        ];

        foreach ($controllers as $controller) {
            $reflection = new ReflectionClass($controller);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(ContentController::class)) {
                continue;
            }

            $instance = app($controller);
            $defaults = $reflection->getDefaultProperties();
            $resource = (string) ($defaults['resource'] ?? '');
            $property = $reflection->getProperty('pageTranslationKey');
            $property->setAccessible(true);
            $key = (string) $property->getValue($instance);
            $pageKey = $key !== '' ? $key : $resource;

            $this->assertNotSame('', $pageKey, $controller);

            foreach (['title', 'description'] as $field) {
                foreach (['ar', 'en'] as $locale) {
                    $this->assertTrue(
                        $this->hasKey($langs[$locale], "ui.cms_{$pageKey}_page.{$field}"),
                        "Missing lang/{$locale}/website.php ui.cms_{$pageKey}_page.{$field} for {$controller}",
                    );
                }
            }
        }
    }

    /** @param array<string, mixed> $lang */
    private function hasKey(array $lang, string $key): bool
    {
        $cursor = $lang;

        foreach (explode('.', $key) as $segment) {
            if (! is_array($cursor) || ! array_key_exists($segment, $cursor)) {
                return false;
            }

            $cursor = $cursor[$segment];
        }

        return is_string($cursor) && $cursor !== '';
    }
}
