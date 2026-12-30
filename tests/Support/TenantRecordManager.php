<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use Nip\Records\RecordManager;

final class TenantRecordManager extends RecordManager
{
    public function getMorphName(): string
    {
        return 'host-site';
    }
}
