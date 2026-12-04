<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Stock;
use TillioCrm\Api\Dto\StockInput;
use TillioCrm\Api\Dto\StockUpsertItem;
use TillioCrm\Api\Dto\UpsertResult;
use TillioCrm\Api\Page;

/**
 * Stany magazynowe - read-only odzwierciedlenie ilości z magazynu; rekord
 * identyfikuje PARA magazyn/produkt, nie własne id. Bez filtra przyrostowego
 * (`updatedAfter`) - stany czyta się pełnym przebiegiem.
 */
final readonly class Stocks extends Resource
{
    /** Najwięcej par w jednej paczce {@see upsert()} bezpieczne od API 2.30.0; API >= 2.33.0 przyjmuje do 1000. */
    public const int UPSERT_MAX_ITEMS = 500;

    /**
     * `GET /v2/stocks` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `warehouseId`, `productId`, `inStock`,
     * `sort`/`sortDir` (magazyn/produkt/ilość), `page`/`limit`.
     *
     * Od API 2.30.0 `['inStock' => true]` zostawia tylko pary ze stanem większym od zera,
     * a każdy wiersz niesie nazwę i SKU produktu, jego `externalId` i nazwę magazynu
     * ({@see Stock::$productName} i dalsze) - bez dociągania produktów osobno.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Stock>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/stocks', $filters), Stock::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron. BEZ wymuszania `sort=id` - stany nie mają
     * sortowalnego identyfikatora (sortowalne są magazyn/produkt/ilość); stały
     * porządek domyka API po swojej stronie parą kluczy magazyn/produkt.
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Stock>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/stocks', Stock::fromArray(...), $filters, $pageSize, stableSort: null);
    }

    /**
     * `PUT /v2/warehouses/{warehouseId}/stocks/{productId}` - zmiana stanu:
     * absolutna (`quantity`) ALBO względna (`adjustBy`), dokładnie jedno z dwóch.
     * Odpowiedź niesie PEŁNY stan po zapisie (bez koperty `info` - stany nie
     * mają własnego id), dlatego zwracamy {@see Stock}, nie WriteResult.
     *
     * Gdy CRM nie wykona zapisu: 422 `stock.saveFailed` (od API 2.14.0 - wcześniej
     * 200 z POPRZEDNIĄ ilością). `adjustBy` to odczyt sumy i zapis pełnej ilości,
     * więc korekty tej samej pary produkt/magazyn serializuj po swojej stronie.
     *
     *     $stock = $client->stocks()->update(3, 120, new StockInput(adjustBy: '-2'));
     *     $stock->quantity;
     *
     * @param StockInput|array<string, mixed> $input
     */
    public function update(int $warehouseId, int $productId, StockInput|array $input): Stock
    {
        return Stock::fromArray(self::single(
            $this->client->put(sprintf('v2/warehouses/%d/stocks/%d', $warehouseId, $productId), self::payload($input)),
        ));
    }

    /**
     * `POST /v2/stocks/upsert` - wiele stanów jednym żądaniem (API >= 2.30.0), ta sama
     * droga co {@see update()}, tylko w pętli po stronie API. Kluczem jest para
     * magazyn + produkt: brak wpisu = założenie (`created`), wpis jest = zapis (`updated`).
     *
     *     $result = $client->stocks()->upsert([
     *         new StockUpsertItem(warehouseId: 1, productId: 235, quantity: '120'),
     *         new StockUpsertItem(warehouseId: 1, productId: 236, quantity: '0'),
     *     ]);
     *     $result->failed();   // pary, które nie przeszły, z listą errors
     *
     * HTTP jest ZAWSZE 200 przy poprawnej kopercie - wynik per para w {@see UpsertResult}
     * (`created|updated|failed`, w kolejności wejścia; przy sukcesie `quantity` po zapisie).
     * Błąd jednej pary (np. nieistniejący produkt: `product.notFound` na `productId`) nie
     * przerywa paczki. Najwyżej {@see self::UPSERT_MAX_ITEMS} par; większy zbiór dziel
     * `array_chunk()` i scalaj wyniki `merge($next->withIndexOffset($offset))`.
     *
     * @param list<StockUpsertItem|array<string, mixed>> $items
     */
    public function upsert(array $items): UpsertResult
    {
        $rows = [];
        foreach ($items as $item) {
            $rows[] = self::payload($item);
        }

        return UpsertResult::fromResponse($this->client->post('v2/stocks/upsert', ['items' => $rows]));
    }
}
