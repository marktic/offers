<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Eligibility;

interface RedemptionSubjectInterface
{
    public function getSubjectType(): string;

    public function getSubjectId(): string;
}
