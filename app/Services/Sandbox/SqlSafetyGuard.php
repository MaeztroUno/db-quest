<?php

namespace App\Services\Sandbox;

class SqlSafetyGuard
{
    /**
     * Keywords that are blocked in standard student sandboxes to prevent
     * filesystem access, pragma tampering, or host-level DB commands.
     */
    private const BLOCKED_PATTERNS = [
        '/\bATTACH\s+DATABASE\b/i',
        '/\bDETACH\s+DATABASE\b/i',
        '/\bPRAGMA\b/i',
        '/\bLOAD_EXTENSION\b/i',
        '/\bINTO\s+OUTFILE\b/i',
        '/\bINTO\s+DUMPFILE\b/i',
        '/\bLOAD\s+DATA\b/i',
        '/\bSHUTDOWN\b/i',
        '/\bCREATE\s+DATABASE\b/i',
        '/\bDROP\s+DATABASE\b/i',
    ];

    public function validate(string $sql, string $evaluationType): ?string
    {
        $trimmed = trim($sql);
        if ($trimmed === '') {
            return 'SQL terminal is empty. Write a query before executing.';
        }

        foreach (self::BLOCKED_PATTERNS as $pattern) {
            if (preg_match($pattern, $trimmed) === 1) {
                return 'Restricted command detected. System-level database operations are disabled in this sandbox.';
            }
        }

        // For query missions, ensure students submit a SELECT/WITH query rather than mutating state.
        if (in_array($evaluationType, ['result_set', 'ordered_result_set'], true)) {
            $withoutComments = preg_replace('/--.*$/m', '', $trimmed) ?? $trimmed;
            $withoutComments = trim(preg_replace('/\/\*.*?\*\//s', '', $withoutComments) ?? $withoutComments);

            if ($withoutComments === '') {
                return 'SQL terminal only contains comments. Write a SELECT query to execute.';
            }

            if (preg_match('/^(SELECT|WITH)\b/i', $withoutComments) !== 1) {
                return 'This mission expects a SELECT (or WITH) query. Use DDL/DML only on schema-modification missions.';
            }
        }

        return null;
    }
}
