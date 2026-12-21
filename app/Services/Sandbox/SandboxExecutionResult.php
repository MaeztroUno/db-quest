<?php

namespace App\Services\Sandbox;

readonly class SandboxExecutionResult
{
    /**
     * @param list<string> $columns
     * @param list<array<string, mixed>> $rows
     */
    public function __construct(
        public bool $success,
        public array $columns = [],
        public array $rows = [],
        public int $rowCount = 0,
        public int $affectedRows = 0,
        public int $executionMs = 0,
        public string $engine = 'SQLite',
        public ?string $errorMessage = null,
        public bool $truncated = false,
    ) {}
}
