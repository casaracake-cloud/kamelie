<?php
namespace App\Modules\Workflow\Domain\Services;

class RuleEvaluatorService
{
    public function evaluate(array $conditions, array $payload): bool
    {
        foreach ($conditions as $condition) {
            if (!$this->evaluateCondition($condition, $payload)) {
                return false;
            }
        }
        return true;
    }

    private function evaluateCondition(array $condition, array $payload): bool
    {
        $field = $condition['field'] ?? '';
        $operator = $condition['operator'] ?? '=';
        $expectedValue = $condition['value'] ?? '';
        
        // Default false if field doesn't exist in payload
        $actualValue = data_get($payload, $field);
        if ($actualValue === null) return false;

        return match ($operator) {
            '=' => $actualValue == $expectedValue,
            '!=' => $actualValue != $expectedValue,
            '>' => (float)$actualValue > (float)$expectedValue,
            '<' => (float)$actualValue < (float)$expectedValue,
            'contains' => str_contains((string)$actualValue, (string)$expectedValue),
            default => false,
        };
    }
}
