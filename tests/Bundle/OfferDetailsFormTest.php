<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Bundle;

use Marktic\Offers\Bundle\Admin\Forms\Offers\DetailsForm;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use Marktic\Offers\Utility\OffersModels;
use Nip\Container\Container;
use Nip\Records\Record;
use Symfony\Component\Translation\IdentityTranslator;

/** The form reads partners through the ORM, which only talks to MySQL. */
final class OfferDetailsFormTest extends DatabaseTestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        if (!getenv('OFFERS_TEST_MYSQL_SOCKET')) {
            self::markTestSkipped('Set OFFERS_TEST_MYSQL_SOCKET to run the form tests.');
        }
        parent::setUp();
        Container::getInstance()->set('translator', new IdentityTranslator());
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Bucharest');
    }

    protected function tearDown(): void
    {
        if (isset($this->timezone)) {
            date_default_timezone_set($this->timezone);
        }
        parent::tearDown();
    }

    public function testDropdownsOfferTheTenantsPartnersAndEveryType(): void
    {
        $own = $this->createPartner($this->tenant(1));
        $other = $this->createPartner($this->tenant(2));

        $form = $this->form(OffersModels::offers()->getNew(), $this->tenant(1));

        $form->initializeIfNotInitialized();

        $partners = $form->getElement('partner_id')->getOptions();
        self::assertArrayHasKey($own, $partners);
        self::assertArrayNotHasKey($other, $partners);
        self::assertSame(array_keys(OfferType::all()), array_keys($form->getElement('type')->getOptions()));
    }

    public function testCreatesAndThenUpdatesAnOffer(): void
    {
        $tenant = $this->tenant(1);
        $data = [
            'partner_id' => (string) $this->createPartner($tenant),
            'name' => 'Ten percent off',
            'summary' => 'Reducere în "ianuarie" & februarie',
            'type' => 'discount_code',
            'code' => 'TEN',
            'valid_from' => '2027-01-01',
            'valid_until' => '2027-01-31',
            'redemption_limit_per_user' => '1',
            'limit_period' => 'month',
            'eligibility' => '{"rule":"test"}',
            'status' => 'draft',
        ];
        $offer = OffersModels::offers()->getNew();

        self::assertSame([], $this->submit($this->form($offer, $tenant), $data));

        $row = $this->row((int) $offer->id);
        self::assertSame('host-site', $row['tenant']);
        self::assertSame(1, (int) $row['tenant_id']);
        self::assertSame('ten-percent-off', $row['slug']);
        self::assertNotEmpty($row['uuid']);
        self::assertSame($data['summary'], $row['summary']);
        self::assertSame('month', $row['limit_period']);
        self::assertSame(['rule' => 'test'], json_decode($row['eligibility'], true));
        // The chosen days run from midnight to midnight in Bucharest and are stored in UTC.
        self::assertSame('2026-12-31 22:00:00', $row['valid_from']);
        self::assertSame('2027-01-31 21:59:59', $row['valid_until']);

        $saved = OffersModels::offers()->findOne($offer->id);
        $form = $this->form($saved, $tenant);
        $form->initializeIfNotInitialized();
        self::assertSame(
            'Reducere în &quot;ianuarie&quot; &amp; februarie',
            $form->getElement('summary')->getValue(),
        );
        self::assertSame('2027-01-31', $form->getElement('valid_until')->getValue());

        self::assertSame([], $this->submit($form, ['name' => 'Renamed', 'slug' => 'ten-percent-off'] + $data));
        self::assertSame('Renamed', $this->row((int) $offer->id)['name']);
    }

    public function testInvalidRulesAreShownAsAFormError(): void
    {
        $tenant = $this->tenant(1);
        $errors = $this->submit($this->form(OffersModels::offers()->getNew(), $tenant), [
            'partner_id' => (string) $this->createPartner($tenant),
            'name' => 'Broken',
            'type' => 'discount_code',
            'code' => 'X',
            'eligibility' => 'not json',
            'status' => 'draft',
        ]);

        self::assertNotSame([], $errors);
        self::assertSame(0, (int) $this->database->fetchColumn('SELECT COUNT(*) FROM mkt_offers_offers'));
    }

    private function form(Offer $offer, Record $tenant): DetailsForm
    {
        $form = new DetailsForm();
        $form->setTenant($tenant);
        $form->setModel($offer);

        return $form;
    }

    /**
     * @param array<string, string> $data
     * @return array<mixed>
     */
    private function submit(DetailsForm $form, array $data): array
    {
        $_POST = $data + ['_trigger' => 'edit'];
        try {
            $form->processRequest();
        } finally {
            $_POST = [];
        }

        return $form->getErrors();
    }

    /** @return array<string, mixed> */
    private function row(int $id): array
    {
        return $this->database->fetchOne('SELECT * FROM mkt_offers_offers WHERE id = ?', [$id]);
    }
}
