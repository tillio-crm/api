<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Produkt dopięty do szansy sprzedaży (odczyt, API >= 2.27.0) - przychodzi
 * w `PipelineItem::$products` przy `include=products`. `quantity` i `price` to
 * STRINGI dziesiętne.
 *
 * Pozycja przeniesiona do zamówienia (`transferred = true`) zostaje na liście
 * i wskazuje zamówienie w `orderId` (`orders()->get($orderId)`). Rabatu ani
 * stawki VAT pozycji CRM nie prowadzi - stawka jest przy produkcie.
 */
final readonly class PipelineItemProduct
{
    /**
     * @param int                  $id          id pozycji produktu na szansie
     * @param int|null             $productId   produkt z katalogu (`products()->get()`)
     * @param string|null          $name        nazwa produktu z katalogu
     * @param string|null          $sku         SKU produktu z katalogu
     * @param int|null             $measureId   jednostka miary (id jak w `products()`)
     * @param string|null          $measure     nazwa jednostki (szt., kg, m2...)
     * @param string|null          $price       cena jednostkowa na szansie
     * @param bool                 $transferred pozycja przeniesiona do zamówienia
     * @param int|null             $orderId     zamówienie z tą pozycją; null, dopóki nie jest przeniesiona
     * @param array<string, mixed> $raw         pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?int $productId,
        public ?string $name,
        public ?string $sku,
        public ?int $measureId,
        public ?string $measure,
        public ?string $quantity,
        public ?string $price,
        public ?string $currency,
        public bool $transferred,
        public ?int $orderId,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            productId: Cast::int($row['productId'] ?? null),
            name: Cast::string($row['name'] ?? null),
            sku: Cast::string($row['sku'] ?? null),
            measureId: Cast::int($row['measureId'] ?? null),
            measure: Cast::string($row['measure'] ?? null),
            quantity: Cast::string($row['quantity'] ?? null),
            price: Cast::string($row['price'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            transferred: Cast::bool($row['transferred'] ?? null) ?? false,
            orderId: Cast::int($row['orderId'] ?? null),
            raw: $row,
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
