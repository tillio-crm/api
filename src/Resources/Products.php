<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Product;
use TillioCrm\Api\Dto\ProductInput;
use TillioCrm\Api\Dto\UpsertResult;
use TillioCrm\Api\Dto\WriteOptions;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Produkty (katalog). Kluczem integracji jest `externalId`
 * (a `duplicateCheck` zna też `sku` i `ean`).
 */
final readonly class Products extends Resource
{
    /** Najwięcej produktów w jednej paczce {@see upsert()} bezpieczne od API 2.30.0; API >= 2.33.0 przyjmuje do 500. */
    public const int UPSERT_MAX_ITEMS = 100;

    /**
     * `GET /v2/products` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `name`, `sku`, `externalId`, `id`,
     * `description`, `ean`, `groupId` (grupy: `productGroups()->list()`),
     * `measureId`, `currency`, `status`, `updatedAfter`/`updatedBefore`,
     * `customField[klucz]`, `includeSubgroups`, `sort`/`sortDir`, `page`/`limit`.
     *
     * Od API 2.30.0 `['groupId' => 66, 'includeSubgroups' => true]` zwraca produkty z grupy
     * i wszystkich jej podgrup (bez `groupId` to 400). Od API 2.30.0 filtry dokładne po tekście
     * (`sku`, `externalId`, `ean`) przyjmują też listę do 100 wartości - paczkę kluczy z ERP
     * sprawdzasz jednym zapytaniem: `['externalId' => ['op1_10023', 'op1_10024']]`
     * (patrz {@see \TillioCrm\Api\QueryBuilder}).
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Product>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/products', $filters), Product::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Product>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/products', Product::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/products/{id}` - pojedynczy produkt (trasa nie przyjmuje parametrów).
     */
    public function get(int $id): Product
    {
        return Product::fromArray(self::single($this->client->get('v2/products/' . $id)));
    }

    /**
     * `POST /v2/products` - założenie produktu (201) albo duplikat (200).
     * Wymagane `name`; `duplicateCheck` przyjmuje m.in. `externalId`, `sku`, `ean`.
     *
     * @param ProductInput|array<string, mixed> $input
     * @param WriteOptions|array<string, mixed> $options
     *
     * @throws \TillioCrm\Api\Exception\IncompleteDuplicateCheckException zanim żądanie
     *                                                                    wyjdzie - pole z duplicateCheck bez wartości w payloadzie
     */
    public function create(ProductInput|array $input, WriteOptions|array $options = []): WriteResult
    {
        $payload = self::payload($input) + self::payload($options);
        self::assertDuplicateCheckUsable($payload);

        return WriteResult::fromResponse($this->client->post('v2/products', $payload), 'productId');
    }

    /**
     * `PUT /v2/products/{id}` - aktualizacja pól podanych w input.
     *
     * Wyczyszczenie ceny (API >= 2.30.0) wymaga jawnego nulla, więc tablicy zamiast DTO:
     * `update($id, ['price' => null])` - w `ProductInput` null znaczy "nie wysyłaj pola".
     *
     * @param ProductInput|array<string, mixed> $input
     */
    public function update(int $id, ProductInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/products/' . $id, self::payload($input)), 'productId');
    }

    /**
     * `POST /v2/products/upsert` - paczka "utwórz albo zaktualizuj" do
     * {@see self::UPSERT_MAX_ITEMS} produktów (API >= 2.30.0). Dla każdej pozycji API
     * szuka istniejącego produktu po polach z `duplicateCheck` (domyślnie `externalId`,
     * potem `sku`, potem `ean`): nieznaleziony jest zakładany jak w {@see create()}
     * (wymagane `name` i `groupId`), znaleziony aktualizowany polami pozycji jak w
     * {@see update()} (pola nieobecne zostają bez zmian, `matchedBy` mówi, po czym trafiło).
     *
     *     $result = $client->products()->upsert(
     *         [new ProductInput(externalId: 'op1_10023', name: 'Taśma pakowa 48 mm', groupId: 66, price: '12.50')],
     *         new WriteOptions(duplicateCheck: ['externalId'], requireDuplicateCheck: true),
     *     );
     *
     * Do synchronizacji z ERP: `duplicateCheck: ['externalId']` i `requireDuplicateCheck: true`
     * - powtórzona paczka trafia zawsze w te same rekordy. HTTP jest ZAWSZE 200 przy poprawnej
     * kopercie - wynik per pozycja w {@see UpsertResult} (`created|updated|failed`, `productId`);
     * sprawdzaj `hasFailures()`. `allowDuplicates` nie ma tu zastosowania (422 dla całej paczki).
     * Pozycje z tym samym kluczem w jednej paczce dają `created`, a potem `updated`.
     *
     * @param list<ProductInput|array<string, mixed>> $items
     * @param WriteOptions|array<string, mixed>       $options `duplicateCheck`, `requireDuplicateCheck`
     *
     * @throws \TillioCrm\Api\Exception\IncompleteDuplicateCheckException zanim żądanie
     *                                                                    wyjdzie - pozycja z polem duplicateCheck bez wartości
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

        return UpsertResult::fromResponse($this->client->post('v2/products/upsert', ['items' => $rows] + $opts));
    }
}
