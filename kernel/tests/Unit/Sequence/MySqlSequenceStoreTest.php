<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Tests\Unit\Sequence;

use PDO;
use PDOStatement;
use PeanutAdmin\Kernel\Sequence\MySqlSequenceStore;
use PHPUnit\Framework\TestCase;

final class MySqlSequenceStoreTest extends TestCase
{
    public function testItUsesLastInsertIdOnTheSameConnection(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with([
            'tenant_id' => 7,
            'sequence_key' => 'invoice-20261215',
        ]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::stringContains(
            'ON DUPLICATE KEY UPDATE current_value = LAST_INSERT_ID(current_value + 1)'
        ))->willReturn($statement);
        $pdo->expects(self::once())->method('lastInsertId')->willReturn('12');

        self::assertSame(12, (new MySqlSequenceStore($pdo, 7))->next('invoice-20261215'));
    }
}
