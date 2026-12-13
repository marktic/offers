<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Offers;

use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-offer-form');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addInput('description', $this->getModelLabel('description'));
        $this->addSelect('partner_id', $this->getModelLabel('partner_id'), true, $this->partnerOptions());
        $this->addSelect('type', $this->getModelLabel('type'), true, $this->offerTypeOptions());
        $this->addSelect('status', $this->getModelLabel('status'), true, $this->enumOptions(OfferStatus::cases(), 'status'));
        $this->addInput('starts_at', $this->getModelLabel('starts_at'));
        $this->addInput('ends_at', $this->getModelLabel('ends_at'));
        $this->addInput('max_claims', $this->getModelLabel('max_claims'));
        $this->addInput('max_redemptions', $this->getModelLabel('max_redemptions'));
        $this->addInput('redemption_limit_per_user', $this->getModelLabel('redemption_limit_per_user'));
        $this->add('eligibility', $this->getModelLabel('eligibility'), 'textarea', true);
        $this->getElement('eligibility')->setValue('{}');

        $this->addButton('save', $this->getModelMessage('submit'));
    }

    protected function partnerOptions(): array
    {
        $partners = OffersModels::partners()->newQuery()->orderBy('name')->all();
        $options = ['' => ''];

        /** @var Partner $partner */
        foreach ($partners as $partner) {
            $options[(string) $partner->id] = (string) $partner->name;
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    protected function offerTypeOptions(): array
    {
        $options = [];
        foreach (OfferType::all() as $type) {
            $options[$type] = $this->getModelLabel('type.' . $type);
        }

        return $options;
    }

    /**
     * @param array<\BackedEnum> $cases
     * @return array<string, string>
     */
    protected function enumOptions(array $cases, string $field): array
    {
        $options = [];
        foreach ($cases as $case) {
            $options[$case->value] = $this->getModelLabel($field . '.' . $case->value);
        }

        return $options;
    }
}
