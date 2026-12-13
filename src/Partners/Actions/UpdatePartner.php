<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Marktic\Offers\Partners\Models\Partner;

class UpdatePartner extends AbstractPartnerAction
{
    public function handle(int $id, array $attributes): Partner
    {
        return $this->updateRecord($id, $attributes);
    }
}
