<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Base\Forms;

use InvalidArgumentException;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Nip\Records\Record;
use Psr\Container\ContainerExceptionInterface;

/**
 * Saves through the package's create and update operations instead of writing
 * the submitted values straight to the record, so the admin gets the same
 * validation, defaults and tenant checks as code that calls them directly.
 */
abstract class FormModel extends \Nip\Form\FormModel
{
    protected ?Record $tenant = null;

    public function setTenant(?Record $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function initialize()
    {
        parent::initialize();

        $this->setMethod('post');
        $this->addHidden('_trigger', '_trigger');
        $this->getElement('_trigger')->setValue('edit');

        $this->setRendererType('bootstrap5');
        $this->addClass('form-horizontal');
        $this->addClass('row-mb-3');
    }

    public function processRequest()
    {
        try {
            return parent::processRequest();
        } catch (InvalidArgumentException | OfferNotFound $exception) {
            // Container errors extend InvalidArgumentException too, but the admin can't fix those.
            if ($exception instanceof ContainerExceptionInterface) {
                throw $exception;
            }
            $this->addError($exception->getMessage());

            return false;
        }
    }

    public function process()
    {
        $this->initializeIfNotInitialized();
        $this->saveModel();
    }

    public function saveModel()
    {
        $model = $this->getModel();
        $attributes = $this->attributesFromElements();
        $saved = $model->id
            ? $this->updateRecord((int) $model->id, $attributes)
            : $this->createRecord($attributes + ($this->tenant !== null ? ['tenant' => $this->tenant] : []));

        $model->fill($saved->getAttributes());
    }

    /** @return array<string, mixed> */
    abstract protected function attributesFromElements(): array;

    /** @param array<string, mixed> $attributes */
    abstract protected function createRecord(array $attributes): Record;

    /** @param array<string, mixed> $attributes */
    abstract protected function updateRecord(int $id, array $attributes): Record;

    /** @param array<int|string, string> $options */
    protected function addSelectWithOptions(string $name, string $label, bool $required, array $options): static
    {
        $this->addSelect($name, $label, $required);
        $this->getElement($name)->addOptions(array_map(static::escape(...), $options));

        return $this;
    }

    /**
     * Elements hold and print HTML-escaped text: submitted values are escaped by
     * the form library, stored ones are plain and have to be escaped here.
     */
    protected function getDataFromModel()
    {
        parent::getDataFromModel();

        foreach (array_keys($this->getElements()) as $name) {
            $value = $this->getModel()->{$name} ?? null;
            if (is_string($value)) {
                $this->getElement($name)->setValue(static::escape($value));
            }
        }
    }

    protected static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /** The submitted text without the library's escaping, or null when the field was left empty. */
    protected function textValue(string $name): ?string
    {
        $value = html_entity_decode((string) $this->getElement($name)->getValue(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * An empty slug is left out, so it is generated from the name.
     *
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    protected function withSlug(array $attributes): array
    {
        $slug = $this->textValue('slug');

        return $slug === null ? $attributes : $attributes + ['slug' => $slug];
    }
}
