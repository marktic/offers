<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Types;

enum OfferStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
