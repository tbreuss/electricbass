<?php

namespace app\features\content;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Json;

final class Command extends Controller
{
    /** @var string[] */
    private const RUNTIME_FIELDS = ['hits', 'comments', 'ratings', 'ratingAvg'];

    /** Marks the database environment an exported file comes from */
    private const ENV_FIELD = '_env';

    /**
     * Export a DB table to files (editorial fields only).
     *
     * Example: php yii content/export blog
     */
    public function actionExport(string $table, string $dir = ''): int
    {
        if ($this->environment() === '') {
            $this->stderr("no environment name: set CONTENT_ENV or MYSQL_HOST and MYSQL_DB in .env\n");
            return ExitCode::CONFIG;
        }

        $schema = Yii::$app->db->schema->getTableSchema($table, true);
        if ($schema === null) {
            $this->stderr("unknown table: {$table}\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $dir = $this->resolveDir($table, $dir);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $rows = Yii::$app->db->createCommand("SELECT * FROM [[$table]] ORDER BY id ASC")->queryAll();
        $bodyField = $this->detectBodyField($rows[0] ?? []);
        $count = 0;

        foreach ($rows as $row) {
            $file = $this->filePath($dir, $table, $row, $bodyField !== null);
            $targetDir = dirname($file);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $row = [self::ENV_FIELD => $this->environment()] + $row;
            file_put_contents($file, $this->toFileContent($row, $bodyField));
            $count++;
            $this->stdout("exported: {$file}\n");
        }

        $this->stdout("done: {$count} rows exported from {$table} to {$dir}\n");
        return ExitCode::OK;
    }

    /**
     * Import files into a DB table (upsert by id). Runtime fields are ignored.
     *
     * Always shows the changes first and writes only after confirmation.
     * All files must have been exported from the current database environment.
     *
     * Example: php yii content/import blog
     */
    public function actionImport(string $table, string $dir = ''): int
    {
        $environment = $this->environment();
        if ($environment === '') {
            $this->stderr("no environment name: set CONTENT_ENV or MYSQL_HOST and MYSQL_DB in .env\n");
            return ExitCode::CONFIG;
        }

        $schema = Yii::$app->db->schema->getTableSchema($table, true);
        if ($schema === null) {
            $this->stderr("unknown table: {$table}\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $tableColumns = array_keys($schema->columns);

        $dir = $this->resolveDir($table, $dir);
        $files = array_merge(
            glob($dir . '/*.md') ?: [],
            glob($dir . '/*.json') ?: [],
            glob($dir . '/_deleted/*.md') ?: [],
            glob($dir . '/_deleted/*.json') ?: []
        );
        if (empty($files)) {
            $this->stderr("no files found in {$dir}\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        sort($files);

        $rows = [];
        $foreign = [];
        $invalid = 0;
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $row = $content === false ? null : $this->fromFileContent($content, $file, $table);
            if ($row === null || !isset($row['id'])) {
                $this->stderr("skip invalid: {$file}\n");
                $invalid++;
                continue;
            }

            $origin = (string)($row[self::ENV_FIELD] ?? '');
            if ($origin !== $environment) {
                $foreign[$file] = $origin === '' ? 'unknown' : $origin;
                continue;
            }

            foreach (self::RUNTIME_FIELDS as $f) {
                unset($row[$f]);
            }

            // Keep only known table columns.
            $row = array_intersect_key($row, array_flip($tableColumns));
            $row['id'] = (int)$row['id'];
            $rows[$file] = $row;
        }

        // A single file from elsewhere stops the whole import.
        if (!empty($foreign)) {
            $this->stderr(count($foreign) . " file(s) not exported from environment '{$environment}':\n");
            foreach (array_slice($foreign, 0, 10, true) as $file => $origin) {
                $this->stderr("  {$file} (from: {$origin})\n");
            }
            $this->stderr("nothing imported. Export again: php yii content/export {$table}\n");
            return ExitCode::DATAERR;
        }

        // Dry run: collect the changes without writing.
        $inserts = [];
        $updates = [];
        $unchanged = 0;
        foreach ($rows as $file => $row) {
            $existing = (new \yii\db\Query())->from($table)->where(['id' => $row['id']])->one();
            if ($existing === false) {
                $inserts[$file] = $row;
                $this->stdout("DRYRUN insert: {$row['id']} {$file}\n");
                continue;
            }

            $changes = $this->diffRow($existing, $row);
            if (empty($changes)) {
                $unchanged++;
                continue;
            }
            $updates[$file] = [$row['id'], $changes];
            $this->stdout("DRYRUN update: {$row['id']} {$file} [" . implode(', ', array_keys($changes)) . "]\n");
        }

        $summary = count($inserts) . ' to insert, ' . count($updates) . " to update, {$unchanged} unchanged, {$invalid} invalid";
        $this->stdout("environment '{$environment}', table {$table}: {$summary}\n");
        $exitCode = $invalid > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;

        if (empty($inserts) && empty($updates)) {
            return $exitCode;
        }

        // confirm() answers yes on its own in non-interactive mode.
        if (!$this->interactive) {
            $this->stderr("import needs a confirmation, nothing written (run without --interactive=0)\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        if (!$this->confirm("Import these changes into '{$environment}'?")) {
            $this->stdout("nothing written\n");
            return $exitCode;
        }

        Yii::$app->db->transaction(static function (\yii\db\Connection $db) use ($table, $inserts, $updates): void {
            foreach ($inserts as $row) {
                $db->createCommand()->insert($table, $row)->execute();
            }
            foreach ($updates as [$id, $changes]) {
                $db->createCommand()->update($table, $changes, ['id' => $id])->execute();
            }
        });

        $this->stdout('done: ' . count($inserts) . ' inserted, ' . count($updates) . " updated\n");
        return $exitCode;
    }

    private function environment(): string
    {
        if (!empty($_ENV['CONTENT_ENV'])) {
            return (string)$_ENV['CONTENT_ENV'];
        }

        // "host/dbname" from the DSN, no credentials
        $dsn = (string)Yii::$app->db->dsn;
        if (!preg_match('/host=([^;]+)/', $dsn, $host) || !preg_match('/dbname=([^;]+)/', $dsn, $name)) {
            return '';
        }
        return $host[1] . '/' . $name[1];
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function diffRow(array $existing, array $row): array
    {
        $changes = [];
        foreach ($row as $key => $value) {
            if ($key === 'id') {
                continue;
            }
            if (!array_key_exists($key, $existing)) {
                $changes[$key] = $value;
                continue;
            }
            if (!$this->valuesEqual($existing[$key], $value)) {
                $changes[$key] = $value;
            }
        }
        return $changes;
    }

    private function valuesEqual(mixed $dbValue, mixed $fileValue): bool
    {
        if ($dbValue === $fileValue) {
            return true;
        }
        // Treat NULL and empty string as equivalent (export/import round-trip cannot represent NULL body distinctly).
        if (($dbValue === null && $fileValue === '') || ($dbValue === '' && $fileValue === null)) {
            return true;
        }
        if ($dbValue === null || $fileValue === null) {
            return $dbValue === $fileValue;
        }
        if (is_bool($dbValue) || is_bool($fileValue)) {
            return (bool)$dbValue === (bool)$fileValue;
        }
        if (is_numeric($dbValue) && is_numeric($fileValue)) {
            return (string)$dbValue === (string)$fileValue;
        }
        if (is_array($dbValue) || is_array($fileValue)) {
            $normalize = static function (mixed $v): string {
                if (is_array($v)) {
                    return Json::encode($v);
                }
                if (is_string($v)) {
                    $decoded = json_decode($v, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return Json::encode($decoded);
                    }
                }
                return (string)$v;
            };
            return $normalize($dbValue) === $normalize($fileValue);
        }
        // Normalize line endings for stable round-trips.
        $dbNorm = str_replace(["\r\n", "\r"], "\n", (string)$dbValue);
        $fileNorm = str_replace(["\r\n", "\r"], "\n", (string)$fileValue);
        if ($dbNorm === $fileNorm) {
            return true;
        }
        return trim($dbNorm) === trim($fileNorm);
    }

    private function resolveDir(string $table, string $dir): string
    {
        if ($dir === '') {
            $dir = '@app/content/' . $table;
        }
        return Yii::getAlias($dir);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function detectBodyField(array $row): ?string
    {
        foreach (['text', 'content', 'joke', 'alpha_tex'] as $candidate) {
            if (array_key_exists($candidate, $row)) {
                return $candidate;
            }
        }
        return null;
    }

    private function bodyFieldForTable(string $table): ?string
    {
        $map = [
            'album' => 'text',
            'blog' => 'text',
            'catalog' => 'text',
            'glossar' => 'content',
            'joke' => 'joke',
            'lesson' => 'text',
            'quiz' => 'content',
            'video' => 'text',
            'website' => 'content',
            'alpha_tab' => 'alpha_tex',
            'alpha_drums' => 'alpha_tex',
        ];
        return $map[$table] ?? null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function filePath(string $dir, string $table, array $row, bool $hasBody): string
    {
        $id = (int)($row['id'] ?? 0);
        $slug = '';
        foreach (['url', 'uid', 'eid', 'name'] as $key) {
            if (!empty($row[$key]) && is_string($row[$key])) {
                $slug = $row[$key];
                break;
            }
        }
        $slug = trim($slug, '/');
        if (str_starts_with($slug, $table . '/')) {
            $slug = substr($slug, strlen($table) + 1);
        }
        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', $slug);
        $slug = trim((string)$slug, '-');
        if ($slug === '' || $slug === (string)$id) {
            $name = (string)$id;
        } else {
            $name = $id . '-' . $slug;
        }

        $isDeleted = $this->isDeletedRow($row);
        $baseDir = $isDeleted ? ($dir . '/_deleted') : $dir;
        $ext = $hasBody ? 'md' : 'json';
        return $baseDir . '/' . $name . '.' . $ext;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function isDeletedRow(array $row): bool
    {
        if (array_key_exists('deleted', $row)) {
            $v = $row['deleted'];
            if ($v !== null && $v !== '' && $v !== 0 && $v !== '0') {
                return true;
            }
        }
        if (!empty($row['movedTo'])) {
            return true;
        }
        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toFileContent(array $row, ?string $bodyField): string
    {
        foreach (self::RUNTIME_FIELDS as $f) {
            unset($row[$f]);
        }

        if ($bodyField === null) {
            return Json::encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        }

        $body = (string)($row[$bodyField] ?? '');
        unset($row[$bodyField]);

        $json = Json::encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return "---json\n" . $json . "\n---\n" . $body . "\n";
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fromFileContent(string $content, string $file, string $table): ?array
    {
        if (str_ends_with($file, '.json')) {
            try {
                $data = Json::decode($content);
            } catch (\Throwable) {
                return null;
            }
            return is_array($data) ? $data : null;
        }

        if (!str_starts_with($content, "---json\n")) {
            return null;
        }
        $rest = substr($content, strlen("---json\n"));
        $pos = strpos($rest, "\n---\n");
        if ($pos === false) {
            return null;
        }
        $json = substr($rest, 0, $pos);
        $body = substr($rest, $pos + strlen("\n---\n"));
        $body = rtrim($body, "\n");

        try {
            $meta = Json::decode($json);
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($meta)) {
            return null;
        }

        $bodyField = $this->bodyFieldForTable($table) ?? $this->detectBodyField($meta) ?? 'text';
        $meta[$bodyField] = $body;
        return $meta;
    }
}
