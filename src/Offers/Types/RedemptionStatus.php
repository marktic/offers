<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Types;

enum RedemptionStatus: string
{
    case Claimed = 'claimed';
    case Redeemed = 'redeemed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
