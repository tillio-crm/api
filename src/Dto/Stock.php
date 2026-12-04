<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Stan magazynowy (odczyt) - read-only odzwierciedlenie ilości. NIE ma własnego
 * `id`: rekord identyfikuje para magazyn/produkt (dlatego pełne przebiegi stanów
 * NIE wymuszają `sort=id` - patrz `Stocks::iterate()`). `quantity` jako string
 * dziesiętny.
 *
 * Od API 2.30.0 wiersz niesie też opis pary (nazwa i SKU produktu, jego `externalId`,
 * nazwa magazynu), więc integracja nie musi dociągać produktów i magazynów osobnymi
 * żądaniami. Na starszej instancji te pola są null.
 */
final readonly class Stock
{
    /**
     * @param array<string, mixed> $raw               pełny rekord z API
     * @param string|null          $productName       nazwa produktu (od API 2.30.0)
     * @param string|null          $sku               SKU produktu (od API 2.30.0)
     * @param string|null          $productExternalId `externalId` produktu, klucz integracji (od API 2.30.0)
     * @param string|null          $warehouseName     nazwa magazynu (od API 2.30.0)
     */
    public function __construct(
        public int $warehouseId,
        public int $productId,
        public ?string $quantity,
        public array $raw = [],
        public ?string $productName = null,
        public ?string $sku = null,
        public ?string $productExternalId = null,
        public ?string $warehouseName = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            warehouseId: Cast::requiredInt($row['warehouseId'] ?? null),
            productId: Cast::requiredInt($row['productId'] ?? null),
            quantity: Cast::string($row['quantity'] ?? null),
            raw: $row,
            productName: Cast::string($row['productName'] ?? null),
            sku: Cast::string($row['sku'] ?? null),
            productExternalId: Cast::string($row['productExternalId'] ?? null),
            warehouseName: Cast::string($row['warehouseName'] ?? null),
        );
    }

    /**
     * Pełny, surowy rekord z API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
