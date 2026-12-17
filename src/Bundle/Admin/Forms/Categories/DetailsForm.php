<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Categories;

use Marktic\Offers\Bundle\Base\Forms\FormModel;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-category-form');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addInput('slug', $this->getModelLabel('slug'), true);
        $this->addInput('description', $this->getModelLabel('description'));

        $this->addButton('save', $this->getModelMessage('submit'));
    }
}
