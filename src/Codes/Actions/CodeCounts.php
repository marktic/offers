<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

final readonly class CodeCounts
{
    public function __construct(
        public int $total,
        public int $claimed,
    ) {
    }

    public function free(): int
    {
        return $this->total - $this->claimed;
    }
}
