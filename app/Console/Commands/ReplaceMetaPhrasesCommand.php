<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

final class ReplaceMetaPhrasesCommand extends Command
{
    protected $signature = 'content:replace-meta-phrases {--dry-run : Report exact matches without writing changes}';

    protected $description = 'Replace known source-commentary filler phrases with exact-match content replacements';

    /**
     * Exact string replacements only. Keys are the full old value; values are
     * the full replacement value. No partial or regex replacements are allowed.
     *
     * @var array<string, string>
     */
    private const MAPPING = [
        'رؤية الجمعية ورسالتها كما تنشرها المصادر المعتمدة.' => 'رؤية الجمعية ورسالتها وقيمها التي تقوم عليها مبادراتها.',
        'الأهداف الاستراتيجية المعتمدة في المحتوى المنشور.' => 'أحد عشر هدفاً استراتيجياً توجّه عمل الجمعية وبرامجها خلال الأعوام 2027–2029.',
        'إنجازات الجمعية وأهدافها الاستراتيجية كما تنشرها المصادر المعتمدة.' => 'إنجازات الجمعية وأهدافها الاستراتيجية في خدمة المجتمع الفلسطيني بقطاع غزة.',
        'أعضاء مجلس الإدارة وفق المحتوى المنشور.' => 'أعضاء مجلس الإدارة الذين يشرفون على حوكمة الجمعية وتوجيه سياساتها.',
        'رؤية جمعية العمل التشاركي ورسالتها كما تنشرها المصادر المعتمدة.' => 'رؤية جمعية العمل التشاركي ورسالتها وقيمها التي تقوم عليها مبادراتها.',
        'الأهداف الاستراتيجية المعتمدة لعمل الجمعية كما تنشرها المصادر المعتمدة.' => 'أحد عشر هدفاً استراتيجياً توجّه عمل جمعية العمل التشاركي وبرامجها خلال الأعوام 2027–2029.',
        'أعضاء مجلس إدارة جمعية العمل التشاركي وفق المحتوى المنشور.' => 'أعضاء مجلس إدارة جمعية العمل التشاركي الذين يشرفون على حوكمتها وتوجيه سياساتها.',
        'The published vision and mission of the association.' => 'The association’s vision, mission, and values that guide its initiatives.',
        'The published strategic goals of the association.' => 'Eleven strategic goals guiding the association’s work and programs during 2027–2029.',
        'Published achievements and strategic goals of the association.' => 'The association’s achievements and strategic goals in serving the Palestinian community in the Gaza Strip.',
        'The published members of the board of directors.' => 'Members of the board of directors overseeing the association’s governance and policies.',
        'The published vision and mission of PCDR.' => 'The vision, mission, and values that guide PCDR initiatives.',
        'The published strategic goals of PCDR.' => 'Eleven strategic goals guiding PCDR’s work and programs during 2027–2029.',
        'The published members of the PCDR board of directors.' => 'Members of the PCDR board of directors overseeing governance and policies.',
    ];

    /**
     * CMS/content tables to scan. Only text/json columns are inspected.
     *
     * @var list<string>
     */
    private const TABLES = [
        'pages',
        'page_sections',
        'homepage_sections',
        'pillars',
        'strategic_goals',
        'principles',
        'programs',
        'news',
        'articles',
        'publications',
        'settings',
        'site_settings',
        'menus',
        'menu_items',
        'email_templates',
        'projects',
        'success_stories',
        'achievements',
        'partners',
        'sliders',
        'testimonials',
        'faqs',
        'services',
        'about_sections',
        'albums',
        'media_center_items',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $affected = [];
        $existingTables = collect(Schema::getTables())->pluck('name')->flip();

        foreach (self::TABLES as $table) {
            if (! $existingTables->has($table)) {
                continue;
            }

            $columns = $this->textColumns($table);
            if ($columns === []) {
                continue;
            }

            foreach (DB::table($table)->cursor() as $row) {
                $rowArray = (array) $row;
                $id = $rowArray['id'] ?? null;
                $updates = [];
                $changes = [];

                foreach ($columns as $column) {
                    $value = $rowArray[$column] ?? null;
                    if (! is_string($value) || $value === '') {
                        continue;
                    }

                    [$newValue, $replaced] = $this->replaceValue($value);
                    if (! $replaced) {
                        continue;
                    }

                    $updates[$column] = $newValue;
                    $changes[] = [
                        'table' => $table,
                        'column' => $column,
                        'id' => $id,
                        'old' => $value,
                        'new' => $newValue,
                    ];
                }

                if ($changes === []) {
                    continue;
                }

                $affected[] = [
                    'table' => $table,
                    'id' => $id,
                    'before' => collect($changes)->mapWithKeys(fn (array $c) => [$c['column'] => $c['old']])->all(),
                    'after' => collect($changes)->mapWithKeys(fn (array $c) => [$c['column'] => $c['new']])->all(),
                    'updates' => $updates,
                ];

                foreach ($changes as $change) {
                    $this->line(sprintf(
                        '%s [%s] %s.%s (id=%s)',
                        $dryRun ? 'DRY-RUN' : 'MATCH',
                        'exact',
                        $change['table'],
                        $change['column'],
                        var_export($change['id'], true)
                    ));
                    $this->line('  OLD: '.$this->snippet($change['old']));
                    $this->line('  NEW: '.$this->snippet($change['new']));
                }
            }
        }

        if ($affected === []) {
            $this->info('No exact filler phrases found.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info(sprintf('Exact matches: %d row(s).', count($affected)));

        if ($dryRun) {
            $this->warn('Dry run only. No database changes were written.');

            return self::SUCCESS;
        }

        $backupPath = $this->backupPath();
        File::ensureDirectoryExists(dirname($backupPath));
        File::put($backupPath, json_encode($affected, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);
        $this->info('Backup written: '.$backupPath);

        DB::transaction(function () use ($affected): void {
            foreach ($affected as $row) {
                DB::table($row['table'])->where('id', $row['id'])->update($row['updates']);
            }
        });

        $this->info(sprintf('Updated %d row(s).', count($affected)));

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function replaceValue(string $value): array
    {
        $trimmed = $value;
        if (array_key_exists($trimmed, self::MAPPING)) {
            return [self::MAPPING[$trimmed], true];
        }

        $decoded = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return [$value, false];
        }

        [$replacedValue, $changed] = $this->replaceJson($decoded);
        if (! $changed) {
            return [$value, false];
        }

        return [json_encode($replacedValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true];
    }

    /**
     * @param  array<mixed>  $value
     * @return array{0: array<mixed>, 1: bool}
     */
    private function replaceJson(array $value): array
    {
        $changed = false;

        foreach ($value as $key => $item) {
            if (is_string($item) && array_key_exists($item, self::MAPPING)) {
                $value[$key] = self::MAPPING[$item];
                $changed = true;

                continue;
            }

            if (is_array($item)) {
                [$child, $childChanged] = $this->replaceJson($item);
                if ($childChanged) {
                    $value[$key] = $child;
                    $changed = true;
                }
            }
        }

        return [$value, $changed];
    }

    /**
     * @return list<string>
     */
    private function textColumns(string $table): array
    {
        $columns = [];

        foreach (Schema::getColumns($table) as $column) {
            $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? ''));
            $name = (string) ($column['name'] ?? '');
            if ($name === '') {
                continue;
            }

            if (str_contains($type, 'char') || str_contains($type, 'text') || str_contains($type, 'json') || $type === 'clob') {
                $columns[] = $name;
            }
        }

        return $columns;
    }

    private function backupPath(): string
    {
        $timestamp = now()->format('Ymd-His');

        return storage_path('app/backups/meta-phrases-'.$timestamp.'.json');
    }

    private function snippet(string $value): string
    {
        $singleLine = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return mb_strlen($singleLine) > 180 ? mb_substr($singleLine, 0, 180).'...' : $singleLine;
    }
}
