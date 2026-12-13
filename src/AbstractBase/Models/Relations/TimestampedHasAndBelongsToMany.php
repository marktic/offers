<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Relations;

use DateTimeImmutable;
use DateTimeZone;
use Nip\Records\Relations\HasAndBelongsToMany;

class TimestampedHasAndBelongsToMany extends HasAndBelongsToMany
{
    protected function formatAttachData($record): array
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

        return array_replace(parent::formatAttachData($record), [
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
