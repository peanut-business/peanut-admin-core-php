<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Sequence;

use DateTimeImmutable;

final readonly class BusinessNumberGenerator
{
    public function __construct(private SequenceGenerator $sequence) {}

    public function next(string $key, BusinessNumberRule $rule, ?DateTimeImmutable $now = null): string
    {
        if (!preg_match('/^[a-zA-Z0-9_.-]{1,119}$/D', $key)) {
            throw new \InvalidArgumentException('Invalid business number key.');
        }

        $now ??= new DateTimeImmutable('now', $rule->timezone);
        if ($rule->timezone !== null) {
            $now = $now->setTimezone($rule->timezone);
        }
        $period = match ($rule->reset) {
            'day' => $now->format('Ymd'),
            'month' => $now->format('Ym'),
            'year' => $now->format('Y'),
            'never' => '',
        };
        $sequenceKey = $period === '' ? $key : $key . "\x1f" . $period;
        $value = $this->sequence->next($sequenceKey);
        if ($value < 1 || $value >= 10 ** $rule->width) {
            throw new \OverflowException('Business number sequence exceeded its configured width.');
        }

        $date = $rule->dateFormat === '' ? '' : $now->format($rule->dateFormat);
        return $rule->prefix . $date . str_pad((string) $value, $rule->width, '0', STR_PAD_LEFT);
    }
}
