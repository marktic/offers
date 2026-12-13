<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Marktic\Offers\Partners\Models\Partner;
use Nip\Records\Record;

class UpdatePartner extends AbstractPartnerAction
{
    public function handle(int $id, array $attributes, ?Record $tenant = null): Partner
    {
        return $this->updateRecord($id, $attributes, $tenant);
    }
}
