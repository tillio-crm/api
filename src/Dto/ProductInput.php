<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Produkt do zapisu - named arguments, null = nie wysyłaj pola.
 * Przy tworzeniu API wymaga `name` i od API 2.23.0 także `groupId` (grupa
 * produktów z `productGroups()->list()`; brak = 422 `body.required`). Kwoty (`price`, `taxRate`) jako stringi
 * dziesiętne (`"1999.90"`), nie floaty.
 *
 *     new ProductInput(name: 'Licencja PRO', sku: 'LIC-PRO', price: '499.00')
 */
final readonly class ProductInput implements Arrayable
{
    /**
     * @param string|null                $createdAt     data utworzenia przy imporcie historycznym
     * @param int|null                   $creatorUserId tylko przy tworzeniu (import historii)
     * @param array<string, mixed>|null  $customField   pola niestandardowe produktu: klucz => wartość
     *                                                  (klucze z `customFields()->list('product')`), API >= 2.31.0.
     *                                                  Pole musi być przypisane do grupy produktu (inaczej 422
     *                                                  `body.customFieldNotAssigned`); CRM bez pól produktów = 501.
     */
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $sku = null,
        public ?string $ean = null,
        public ?string $externalId = null,
        public ?int $groupId = null,
        public ?int $measureId = null,
        public ?string $price = null,
        public ?string $currency = null,
        public ?string $taxRate = null,
        public ?int $status = null,
        public ?string $createdAt = null,
        public ?int $creatorUserId = null,
        public ?array $customField = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'description' => $this->description,
            'sku' => $this->sku,
            'ean' => $this->ean,
            'externalId' => $this->externalId,
            'groupId' => $this->groupId,
            'measureId' => $this->measureId,
            'price' => $this->price,
            'currency' => $this->currency,
            'taxRate' => $this->taxRate,
            'status' => $this->status,
            'createdAt' => $this->createdAt,
            'creatorUserId' => $this->creatorUserId,
            'customField' => $this->customField,
        ]);
    }
}
