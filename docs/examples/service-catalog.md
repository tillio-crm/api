# Katalog usług

Szablony usług + grupy katalogu (drzewo). Wymaga API >= 2.0.4
(zapis `defaultPayValue` - ta sama nazwa co odczyt).

```php
use TillioCrm\Api\Dto\ServiceCatalogItemInput;
use TillioCrm\Api\Dto\ServiceCatalogGroupInput;

// Pozycje katalogu
$page = $client->serviceCatalog()->list(['limit' => 100]);
foreach ($page as $item) {
    $item->name;
    $item->defaultPayValue;    // string dziesiętny
    $item->groupName;
}

// Pełny przebieg wszystkich stron (generator)
foreach ($client->serviceCatalog()->iterate(['active' => true]) as $item) {
    $item->name;
}

$result = $client->serviceCatalog()->create(new ServiceCatalogItemInput(
    name: 'Abonament serwisowy',
    groupId: 59,
    defaultPayValue: '99.00',
    currency: 'PLN',
    isAgreement: true,
));
$client->serviceCatalog()->update($result->id ?? 0, new ServiceCatalogItemInput(active: false));

// Grupy katalogu (drzewo przez parentId) - zwykła lista ServiceCatalogGroup,
// bez stronicowania i bez filtrów
$groups = $client->serviceCatalog()->groups();
$client->serviceCatalog()->createGroup(new ServiceCatalogGroupInput(name: 'Usługi serwisowe', color: '#4b78c5'));
$client->serviceCatalog()->updateGroup(59, new ServiceCatalogGroupInput(order: 2));
```

## Ustawienia domyślne pozycji katalogu (API >= 2.34.0)

CRM przenosi je na pozycję usługi na szansie (`pipelineItems()->addService()`: okres, czas umowy,
procent) i na usługę kontrahenta (umowa, płatność, termin).

```php
$client->serviceCatalog()->create(new ServiceCatalogItemInput(
    name: 'Standard Konto SIP',
    groupId: 59,
    defaultPayValue: '100.00',
    isAgreement: true,
    defaultTax: '23',
    billingPeriodId: 2,            // dictionaries()->serviceBillingPeriods()
    agreementMonths: 12,
    agreementFixedTerm: true,      // umowa na czas określony
    agreementAutoIndefinite: true, // po okresie przechodzi na czas nieokreślony
    noticePeriodMonths: 1,
    payInAdvance: true,            // płatność z góry: liczy się payDay
    payDay: 10,
    paymentTermId: 2,              // dictionaries()->servicePaymentTerms()
));

foreach ($client->serviceCatalog()->iterate() as $item) {
    $item->billingPeriodId;
    $item->agreementMonths;
}
```
