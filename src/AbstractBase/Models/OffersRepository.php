<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models;

use Nip\I18n\Translatable\HasTranslations;
use Nip\Records\RecordManager;
use Nip\Records\Relations\HasAndBelongsToMany;
use Marktic\Offers\AbstractBase\Models\Relations\TimestampedHasAndBelongsToMany;

abstract class OffersRepository extends RecordManager
{
    use HasTranslations;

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
        return \Marktic\Offers\Utility\PackageConfig::tableName($name, $table) ?? $table;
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
}
