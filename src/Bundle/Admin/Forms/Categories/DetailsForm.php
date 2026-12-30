<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Categories;

use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Categories\Actions\UpdateCategory;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-category-form');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addInput('slug', $this->getModelLabel('slug'));
        $this->addTextarea('description', $this->getModelLabel('description'));

        $this->addButton('save', $this->getModelMessage('submit'));
    }

    protected function attributesFromElements(): array
    {
        return $this->withSlug([
            'name' => $this->textValue('name'),
            'description' => $this->textValue('description'),
        ]);
    }

    protected function createRecord(array $attributes): Record
    {
        return OffersModels::categories()->getModel()::create($attributes);
    }

    protected function updateRecord(int $id, array $attributes): Record
    {
        return (new UpdateCategory())->handle($id, $attributes, $this->tenant);
    }
}
