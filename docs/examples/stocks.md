# Stany magazynowe

Rekord identyfikuje **para magazyn/produkt** - stany nie mają własnego `id`.
To odzwierciedlenie read-only ilości z magazynu, bez filtra przyrostowego
(czyta się pełnym przebiegiem).

```php
use TillioCrm\Api\Dto\StockInput;

// Odczyt
$page = $client->stocks()->list(['warehouseId' => 3]);

// Pełny przebieg - iterate() BEZ wymuszania sort=id (stany nie mają
// sortowalnego identyfikatora; porządek domyka API parą kluczy)
foreach ($client->stocks()->iterate() as $stock) {
    $stock->warehouseId;
    $stock->productId;
    $stock->quantity;      // string dziesiętny ("12.500")
}

// Zmiana stanu: absolutna (quantity) ALBO względna (adjustBy) - dokładnie jedno.
// Odpowiedź niesie pełny stan po zapisie (DTO Stock, nie WriteResult).
$stock = $client->stocks()->update(3, 42, new StockInput(quantity: '100.000'));
$stock = $client->stocks()->update(3, 42, new StockInput(adjustBy: '-2'));
$stock->quantity;      // stan po korekcie
```

## Zapis zbiorczy i opis pary (API >= 2.30.0)

```php
use TillioCrm\Api\Dto\StockUpsertItem;
use TillioCrm\Api\Resources\Stocks;

// Do 500 par jednym żądaniem. quantity = stan bezwzględny, więc powtórzona
// paczka daje ten sam wynik (adjustBy to korekta, nieatomowa).
$result = $client->stocks()->upsert([
    new StockUpsertItem(warehouseId: 1, productId: 235, quantity: '120'),
    new StockUpsertItem(warehouseId: 1, productId: 236, quantity: '0'),
]);
if ($result->hasFailures()) {
    foreach ($result->failed() as $row) {
        $row['index'];     // pozycja w wysłanej paczce
        $row['errors'];    // [{field, code, message}], np. product.notFound na productId
    }
}

// Większy zbiór - porcjami, z jednym wynikiem na końcu
$total = null;
foreach (array_chunk($items, Stocks::UPSERT_MAX_ITEMS) as $n => $chunk) {
    $part = $client->stocks()->upsert($chunk)->withIndexOffset($n * Stocks::UPSERT_MAX_ITEMS);
    $total = $total === null ? $part : $total->merge($part);
}

// Tylko pary na stanie, z nazwą i kluczem ERP produktu - bez dociągania produktów
foreach ($client->stocks()->iterate(['inStock' => true]) as $stock) {
    $stock->productExternalId;   // np. "op1_10023"
    $stock->productName;
    $stock->sku;
    $stock->warehouseName;
}
```
