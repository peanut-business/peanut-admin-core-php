<?php

declare(strict_types=1);

namespace PeanutAdmin\Kernel\Sequence;

final readonly class BusinessNumberRule
{
    public function __construct(
        public string $prefix,
        public string $dateFormat,
        public int $width,
        public string $reset,
        public ?\DateTimeZone $timezone = null,
    ) {
        if ($width < 1 || $width > 18) {
            throw new \InvalidArgumentException('Business number width must be between 1 and 18.');
        }
        $required = match ($reset) {
            'day' => 'Ymd',
            'month' => 'Ym',
            'year' => 'Y',
            'never' => '',
            default => throw new \InvalidArgumentException('Unknown business number reset period.'),
        };
        $tokens = str_replace(['-', '/', '_', '.'], '', $dateFormat);
        if (!in_array($tokens, ['', 'Y', 'Ym', 'Ymd'], true) || !str_starts_with($tokens, $required)) {
            throw new \InvalidArgumentException('Use Y, Ym or Ymd with enough precision for the reset period.');
        }
    }
}
