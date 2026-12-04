# Produkty

```php
use TillioCrm\Api\Dto\ProductInput;
use TillioCrm\Api\Dto\WriteOptions;

// Odczyt. UWAGA: produkty NIE mają pól niestandardowych w API - kluczem
// integracji jest externalId (a duplicateCheck zna też sku i ean).
$page = $client->products()->list(['name' => 'Licencja', 'limit' => 100]);
foreach ($client->products()->iterate() as $product) {
    $product->sku;
    $product->price;      // string dziesiętny ("499.00") - nie float!
}
$product = $client->products()->get(42);

// Tworzenie z wyszukaniem duplikatu po SKU
$result = $client->products()->create(
    new ProductInput(
        name: 'Licencja PRO',
        sku: 'LIC-PRO',
        externalId: 'ERP-001',
        price: '499.00',
        currency: 'PLN',
        taxRate: '23',
    ),
    new WriteOptions(duplicateCheck: ['sku']),
);

// Aktualizacja
$client->products()->update(42, new ProductInput(price: '549.00'));
```

## Zapis zbiorczy i paczka kluczy (API >= 2.30.0)

```php
use TillioCrm\Api\Dto\ProductInput;
use TillioCrm\Api\Dto\WriteOptions;

// Do 100 produktów: znaleziony po externalId jest aktualizowany (tylko podane pola),
// nieznaleziony zakładany (wymaga name i groupId). requireDuplicateCheck: pozycja
// bez externalId dostaje failed zamiast zakładać duplikat.
$result = $client->products()->upsert(
    [
        new ProductInput(name: 'Taśma pakowa 48 mm', sku: 'TP-48', externalId: 'op1_10023', groupId: 66, price: '12.50'),
        new ProductInput(name: 'Folia stretch', externalId: 'op1_10024', groupId: 66),
    ],
    new WriteOptions(duplicateCheck: ['externalId'], requireDuplicateCheck: true),
);
$result->createdCount();
$result->updatedCount();
$result->forIndex(0)['productId'] ?? null;

// Które z kluczy ERP już są w Tillio - jednym zapytaniem (do 100 wartości)
$page = $client->products()->list(['externalId' => ['op1_10023', 'op1_10024'], 'limit' => 100]);

// Produkty z grupy i wszystkich jej podgrup
$page = $client->products()->list(['groupId' => 66, 'includeSubgroups' => true]);

// Wyczyszczenie ceny - jawny null tylko tablicą (w DTO null = nie wysyłaj)
$client->products()->update(42, ['price' => null]);

// Jednostki miary (measureId produktu i pozycji zamówienia)
$measures = $client->dictionaries()->productMeasures();
```
