<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use Phinx\Db\Adapter\SQLiteAdapter as PhinxSqliteAdapter;

/** SQLite only auto-increments INTEGER keys, so BIGINT columns become INTEGER. */
final class SqliteAdapter extends PhinxSqliteAdapter
{
    public function getSqlType(\Phinx\Util\Literal|string $type, ?int $limit = null): array
    {
        return parent::getSqlType($type === self::PHINX_TYPE_BIG_INTEGER ? self::PHINX_TYPE_INTEGER : $type, $limit);
    }
}
