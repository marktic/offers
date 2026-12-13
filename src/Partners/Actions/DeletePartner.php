<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Nip\Records\Record;

class DeletePartner extends AbstractPartnerAction
{
    public function handle(int $id, ?Record $tenant = null): void
    {
        $this->deleteRecord($id, $tenant);
    }
}
