<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Partners;

use Marktic\Offers\Bundle\Base\Forms\FormModel;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-partner-form');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addInput('slug', $this->getModelLabel('slug'), true);
        $this->addInput('description', $this->getModelLabel('description'));
        $this->addInput('website', $this->getModelLabel('website'));
        $this->addSelect('status', $this->getModelLabel('status'), true, [
            'active' => $this->getModelLabel('status.active'),
            'inactive' => $this->getModelLabel('status.inactive'),
        ]);

        $this->addButton('save', $this->getModelMessage('submit'));
    }
}
