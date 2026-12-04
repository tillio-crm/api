# Zamówienia

Tworzenie jest podpięte pod kartotekę. `update()` zmienia nagłówek częściowo
(status, daty, notatkę), a `products` w `update()` to PEŁNY stan pozycji
(wymiana); walutę zmienia się tylko razem z pozycjami (API >= 2.19.0). Pola
niestandardowe zamówienia (`customField`) od API 2.20.0 - wcześniej do
wyszukiwania służył tylko `number`.

```php
use TillioCrm\Api\Dto\OrderInput;
use TillioCrm\Api\Dto\OrderProductInput;

// Odczyt
$page = $client->orders()->list(['contractorId' => 12345]);
$order = $client->orders()->get(77);
foreach ($order->products as $line) {
    $line->name;
    $line->quantity;    // stringi dziesiętne
    $line->price;
}

// Tworzenie: pozycja WYMAGA productId albo productSku (produkt musi istnieć
// w katalogu - nieznane SKU to 422); customName tylko nadpisuje nazwę z katalogu
$result = $client->orders()->create(12345, new OrderInput(
    products: [
        new OrderProductInput(productSku: 'LIC-PRO', quantity: '2'),
        new OrderProductInput(productId: 42, customName: 'Licencja PRO - promocja', quantity: '1', price: '399.00'),
    ],
    orderDate: '2026-08-01',
    currency: 'PLN',
));

// Aktualizacja metadanych (bez products - pozycje nietknięte)
$client->orders()->update($result->id ?? 0, new OrderInput(orderStatusId: 2));

// Nadpisanie pozycji i waluty danymi z ERP (API >= 2.19.0): products = PEŁNY
// stan pozycji (z id = aktualizacja, bez id = nowa, nieobecna = usunięta),
// currency tylko razem z products, z cenami już w nowej walucie
$order = $client->orders()->get($result->id ?? 0);
$client->orders()->update($order->id, new OrderInput(
    currency: 'EUR',
    products: [
        new OrderProductInput(productSku: 'LIC-PRO', quantity: '2', price: '59.00', id: $order->products[0]->id),
    ],
));
```

## Zapis zbiorczy (API >= 2.30.0)

```php
use TillioCrm\Api\Dto\OrderInput;
use TillioCrm\Api\Dto\OrderProductInput;
use TillioCrm\Api\Dto\OrderUpsertItem;
use TillioCrm\Api\Dto\WriteOptions;

// Do 50 zamówień. Znalezione po numerze jest aktualizowane jak w update():
// products = PEŁNY stan pozycji, więc wysyłaj komplet pozycji dokumentu z ERP.
$result = $client->orders()->upsert(
    [
        new OrderUpsertItem(950301, new OrderInput(
            number: 'RO/12/2026',
            orderDate: '2026-12-03',
            currency: 'PLN',
            products: [new OrderProductInput(productId: 1963, quantity: '2', price: '12.50', taxRate: '23')],
        )),
    ],
    new WriteOptions(duplicateCheck: ['number']),   // albo ['foreignNumber'], ['custom:order_str_1']
);
foreach ($result->failed() as $row) {
    // order.ambiguousMatch - numer pasuje do kilku zamówień,
    // order.contractorMismatch - zamówienie o tym numerze ma innego kontrahenta
    $row['errors'];
}
```
