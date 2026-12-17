<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Types;

enum PartnerStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
