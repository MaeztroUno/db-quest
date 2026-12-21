<?php

namespace App\Services\Sandbox;

use App\Models\Mission;
use App\Models\User;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

class SandboxManager
{
    public function __construct(
        private readonly SqlSafetyGuard $guard,
    ) {}

    public function getSandboxPath(User $user, Mission $mission): string
    {
        $base = config('dbquest.sandbox_path')
            ?: (env('VERCEL') ? '/tmp/sandboxes' : storage_path('app/sandboxes'));

        return rtrim((string) $base, '/\\') . "/u_{$user->id}/m_{$mission->id}.sqlite";
    }

    public function ensureProvisioned(User $user, Mission $mission): string
    {
        $path = $this->getSandboxPath($user, $mission);

        if (! File::exists($path)) {
            $this->seedDatabaseFile($path, $mission->seed_sql);
        }

        return $path;
    }

    public function resetSandbox(User $user, Mission $mission): void
    {
        $path = $this->getSandboxPath($user, $mission);
        if (File::exists($path)) {
            File::delete($path);
        }

        $this->seedDatabaseFile($path, $mission->seed_sql);
    }

    /**
     * Inspect live tables and columns inside the student's isolated sandbox DB.
     *
     * @return list<array{name: string, columns: list<array{name: string, type: string, pk: bool}>, row_count: int}>
     */
    public function getSchemaOverview(User $user, Mission $mission): array
    {
        $path = $this->ensureProvisioned($user, $mission);
        $pdo = $this->openPdo($path);

        $tables = $pdo->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
        )->fetchAll(PDO::FETCH_COLUMN);

        $overview = [];
        foreach ($tables as $table) {
            $quoted = '"' . str_replace('"', '""', (string) $table) . '"';
            $cols = $pdo->query("PRAGMA table_info({$quoted})")->fetchAll(PDO::FETCH_ASSOC);
            $count = (int) $pdo->query("SELECT COUNT(*) FROM {$quoted}")->fetchColumn();

            $overview[] = [
                'name' => (string) $table,
                'row_count' => $count,
                'columns' => array_map(fn (array $col) => [
                    'name' => (string) $col['name'],
                    'type' => (string) ($col['type'] ?: 'TEXT'),
                    'pk' => ((int) $col['pk']) === 1,
                ], $cols),
            ];
        }

        return $overview;
    }

    public function executeForMission(User $user, Mission $mission, string $sql): SandboxExecutionResult
    {
        $validationError = $this->guard->validate($sql, $mission->evaluation_type);
        if ($validationError !== null) {
            return new SandboxExecutionResult(
                success: false,
                engine: 'SQLite',
                errorMessage: $validationError,
            );
        }

        $path = $this->ensureProvisioned($user, $mission);

        return $this->executeOnFile($path, $sql);
    }

    public function executeOnSeededMemory(string $seedSql, string $sql): SandboxExecutionResult
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec($seedSql);

        return $this->runSqlOnPdo($pdo, $sql);
    }

    public function executeScalarOnStudentSandbox(User $user, Mission $mission, string $sql): mixed
    {
        $path = $this->ensureProvisioned($user, $mission);
        $pdo = $this->openPdo($path);
        $stmt = $pdo->query($sql);

        return $stmt ? $stmt->fetchColumn() : null;
    }

    private function executeOnFile(string $path, string $sql): SandboxExecutionResult
    {
        $pdo = $this->openPdo($path);

        return $this->runSqlOnPdo($pdo, $sql);
    }

    private function runSqlOnPdo(PDO $pdo, string $sql): SandboxExecutionResult
    {
        $maxRows = (int) config('dbquest.max_rows', 500);
        $start = hrtime(true);

        try {
            $statements = $this->splitStatements($sql);
            $lastRows = [];
            $columns = [];
            $affected = 0;

            foreach ($statements as $statement) {
                $stmt = $pdo->prepare($statement);
                $stmt->execute();

                if ($stmt->columnCount() > 0) {
                    $fetched = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $columns = [];
                    for ($i = 0; $i < $stmt->columnCount(); $i++) {
                        $meta = $stmt->getColumnMeta($i);
                        $columns[] = (string) ($meta['name'] ?? "col_{$i}");
                    }
                    $lastRows = $fetched;
                } else {
                    $affected += $stmt->rowCount();
                }
            }

            $truncated = count($lastRows) > $maxRows;
            if ($truncated) {
                $lastRows = array_slice($lastRows, 0, $maxRows);
            }

            $elapsedMs = max(1, (int) round((hrtime(true) - $start) / 1_000_000));

            return new SandboxExecutionResult(
                success: true,
                columns: $columns,
                rows: $lastRows,
                rowCount: count($lastRows),
                affectedRows: $affected,
                executionMs: $elapsedMs,
                engine: $this->engineLabel($pdo),
                truncated: $truncated,
            );
        } catch (Throwable $e) {
            $elapsedMs = max(1, (int) round((hrtime(true) - $start) / 1_000_000));

            return new SandboxExecutionResult(
                success: false,
                executionMs: $elapsedMs,
                engine: $this->engineLabel($pdo),
                errorMessage: $e->getMessage(),
            );
        }
    }

    private function engineLabel(PDO $pdo): string
    {
        try {
            return 'SQLite ' . (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        } catch (Throwable) {
            return 'SQLite';
        }
    }

    private function seedDatabaseFile(string $path, string $seedSql): void
    {
        File::ensureDirectoryExists(dirname($path));
        $pdo = $this->openPdo($path);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec($seedSql);
    }

    private function openPdo(string $path): PDO
    {
        $pdo = new PDO("sqlite:{$path}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, (int) config('dbquest.timeout_seconds', 5));
        $pdo->exec('PRAGMA foreign_keys = ON;');

        return $pdo;
    }

    /**
     * Split SQL by semicolons outside of single/double quoted strings.
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inSingle = false;
        $inDouble = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $prev = $i > 0 ? $sql[$i - 1] : '';

            if ($ch === "'" && ! $inDouble && $prev !== '\\') {
                $inSingle = ! $inSingle;
            } elseif ($ch === '"' && ! $inSingle && $prev !== '\\') {
                $inDouble = ! $inDouble;
            }

            if ($ch === ';' && ! $inSingle && ! $inDouble) {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                continue;
            }

            $current .= $ch;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}
