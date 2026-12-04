<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Produkt (odczyt). `price`/`taxRate` to STRINGI dziesiętne - patrz {@see Cast}.
 * Pola niestandardowe produktu (`customField`, definicje w `customFields()->list('product')`)
 * są od API 2.31.0 i tylko na wersji CRM, która je ma; na starszej `customField` jest pustą
 * mapą. Kluczem integracji jest `externalId`.
 */
final readonly class Product
{
    /**
     * @param array<string, mixed> $customField wartości pól niestandardowych (puste na CRM bez pól produktów)
     * @param array<string, mixed> $raw         pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $description,
        public ?string $sku,
        public ?string $ean,
        public ?string $externalId,
        public ?int $groupId,
        public ?string $groupName,
        public ?int $measureId,
        public ?string $measure,
        public ?string $price,
        public ?string $currency,
        public ?string $taxRate,
        public ?int $status,
        public ?string $createdAt,
        public ?string $updatedAt,
        public array $customField,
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
            name: Cast::string($row['name'] ?? null),
            description: Cast::string($row['description'] ?? null),
            sku: Cast::string($row['sku'] ?? null),
            ean: Cast::string($row['ean'] ?? null),
            externalId: Cast::string($row['externalId'] ?? null),
            groupId: Cast::int($row['groupId'] ?? null),
            groupName: Cast::string($row['groupName'] ?? null),
            measureId: Cast::int($row['measureId'] ?? null),
            measure: Cast::string($row['measure'] ?? null),
            price: Cast::string($row['price'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            taxRate: Cast::string($row['taxRate'] ?? null),
            status: Cast::int($row['status'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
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
