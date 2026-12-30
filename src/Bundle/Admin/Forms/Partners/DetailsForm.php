<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Partners;

use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Partners\Actions\UpdatePartner;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-partner-form');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addInput('slug', $this->getModelLabel('slug'));
        $this->addTextarea('description', $this->getModelLabel('description'));
        $this->addInput('website', $this->getModelLabel('website'));
        $this->addSelectWithOptions('status', $this->getModelLabel('status'), true, [
            'active' => $this->getModelLabel('status.active'),
            'inactive' => $this->getModelLabel('status.inactive'),
        ]);

        $this->addButton('save', $this->getModelMessage('submit'));
    }

    protected function attributesFromElements(): array
    {
        return $this->withSlug([
            'name' => $this->textValue('name'),
            'description' => $this->textValue('description'),
            'website' => $this->textValue('website'),
            'status' => $this->textValue('status') ?? 'active',
        ]);
    }

    protected function createRecord(array $attributes): Record
    {
        return OffersModels::partners()->getModel()::create($attributes);
    }

    protected function updateRecord(int $id, array $attributes): Record
    {
        return (new UpdatePartner())->handle($id, $attributes, $this->tenant);
    }
}
