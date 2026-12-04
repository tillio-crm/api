<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Order;
use TillioCrm\Api\Dto\OrderInput;
use TillioCrm\Api\Dto\OrderUpsertItem;
use TillioCrm\Api\Dto\UpsertResult;
use TillioCrm\Api\Dto\WriteOptions;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Zamówienia. Tworzenie jest podpięte pod kartotekę
 * (`POST /v2/contractors/{contractorId}/orders`); `update()` zmienia nagłówek
 * i pozycje (pełny stan `products`), `upsert()` robi jedno albo drugie paczką.
 */
final readonly class Orders extends Resource
{
    /** Najwięcej zamówień w jednej paczce {@see upsert()} - limit API. */
    public const int UPSERT_MAX_ITEMS = 50;

    /**
     * `GET /v2/orders` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `contractorId`, `orderStatusId` (statusy:
     * `dictionaries()->orderStatuses()`), `number` (pełny numer dokumentu),
     * `foreignNumber` (numer sekwencyjny - pewny klucz dla ERP), `id`,
     * `updatedAfter`/`updatedBefore`, `createdAfter`/`createdBefore`,
     * `customField[klucz]`, `include`, `sort`/`sortDir`, `page`/`limit`.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Order>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/orders', $filters), Order::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Order>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/orders', Order::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/orders/{id}` - pojedyncze zamówienie z pozycjami (trasa nie
     * przyjmuje parametrów).
     */
    public function get(int $id): Order
    {
        return Order::fromArray(self::single($this->client->get('v2/orders/' . $id)));
    }

    /**
     * `POST /v2/contractors/{contractorId}/orders` - nowe zamówienie dla
     * kartoteki. Wymagana niepusta lista `products`. `customField` (klucz =>
     * wartość, API >= 2.20.0) zapisuje się po rekordzie - błąd pojedynczego pola
     * ląduje w `WriteResult::$warnings`, nie w wyjątku.
     *
     *     $client->orders()->create(42, new OrderInput(
     *         products: [new OrderProductInput(productSku: 'LIC-PRO', quantity: '2')],
     *     ));
     *
     * @param OrderInput|array<string, mixed> $input
     */
    public function create(int $contractorId, OrderInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->post(sprintf('v2/contractors/%d/orders', $contractorId), self::payload($input)),
            'orderId',
        );
    }

    /**
     * `PUT /v2/orders/{id}` - nagłówek częściowo (tylko wysłane pola);
     * `products` = PEŁNY stan pozycji (pozycja z `id` aktualizowana, bez `id`
     * dodawana, nieobecna usuwana), pominięte = pozycje bez zmian. `currency`
     * inna niż obecna wyłącznie razem z `products` z cenami już w nowej walucie
     * (API >= 2.19.0) - sama to 422 `body.fieldNotUpdatable` i nic z tego
     * żądania się nie zapisuje. `customField` (API >= 2.20.0): zapisywane są
     * tylko wysłane klucze.
     *
     * @param OrderInput|array<string, mixed> $input
     */
    public function update(int $id, OrderInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/orders/' . $id, self::payload($input)), 'orderId');
    }

    /**
     * `POST /v2/orders/upsert` - zapis zbiorczy zamówień z pozycjami do
     * {@see self::UPSERT_MAX_ITEMS} na paczkę (API >= 2.30.0), np. import dokumentów z ERP.
     * Dla każdej pozycji API szuka istniejącego zamówienia po kluczach z `duplicateCheck`
     * (domyślnie `['number']`; także `foreignNumber` i `custom:<klucz>` - pole niestandardowe
     * zamówienia typu INT/STR/VARCHAR, np. id dokumentu w ERP):
     * nieznalezione jest zakładane jak w {@see create()} (wymagane `products`), znalezione
     * aktualizowane jak w {@see update()} - `products` to PEŁNY stan pozycji, więc wysyłaj
     * komplet pozycji dokumentu.
     *
     *     $result = $client->orders()->upsert(
     *         [new OrderUpsertItem(950301, new OrderInput(number: 'RO/12/2026', products: [...]))],
     *         new WriteOptions(duplicateCheck: ['number']),
     *     );
     *
     * Bez zgadywania: pozycja bez wartości dla żadnego klucza (`body.duplicateCheckUnusable`),
     * klucz pasujący do kilku zamówień (`order.ambiguousMatch`) albo do zamówienia innego
     * kontrahenta (`order.contractorMismatch`) dostaje `failed`. HTTP jest ZAWSZE 200 przy
     * poprawnej kopercie - wynik per pozycja w {@see UpsertResult} (`created|updated|failed`,
     * `orderId`, `matchedBy`); każde zamówienie zapisuje się osobno.
     *
     * @param list<OrderUpsertItem|array<string, mixed>> $items
     * @param WriteOptions|array<string, mixed>          $options `duplicateCheck`, `requireDuplicateCheck`
     *
     * @throws \TillioCrm\Api\Exception\IncompleteDuplicateCheckException zanim żądanie
     *                                                                    wyjdzie - pozycja z kluczem duplicateCheck bez wartości
     */
    public function upsert(array $items, WriteOptions|array $options = []): UpsertResult
    {
        $opts = self::payload($options);
        $rows = [];
        foreach ($items as $item) {
            $row = self::payload($item);
            self::assertDuplicateCheckUsable($row + $opts);
            $rows[] = $row;
        }

        return UpsertResult::fromResponse($this->client->post('v2/orders/upsert', ['items' => $rows] + $opts));
    }
}
