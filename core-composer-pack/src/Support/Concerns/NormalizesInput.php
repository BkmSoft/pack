<?php
declare(strict_types=1);

namespace VoltRun\AuthClient\Support\Concerns;

use VoltRun\AuthClient\Support\InputNormalizer;

trait NormalizesInput
{
    abstract protected function normalizationMap(): array;

    protected function prepareForValidation(): void
    {
        $data = $this->all();

        foreach ($this->normalizationMap() as $key => $rule) {
            if (!array_key_exists($key, $data)) continue;

            $value = $data[$key];

            if (is_callable($rule)) { $data[$key] = $rule($value); continue; }

            if (is_array($rule) && isset($rule['method'])) {
                $method = $rule['method'];
                $args   = $rule['args'] ?? [];

                $data[$key] = match ($method) {
                    'uuid'   => InputNormalizer::uuid($value),
                    'string' => InputNormalizer::string($value),
                    'int'    => InputNormalizer::int($value, ...$args),
                    'bool'   => InputNormalizer::bool($value),
                    'array'  => InputNormalizer::array($value),
                    default  => $value,
                };
            }
        }

        $this->replace($data);
    }
}
