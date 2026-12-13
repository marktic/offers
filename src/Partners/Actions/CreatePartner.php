<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Marktic\Offers\Partners\Models\Partner;

class CreatePartner extends AbstractPartnerAction
{
    public function handle(array $attributes): Partner
    {
        return $this->createRecord($attributes);
    }
}
