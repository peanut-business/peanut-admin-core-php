<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Tests\Unit\Sequence;

use DateTimeImmutable;
use PeanutAdmin\Kernel\Sequence\AtomicSequenceStore;
use PeanutAdmin\Kernel\Sequence\BusinessNumberGenerator;
use PeanutAdmin\Kernel\Sequence\BusinessNumberRule;
use PeanutAdmin\Kernel\Sequence\SequenceGenerator;
use PHPUnit\Framework\TestCase;

final class BusinessNumberPeriodTest extends TestCase
{
    public function testExplicitTimezoneControlsDateAndResetAtSameInstant(): void
    {
        $store = new class implements AtomicSequenceStore {
            private array $values = [];
            public function next(string $key): int
            {
                return $this->values[$key] = ($this->values[$key] ?? 0) + 1;
            }
        };
        $generator = new BusinessNumberGenerator(new SequenceGenerator($store));
        $utc = new BusinessNumberRule('U', 'Ymd', 2, 'day', new \DateTimeZone('UTC'));
        $local = new BusinessNumberRule('L', 'Ymd', 2, 'day', new \DateTimeZone('Asia/Shanghai'));
        $before = new DateTimeImmutable('2026-12-15T15:59:00Z');
        $after = new DateTimeImmutable('2026-12-15T16:00:00Z');
        self::assertSame('U2026121501', $generator->next('utc', $utc, $before));
        self::assertSame('U2026121502', $generator->next('utc', $utc, $after));
        self::assertSame('L2026121501', $generator->next('local', $local, $before));
        self::assertSame('L2026121601', $generator->next('local', $local, $after));
    }

    public function testOnlyTheConfiguredBoundaryRestartsTheCounter(): void
    {
        $store = new class implements AtomicSequenceStore {
            private array $values = [];

            public function next(string $key): int
            {
                return $this->values[$key] = ($this->values[$key] ?? 0) + 1;
            }
        };
        $generator = new BusinessNumberGenerator(new SequenceGenerator($store));
        $dates = ['2026-11-29', '2026-11-30', '2026-12-01', '2027-01-01'];
        foreach ([
            'day' => ['Ymd-', ['01', '01', '01', '01']],
            'month' => ['Ym', ['01', '02', '01', '01']],
            'year' => ['Y', ['01', '02', '03', '01']],
            'never' => ['', ['01', '02', '03', '04']],
        ] as $reset => [$format, $expected]) {
            $rule = new BusinessNumberRule('PO-', $format, 2, $reset);
            foreach ($dates as $index => $date) {
                $now = new DateTimeImmutable($date);
                self::assertSame('PO-' . $now->format($format) . $expected[$index],
                    $generator->next('test.' . $reset, $rule, $now));
            }
        }
    }
}
