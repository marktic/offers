# marktic/offers

Partner offers and benefits for applications built with ByTIC and Nip Framework.
The package does not depend on a particular membership or user model.

## Requirements

- PHP 8.3 or later
- MySQL or MariaDB
- A host application providing authentication, authorization and a redemption subject

## Installation

```bash
composer require marktic/offers
```

Register the package and MediaLibrary service providers with the host application's
provider registry:

```php
use ByTIC\MediaLibrary\MediaLibraryServiceProvider;
use ByTIC\MediaLibraryModule\MediaLibraryModuleServiceProvider;
use Marktic\Offers\OffersServiceProvider;

$providers = [
    OffersServiceProvider::class,
    MediaLibraryServiceProvider::class,
    MediaLibraryModuleServiceProvider::class,
];
```

`config/mkt_offers.php` supplies model and table mappings, the database
connection name (`main` by default), and the migration switch. Publish or merge
this configuration using the host's configuration conventions. The provider
registers package translations and migrations when migrations are enabled.
Run those migrations and MediaLibrary's migrations with the host's Phinx
runner. Configure MediaLibrary's filesystem disk, image driver and host asset
URLs before enabling uploads.

All images are kept in MediaLibrary: offer covers and gallery images in the
`covers` and `images` collections, partner logos in `logos`. Covers and gallery
images must be at least 640 × 360 px and get a `thumb` cropped to that size.
Logos can have any size and shape, whatever minimum the host configures; their
`thumb` fits within 400 × 400 px. Override `registerMediaCollections()` and
`registerMediaConversions()` on the record to change this.

The admin view pages of offers and partners include the upload panels; the edit
pages only have the form. Mount the upload actions with the
`Bundle\Admin\Controllers\Async` traits, in controllers that only signed-in
admins can open. They need the same `getOffersTenantFromRequest()` as the admin
controllers, so that images can't be uploaded to another tenant's records. They
only accept POST requests from the host's own pages; override
`assertMediaRequestProtected()` to check more.

## Host-specific records and repositories

The package's model and repository classes use public traits containing their
behavior. To customize a record or a repository, extend the package class; the
package's actions return and expect its own `Offer` and `Redemption` types. For
example:

```php
namespace App\Offers\Models;

class Offer extends \Marktic\Offers\Offers\Models\Offer
{
}

class Offers extends \Marktic\Offers\Offers\Models\Offers
{
}
```

Map the repository in `config/mkt_offers.php` under `OffersModels::OFFERS`; its
record class is found in the same namespace. Apply the same pattern to
`Category`/`Categories`, `Partner`/`Partners`, and `Redemption`/`Redemptions`.
Repository relations resolve the configured repositories, so map
all customized repositories when customizing related model classes.

## Tenant-scoped catalogs

Partners, categories, and offers support polymorphic ownership using nullable
`tenant_id` and `tenant` columns. Pass a trusted host `Nip\Records\Record` to
the `tenant` attribute when creating these records. Offers can only be created
with a partner and categories owned by the same tenant. List actions accept
the same record as a `tenant` filter, and update/delete/publish/archive actions
accept it as their final argument to scope the target record. Frontend
controller traits also accept the tenant record as their final argument.
Omitting a tenant preserves the package's existing unscoped behavior. Resolve
the tenant server-side; never trust a tenant identifier supplied by a client.

```php
use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Partners\Models\Partner;

$partner = Partner::create([
    'name' => 'SportGuru',
    'tenant' => $tenantRecord,
]);

$offers = (new ListAvailableOffers())->handle([
    'tenant' => $tenantRecord,
]);
```

Records expose `populateFromTenant($tenantRecord)` and a `Tenant` morph
relation. Their repositories also support the `tenant` record filter.

Admin controllers return the owner from `getOffersTenantFromRequest()`. The
admin lists, forms and record access are then limited to that tenant. It returns
`null` by default, which leaves them unscoped, so a host with more than one
tenant must override it:

```php
protected function getOffersTenantFromRequest(): ?Record
{
    return $this->getOrganizer();
}
```

Pass the same record as the last argument of `ClaimOffer::handle()` to refuse
offers of other tenants, and as the `tenant` filter of `ListRedemptions`.

Administrative routes and media upload endpoints must be protected by the
host's authentication, authorization and request-forgery protections. Resolve
the redemption subject on the server, and check eligibility before disclosing
protected codes or accepting a claim.

## Data model

```text
Partner 1 ─── * Offer * ─── * OfferCategory
                    |
                    1
                    |
                    *
                Redemption * ─── 1 host subject
```

The package owns `mkt_offers_partners`, `mkt_offers_offers`,
`mkt_offers_categories`, `mkt_offers_offers_categories`, `mkt_offers_codes`,
and `mkt_offers_redemptions` by default. Table names can be overridden in package
configuration. Offers retain their redemption history: deletion is refused
once any redemption exists, so archive those offers instead.

## Creating catalog records

Partner and category records provide `create()` and `delete()` model methods.
Offer creation and deletion remain actions because they coordinate categories,
tenant ownership, and redemption history. For example:

```php
use Marktic\Offers\Offers\Actions\CreateOffer;
use Marktic\Offers\Offers\Actions\PublishOffer;
use Marktic\Offers\Categories\Models\Category;
use Marktic\Offers\Partners\Models\Partner;

$partner = Partner::create([
    'name' => 'SportGuru',
    'slug' => 'sportguru',
    'status' => 'active',
    'url' => 'https://example.test',
]);
$category = Category::create([
    'name' => 'Equipment',
    'slug' => 'equipment',
]);
$offer = (new CreateOffer())->handle([
    'partner_id' => $partner->id,
    'name' => '15% off running shoes',
    'slug' => 'running-shoes-15',
    'summary' => 'Save on selected running shoes.',
    'type' => 'discount_code',
    'code' => 'SPORTID15',
    'status' => 'draft',
    'category_ids' => [$category->id],
    // Eligibility is deliberately fail-closed: the host defines and verifies this rule.
    'eligibility' => ['rule' => 'community_membership'],
]);

$offer = (new PublishOffer())->handle($offer->id);
```

Supported built-in types are `discount_code`, `unique_code`, `discount_link`, `voucher`,
`free_product`, `free_service`, `special_price`, `membership_card`, and
`exclusive_access`. Register application-specific types during application
boot; an optional callback validates their attributes:

```php
use Marktic\Offers\Offers\Types\OfferType;

OfferType::register('community_benefit', 'Community benefit', static function (array $attributes): void {
    if (empty($attributes['metadata']['benefit_id'])) {
        throw new InvalidArgumentException('A benefit_id is required.');
    }
});
```

Offer states are `draft`, `published`, and `archived`. Type validation runs
when creating/updating and publishing. The offer model provides availability,
validity, limit, type-label and CTA helpers.

## Listing offers

The available-offers action excludes unpublished, scheduled, expired and
inactive-partner offers. It supports partner, category, type, featured, text,
and bounded pagination filters:

```php
use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Offers\Actions\ListFeaturedOffers;

$offers = (new ListAvailableOffers())->handle([
    'category_id' => $categoryId,
    'search' => 'running',
    'page' => 1,
    'per_page' => 24,
]);
$featuredOffers = (new ListFeaturedOffers())->handle(6);
```

Offer and partner models integrate with MediaLibrary. Upload fields should use
the module's media components and the collection names above; render image
conversion `thumb` for offer cards. Configure your application's fallback
image in its views.

## Claim limits

`redemption_limit_per_user` is how many times one subject can claim an offer;
`null` is unlimited. `limit_period` says when the count starts again: `month`,
`year`, or `null` for the lifetime of the offer. Months and years are calendar
periods in the `timezone` of `config/mkt_offers.php`, or PHP's default timezone.
`max_claims` limits the claims of all subjects together.

`GetClaimAllowance` tells how many claims a subject has left and when the count
starts again, to show before claiming. `ClaimOffer` enforces the limit.

A shared `discount_code` can be used again at the partner once it was seen, so
these limits only hold for `unique_code` and `voucher` offers.

## Unique codes

A `unique_code` offer has its own list of codes. Each claim takes the next free
one, and the offer is not listed as available when there are none left.

```php
use Marktic\Offers\Codes\Actions\AddOfferCodes;
use Marktic\Offers\Codes\CodeList;

$result = (new AddOfferCodes())->handle($offer->id, CodeList::fromText($pasted), $tenantRecord);
// or CodeList::fromCsv($fileContents), which reads the first column
$result->added;
$result->skipped; // repeated, or already on the offer
```

`CountOfferCodes` returns the total, claimed and free codes. `RemoveOfferCodes`
only removes free codes. A claimed code has been seen, so its claim can't be
cancelled. Restrict these actions to administrators, and don't show codes to
anyone else.

## Eligibility and redemptions

Implement `EligibilityPolicyInterface` in the host and register it in the
container. Define the `eligibility` rules when publishing. Claiming is denied
unless a configured policy accepts the server-resolved subject. Do not trust
subject IDs or eligibility context from a browser request.

```php
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Redemptions\Eligibility\EligibilityPolicyInterface;
use Marktic\Offers\Redemptions\Actions\ClaimOffer;
use Marktic\Offers\Redemptions\Actions\RedeemOffer;

final class CommunityEligibility implements EligibilityPolicyInterface
{
    public function isEligible(Offer $offer, string $subjectType, string $subjectId, array $context = []): bool
    {
        // Resolve membership from trusted application services, not caller-provided context.
        return app(CommunityMembershipService::class)->isActiveMember($subjectType, $subjectId);
    }
}

$receipt = (new ClaimOffer(eligibilityPolicy: app(EligibilityPolicyInterface::class)))
    ->handle($offerId, $subjectType, $subjectId);
// Show the one-time token/code only to the authenticated subject.
$redemption = (new RedeemOffer())->handle($receipt->token, $subjectType, $subjectId);
```

`CancelRedemption` accepts the claim token and the same server-resolved subject.
The claim/redeem/cancel actions use transactions and lock the offer row while
enforcing limits. A `discount_code` is copied into the claim receipt only after
eligibility passes; a `voucher` receives an individual code. A revealed code
or outbound click is not a confirmed redemption. Only the explicit
`RedeemOffer` action changes the status to redeemed. `ListRedemptions` can
filter redemption history and `GetRedemptionStatistics` returns per-offer
status totals. Treat returned codes and claim tokens as sensitive.

## Bundles and host integration

The package includes shared/Base form and controller helpers, Admin catalog
forms/views, and frontend traits/views for offers, partners, categories, offer
details and subject-scoped benefit history. The host application supplies route
registration, concrete controller classes, authentication/authorization,
current-subject and eligibility-policy bindings, and CSRF handling. Restrict
admin views and redemption actions to authorized callers; package actions are
not a substitute for host access control. The views use the host's
template/view environment and translation service.

The admin pages list, show and edit offers and partners, manage an offer's
images and unique codes, and list the claims. The host's controllers extend its
own models controller, which needs `getRecordPaginator()` from
`bytic/controllers-extra`, and use the traits from `Bundle\Admin\Controllers`.
Besides `getOffersTenantFromRequest()`, a host can fill in:

- `offersClaimants()`: the people who claimed, by redemption id. Each needs
  `getName()` and `getURL()`. Without it the pages show the subject type and id.
- the view `mkt_offers-offers/modules/item/audience`: who can claim, as text.
  By default it only tells whether the offer has rules.
- the offer form. By default it shows the eligibility rules as JSON. For your
  own fields, extend `Bundle\Admin\Forms\Offers\DetailsForm`, override
  `addEligibilityElements()` and `eligibilityRules()`, return the class from
  your controller, and replace the view
  `mkt_offers-offers/modules/form/eligibility`. Override `moreFields()` to hide
  fields that you don't use.

Put a replaced view at the same path in a view folder of the host.

Deleting an offer and adding or removing codes only work with a POST from the
host's own pages, checked by `Utility\SameOriginRequest`. An offer that was
claimed and a partner that has offers can't be deleted.

## Database connection

The models use the host connection named in `database.connection`. Actions read
and save through the models, so they take no connection of their own. To group
several actions, use `OffersModels::offers()->transaction(fn () => ...)`.

## Tests

Install development dependencies and run the focused PHPUnit suite:

```bash
composer install
composer test
```

The suite runs on in-memory SQLite and skips the form tests, which need MySQL.
To run everything on MySQL, create an `offers_test` database (or name another
with `OFFERS_TEST_MYSQL_DATABASE`) on a disposable
local server where `root` has no password. Its tables are dropped:

```bash
OFFERS_TEST_MYSQL_SOCKET=/path/to/mysqld.sock composer test
```

## License

MIT. See [LICENSE](LICENSE).