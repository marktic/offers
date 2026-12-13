<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

class DeletePartner extends AbstractPartnerAction
{
    public function handle(int $id): void
    {
        $this->deleteRecord($id);
    }
}
