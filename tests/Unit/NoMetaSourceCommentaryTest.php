<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class NoMetaSourceCommentaryTest extends TestCase
{
    /**
     * Source-commentary filler patterns that must not appear in user-facing
     * source copy. Class B legitimate functional copy is allow-listed below.
     *
     * @var list<string>
     */
    private const PATTERNS = [
        '/المحتوى المنشور/u',
        '/المحتوى المعتمد/u',
        '/المصادر المعتمدة/u',
        '/كما تنشر/u',
        '/كما هو منشور/u',
        '/كما ورد/u',
        '/حسب\s+(ما|المحتوى)/u',
        '/وفق المحتوى/u',
        '/بحسب المنشور/u',
        '/المعتمدة في/u',
        '/as published/i',
        '/published content/i',
        '/approved sources/i',
        '/according to the (published|approved)/i',
    ];

    /**
     * Explicit class B/C allow-list: file path relative to project root =>
     * list of allowed exact line substrings. These are legitimate functional
     * copy or demo data, not source-commentary filler.
     *
     * @var array<string, list<string>>
     */
    private const ALLOW_LIST = [
        'lang/ar/website.php' => [
            'dashboard_content_studio_hint',
        ],
        'lang/en/website.php' => [
            'dashboard_content_studio_hint',
        ],
        'lang/ar/ui.php' => [
            'content_published_title',
            'content_published_preview',
        ],
        'lang/en/ui.php' => [
            'content_published_title',
            'content_published_preview',
        ],
        'resources/js/Pages/Public/About.vue' => [
            "empty: 'لا توجد محتويات منشورة بعد.'",
            "empty: 'No published content yet.'",
        ],
        'resources/js/Components/RedesignHome/ProStandalonePage.vue' => [
            "empty: 'لا توجد محتويات منشورة بعد.'",
            "empty: 'No published content yet.'",
        ],
        'resources/js/Support/standaloneChildPage.js' => [
            "empty: 'لا توجد محتويات منشورة بعد.'",
            "empty: 'No published content yet.'",
        ],
        'app/Http/Controllers/Public/EditorialContentController.php' => [
            "'empty' => \$locale === 'ar' ? 'لا توجد محتويات منشورة بعد.' : 'No published content yet.'",
            "'empty' => \$locale === 'ar' ? 'لا يوجد محتوى منشور بعد.' : 'No published content yet.'",
            "'empty' => \$locale === 'ar' ? 'لا توجد محتويات أخرى منشورة بعد.' : 'No other published content yet.'",
        ],
        'database/seeders/Demo/DemoEngagementSeeder.php' => [
            'according to the published criteria',
        ],
    ];

    public function test_source_copy_does_not_contain_meta_source_commentary(): void
    {
        $root = dirname(__DIR__, 2);
        $files = $this->filesToScan($root);
        $violations = [];

        foreach ($files as $file) {
            $relative = ltrim(str_replace($root, '', $file), DIRECTORY_SEPARATOR);
            $lines = preg_split('/\R/u', (string) file_get_contents($file)) ?: [];

            foreach ($lines as $index => $line) {
                foreach (self::PATTERNS as $pattern) {
                    if (preg_match($pattern, $line) !== 1) {
                        continue;
                    }

                    if ($this->isAllowed($relative, $line)) {
                        continue 2;
                    }

                    $violations[] = sprintf('%s:%d: %s', $relative, $index + 1, trim($line));

                    continue 2;
                }
            }
        }

        $this->assertSame([], $violations, "Meta-source commentary found:\n".implode("\n", $violations));
    }

    /**
     * @return list<string>
     */
    private function filesToScan(string $root): array
    {
        $files = [];
        $directories = [
            $root.'/lang',
            $root.'/resources/js',
            $root.'/resources/views',
            $root.'/database/seeders',
        ];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $path = $file->getPathname();
                if (preg_match('/\.(php|vue|js|ts|jsx|tsx|blade\.php)$/', $path) !== 1) {
                    continue;
                }

                $files[] = $path;
            }
        }

        sort($files);

        return $files;
    }

    private function isAllowed(string $relative, string $line): bool
    {
        foreach (self::ALLOW_LIST[$relative] ?? [] as $allowed) {
            if (str_contains($line, $allowed)) {
                return true;
            }
        }

        return false;
    }
}
