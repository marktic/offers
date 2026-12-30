<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models;

use Marktic\Offers\AbstractBase\Models\Relations\TimestampedHasAndBelongsToMany;
use Marktic\Offers\AbstractBase\Queries\DeleteQuery;
use Marktic\Offers\AbstractBase\Queries\InsertQuery;
use Marktic\Offers\AbstractBase\Queries\SelectQuery;
use Marktic\Offers\AbstractBase\Queries\UpdateQuery;
use Marktic\Offers\Utility\PackageConfig;
use Nip\Database\Connections\Connection;
use Nip\Database\Query\AbstractQuery;
use Nip\I18n\Translatable\HasTranslations;
use Nip\Records\RecordManager;
use Nip\Records\Relations\HasAndBelongsToMany;
use Throwable;
use WeakMap;

abstract class OffersRepository extends RecordManager
{
    use HasTranslations;

    private const QUERIES = [
        'select' => SelectQuery::class,
        'insert' => InsertQuery::class,
        'update' => UpdateQuery::class,
        'delete' => DeleteQuery::class,
    ];

    /** @var WeakMap<Connection, int>|null How many transactions opened here are running on each connection. */
    private static ?WeakMap $transactions = null;

    /** Used for URLs, translations and finding the repository by name. */
    protected function generateController(): string
    {
        return static::CONTROLLER;
    }

    protected function getTranslateRoot(): string
    {
        return $this->getController();
    }

    protected function configuredTable(string $name, string $table): string
    {
        return PackageConfig::tableName($name, $table) ?? $table;
    }

    public function getModelNamespace(): string
    {
        return substr(static::class, 0, strrpos(static::class, '\\'));
    }

    public function newRelation($type)
    {
        if ($type === HasAndBelongsToMany::NAME) {
            $relation = new TimestampedHasAndBelongsToMany();
            $relation->setManager($this);

            return $relation;
        }

        return parent::newRelation($type);
    }

    public function newQuery($type = 'select'): AbstractQuery
    {
        $class = self::QUERIES[$type];
        $query = new $class();
        $query->setManager($this->getDB());
        $query->cols('`' . $this->getTable() . '`.*');
        $query->from($this->getFullNameTable());
        $query->table($this->getTable());

        return $query;
    }

    /** Keeps zeros, which the ORM would save as empty strings, and leaves out columns the record never had. */
    public function getQueryModelData($model): array
    {
        $attributes = $model->getAttributes();
        $data = [];
        foreach ($model->getDirty($this->getFields()) as $field => $value) {
            if ($value !== null || array_key_exists($field, $attributes)) {
                $data[$field] = $value === '' && $this->isNullable($field) ? null : $value;
            }
        }

        return $data;
    }

    /**
     * Saves all changes made by the callback, or none when it throws.
     * All repositories of the package share one connection. Inside another
     * call only the changes of the inner callback are undone.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $connection = $this->getDB();
        self::$transactions ??= new WeakMap();
        $depth = self::$transactions[$connection] ?? 0;
        $savepoint = 'SAVEPOINT mkt_offers_' . $depth;

        $connection->execute($depth === 0 ? 'START TRANSACTION' : $savepoint);
        self::$transactions[$connection] = $depth + 1;
        try {
            $result = $callback();
            $connection->execute($depth === 0 ? 'COMMIT' : 'RELEASE ' . $savepoint);

            return $result;
        } catch (Throwable $exception) {
            $connection->execute($depth === 0 ? 'ROLLBACK' : 'ROLLBACK TO ' . $savepoint);

            throw $exception;
        } finally {
            self::$transactions[$connection] = $depth;
        }
    }

    protected function newDbConnection()
    {
        $name = PackageConfig::databaseConnection();

        return $name === null || !function_exists('app') ? parent::newDbConnection() : \app('db')->connection($name);
    }
}
