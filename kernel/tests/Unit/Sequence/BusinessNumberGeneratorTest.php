<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Tests\Unit\Sequence;

use DateTimeImmutable;
use InvalidArgumentException;
use OverflowException;
use PeanutAdmin\Kernel\Sequence\AtomicSequenceStore;
use PeanutAdmin\Kernel\Sequence\BusinessNumberGenerator;
use PeanutAdmin\Kernel\Sequence\BusinessNumberRule;
use PeanutAdmin\Kernel\Sequence\SequenceGenerator;
use PHPUnit\Framework\TestCase;

final class BusinessNumberGeneratorTest extends TestCase
{
    public function testItFormatsAndScopesAResettingNumberByPeriod(): void
    {
        $store = new class implements AtomicSequenceStore {
            public array $keys = [];
            public function next(string $key): int { $this->keys[] = $key; return count($this->keys); }
        };

        $generator = new BusinessNumberGenerator(new SequenceGenerator($store));
        $number = $generator->next(
            'invoice',
            new BusinessNumberRule('INV-', 'Y-m-d-', 4, 'day'),
            new DateTimeImmutable('2026-12-15 09:30:00'),
        );

        self::assertSame('INV-2026-12-15-0001', $number);
        self::assertSame(["invoice\x1f20261215"], $store->keys);
    }

    public function testBusinessKeyCannotContainAColon(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $generator = new BusinessNumberGenerator(new SequenceGenerator(new class implements AtomicSequenceStore {
            public function next(string $key): int { return 1; }
        }));
        $generator->next('invoice:bad', new BusinessNumberRule('', 'Ymd', 4, 'never'));
    }

    public function testItRejectsASequenceThatCannotFitTheConfiguredWidth(): void
    {
        $store = new class implements AtomicSequenceStore {
            public function next(string $key): int { return 1000; }
        };

        $this->expectException(OverflowException::class);
        $generator = new BusinessNumberGenerator(new SequenceGenerator($store));
        $generator->next(
            'invoice', new BusinessNumberRule('', '', 3, 'never')
        );
    }
}
