<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Forms\Offers;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Offers\Actions\CreateOffer;
use Marktic\Offers\Offers\Actions\UpdateOffer;
use Marktic\Offers\Offers\Types\LimitPeriod;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

/**
 * Hosts replace the raw eligibility rules by overriding addEligibilityElements()
 * and eligibilityRules() in a subclass returned from getModelFormClass(), and
 * the view mkt_offers-offers/modules/form/eligibility.
 */
class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->setAttrib('id', 'mkt-offers-offer-form');
        $this->removeClass('form-horizontal');

        $this->addInput('name', $this->getModelLabel('name'), true);
        $this->addSelectWithOptions('partner_id', $this->getModelLabel('partner_id'), true, $this->partnerOptions());
        $this->addInput('slug', $this->getModelLabel('slug'));
        $this->addInput('summary', $this->getModelLabel('summary'));
        $this->addTextarea('description', $this->getModelLabel('description'));
        $this->addTextarea('terms', $this->getModelLabel('terms'));
        $this->addSelectWithOptions('type', $this->getModelLabel('type'), true, $this->offerTypeOptions());
        $this->addInput('code', $this->getModelLabel('code'));
        $this->addInput('url', $this->getModelLabel('url'));
        $this->addSelectWithOptions('discount_type', $this->getModelLabel('discount_type'), false, [
            '' => '',
            'percentage' => $this->getModelLabel('discount_type.percentage'),
            'fixed' => $this->getModelLabel('discount_type.fixed'),
        ]);
        $this->addInput('discount_value', $this->getModelLabel('discount_value'));
        $this->addInput('currency', $this->getModelLabel('currency'));
        $this->addDateinput('valid_from', $this->getModelLabel('valid_from'));
        $this->addDateinput('valid_until', $this->getModelLabel('valid_until'));
        $this->addNumber('max_claims', $this->getModelLabel('max_claims'));
        $this->addNumber('redemption_limit', $this->getModelLabel('redemption_limit'));
        $this->addNumber('redemption_limit_per_user', $this->getModelLabel('redemption_limit_per_user'));
        $this->addSelectWithOptions('limit_period', $this->getModelLabel('limit_period'), false, [
            '' => $this->getModelLabel('limit_period.lifetime'),
        ] + $this->enumOptions(LimitPeriod::cases(), 'limit_period'));
        $this->addSelectWithOptions('featured', $this->getModelLabel('featured'), false, [
            '0' => $this->getModelLabel('featured.no'),
            '1' => $this->getModelLabel('featured.yes'),
        ]);
        $this->addNumber('position', $this->getModelLabel('position'));
        $this->addEligibilityElements();
        $this->addSelectWithOptions(
            'status',
            $this->getModelLabel('status'),
            true,
            $this->enumOptions(OfferStatus::cases(), 'status'),
        );

        foreach (['max_claims', 'redemption_limit', 'redemption_limit_per_user'] as $name) {
            $this->getElement($name)->setAttrib('min', '1');
        }

        $this->addButton('save', $this->getModelMessage('submit'));
    }

    /**
     * Fields shown together at the end of the form. A host that doesn't use them
     * returns fewer; fields that aren't shown are saved empty.
     *
     * @return list<string>
     */
    public function moreFields(): array
    {
        return ['slug', 'discount_type', 'discount_value', 'currency', 'redemption_limit', 'position'];
    }

    protected function addEligibilityElements(): void
    {
        $this->addTextarea('eligibility', $this->getModelLabel('eligibility'), true);
        $this->getElement('eligibility')->setValue('{}');
    }

    /** @return array<string, mixed> */
    protected function eligibilityRules(): array
    {
        $rules = json_decode((string) $this->textValue('eligibility'), true);
        if (!is_array($rules)) {
            throw new InvalidArgumentException('eligibility must be a JSON object.');
        }

        return $rules;
    }

    protected function attributesFromElements(): array
    {
        $attributes = [];
        foreach (
            [
                'partner_id',
                'name',
                'summary',
                'description',
                'terms',
                'type',
                'code',
                'url',
                'discount_type',
                'discount_value',
                'currency',
                'max_claims',
                'redemption_limit',
                'redemption_limit_per_user',
                'status',
            ] as $field
        ) {
            $attributes[$field] = $this->textValue($field);
        }

        return $this->withSlug($attributes + [
            // Without a limit there is nothing to count per period.
            'limit_period' => $attributes['redemption_limit_per_user'] === null ? null : $this->textValue('limit_period'),
            'valid_from' => $this->dateValue('valid_from', '00:00:00'),
            'valid_until' => $this->dateValue('valid_until', '23:59:59'),
            'featured' => $this->textValue('featured') === '1',
            'position' => $this->textValue('position') ?? 0,
            'eligibility' => $this->eligibilityRules(),
        ]);
    }

    protected function createRecord(array $attributes): Record
    {
        return (new CreateOffer())->handle($attributes);
    }

    protected function updateRecord(int $id, array $attributes): Record
    {
        return (new UpdateOffer())->handle($id, $attributes, $this->tenant);
    }

    protected function getDataFromModel()
    {
        parent::getDataFromModel();

        // Offers store UTC times; the admin picks and sees days in the application's timezone.
        foreach (['valid_from', 'valid_until'] as $field) {
            $value = $this->getModel()->{$field};
            if (is_string($value) && $value !== '') {
                $date = (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone($this->timezone());
                $this->getElement($field)->setValue($date->format('Y-m-d'));
            }
        }
    }

    private function dateValue(string $name, string $time): ?DateTimeImmutable
    {
        $value = $this->textValue($name);
        if ($value === null) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value . ' ' . $time, $this->timezone());
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException($name . ' must be a date.');
        }

        return $date;
    }

    private function timezone(): DateTimeZone
    {
        return new DateTimeZone(date_default_timezone_get());
    }

    protected function partnerOptions(): array
    {
        $query = OffersModels::partners()->newQuery()->orderBy('name');
        // An existing offer keeps its own tenant; a new one takes the tenant resolved by the controller.
        $model = $this->getModel();
        $tenantType = $model->tenant ?? $this->tenant?->getManager()->getMorphName();
        $tenantId = $model->tenant_id ?? $this->tenant?->id;
        if ($tenantType === null || $tenantId === null) {
            $query->where('tenant IS NULL')->where('tenant_id IS NULL');
        } else {
            $query->where('tenant = ?', $tenantType)->where('tenant_id = ?', $tenantId);
        }

        $options = ['' => ''];
        /** @var Partner $partner */
        foreach (OffersModels::partners()->findByQuery($query) as $partner) {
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
        foreach (array_keys(OfferType::all()) as $type) {
            $options[$type] = OfferType::label($type);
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
