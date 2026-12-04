<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja paczki `POST /v2/stocks/upsert` (`stocks()->upsert()`, API >= 2.30.0):
 * para magazyn + produkt i DOKŁADNIE JEDNO z dwóch - `quantity` (stan bezwzględny)
 * ALBO `adjustBy` (korekta o wartość, także ujemną). Ilości jako stringi dziesiętne.
 *
 *     new StockUpsertItem(warehouseId: 1, productId: 235, quantity: '120')
 *
 * Przy synchronizacji z ERP wysyłaj `quantity`: powtórzona paczka daje ten sam wynik.
 * `adjustBy` to odczyt sumy i zapis pełnej ilości (nieatomowo), więc korekty tej samej
 * pary w kilku równoległych paczkach mogą się nadpisać.
 */
final readonly class StockUpsertItem implements Arrayable
{
    /**
     * @param int         $warehouseId magazyn (`warehouses()->list()`)
     * @param int         $productId   produkt (`products()->list()`)
     * @param string|null $quantity    docelowy stan bezwzględny, nieujemny (np. "12.500")
     * @param string|null $adjustBy    ALBO korekta względna (np. "-2", "0.5")
     */
    public function __construct(
        public int $warehouseId,
        public int $productId,
        public ?string $quantity = null,
        public ?string $adjustBy = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'warehouseId' => $this->warehouseId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'adjustBy' => $this->adjustBy,
        ]);
    }
}
