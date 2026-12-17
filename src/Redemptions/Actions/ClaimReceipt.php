<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Redemptions\Models\Redemption;

final readonly class ClaimReceipt
{
    public function __construct(
        public Redemption $redemption,
        public string $token,
    ) {
    }
}
