<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use DateTimeImmutable;

final readonly class ClaimAllowance
{
    public function __construct(
        /** Claims allowed in the period; null is unlimited. */
        public ?int $limit,
        /** Claims already made in the period. */
        public int $used,
        /** When the count starts again; null when it never does. */
        public ?DateTimeImmutable $renewsAt,
    ) {
    }

    public function remaining(): ?int
    {
        return $this->limit === null ? null : max(0, $this->limit - $this->used);
    }

    public function isUsedUp(): bool
    {
        return $this->remaining() === 0;
    }
}
