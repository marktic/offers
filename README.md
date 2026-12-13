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

Register the package and MediaLibrary service providers with the host:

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

Run the package migrations and MediaLibrary migrations using the host's
configured Phinx migration runner. Configure MediaLibrary's filesystem disk
and image driver as well as the host's assets before enabling media uploads.

Administrative routes and media upload endpoints must be protected by the
host's authentication, authorization and request-forgery protections. Resolve
the redemption subject on the server, and check eligibility before disclosing
protected codes or accepting a claim.

## License

MIT. See [LICENSE](LICENSE).