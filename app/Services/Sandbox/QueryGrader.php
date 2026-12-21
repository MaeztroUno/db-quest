<?php

namespace App\Services\Sandbox;

use App\Models\Mission;
use App\Models\User;
use Throwable;

class QueryGrader
{
    public function __construct(
        private readonly SandboxManager $sandbox,
    ) {}

    /**
     * @return array{passed: bool, feedback: string}
     */
    public function evaluate(User $user, Mission $mission, SandboxExecutionResult $actual): array
    {
        if (! $actual->success) {
            return [
                'passed' => false,
                'feedback' => $actual->errorMessage ?? 'Query execution failed.',
            ];
        }

        if ($mission->evaluation_type === 'state_assertion') {
            return $this->evaluateStateAssertion($user, $mission);
        }

        return $this->evaluateResultSet(
            $mission,
            $actual,
            ordered: $mission->evaluation_type === 'ordered_result_set',
        );
    }

    /**
     * @return array{passed: bool, feedback: string}
     */
    private function evaluateStateAssertion(User $user, Mission $mission): array
    {
        if (! $mission->assertion_sql) {
            return ['passed' => false, 'feedback' => 'Mission assertion SQL is not configured.'];
        }

        try {
            $value = $this->sandbox->executeScalarOnStudentSandbox($user, $mission, $mission->assertion_sql);
        } catch (Throwable $e) {
            return [
                'passed' => false,
                'feedback' => 'Database state check failed: ' . $e->getMessage(),
            ];
        }

        $expected = (string) ($mission->expected_assertion_value ?? '1');
        if ((string) $value === $expected) {
            return [
                'passed' => true,
                'feedback' => 'Database state verified! Your changes were persisted in the live sandbox.',
            ];
        }

        return [
            'passed' => false,
            'feedback' => "Query executed, but the database state does not match the mission objective yet (expected {$expected}, got " . ($value ?? 'null') . ').',
        ];
    }

    /**
     * @return array{passed: bool, feedback: string}
     */
    private function evaluateResultSet(Mission $mission, SandboxExecutionResult $actual, bool $ordered): array
    {
        if (! $mission->expected_sql) {
            return ['passed' => false, 'feedback' => 'Mission expected SQL is not configured.'];
        }

        $expected = $this->sandbox->executeOnSeededMemory($mission->seed_sql, $mission->expected_sql);
        if (! $expected->success) {
            return ['passed' => false, 'feedback' => 'Reference query failed: ' . $expected->errorMessage];
        }

        $actualCols = array_map('strtolower', $actual->columns);
        $expectedCols = array_map('strtolower', $expected->columns);

        if ($actualCols !== $expectedCols) {
            return [
                'passed' => false,
                'feedback' => 'Column mismatch. Expected columns: [' . implode(', ', $expected->columns) . '], got: [' . implode(', ', $actual->columns) . '].',
            ];
        }

        $actualNorm = $this->normalizeRows($actual->rows);
        $expectedNorm = $this->normalizeRows($expected->rows);

        if (! $ordered) {
            sort($actualNorm);
            sort($expectedNorm);
        }

        if ($actualNorm === $expectedNorm) {
            return [
                'passed' => true,
                'feedback' => 'Exact match! Result set verified against live database output.',
            ];
        }

        $expectedCount = count($expectedNorm);
        $actualCount = count($actualNorm);

        return [
            'passed' => false,
            'feedback' => $actualCount !== $expectedCount
                ? "Row count mismatch: expected {$expectedCount} row(s), got {$actualCount}."
                : ($ordered
                    ? 'Rows match in count, but the ordering or values do not match. Check your ORDER BY clause.'
                    : 'Row count matches, but the returned values do not match the mission requirements.'),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<string>
     */
    private function normalizeRows(array $rows): array
    {
        return array_map(function (array $row): string {
            $normalized = [];
            foreach ($row as $k => $v) {
                $normalized[strtolower((string) $k)] = $v === null ? null : (string) $v;
            }
            ksort($normalized);

            return json_encode($normalized, JSON_THROW_ON_ERROR);
        }, $rows);
    }
}
