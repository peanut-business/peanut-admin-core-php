<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Sequence;

use PDO;

final readonly class MySqlSequenceStore implements AtomicSequenceStore
{
    public function __construct(private PDO $pdo, private int $tenantId)
    {
        if ($tenantId < 1) {
            throw new \InvalidArgumentException('A positive tenant ID is required.');
        }
    }

    public function next(string $key): int
    {
        if ($key === '' || strlen($key) > 128) {
            throw new \InvalidArgumentException('A sequence key between 1 and 128 bytes is required.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO pa_business_sequence (tenant_id, sequence_key, current_value) '
            . 'VALUES (:tenant_id, :sequence_key, LAST_INSERT_ID(1)) '
            . 'ON DUPLICATE KEY UPDATE current_value = LAST_INSERT_ID(current_value + 1)'
        );
        $statement->execute([
            'tenant_id' => $this->tenantId,
            'sequence_key' => $key,
        ]);

        $value = filter_var($this->pdo->lastInsertId(), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new \RuntimeException('MySQL sequence increment failed or exceeded the integer range.');
        }

        return $value;
    }
}
