<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Szablon celu (odczyt, `GET /v2/goal/templates`, API >= 2.24.0) - co mierzy cel
 * założony z tego szablonu: encja, sposób liczenia, pole wartości i pole daty.
 * Filtry szablonu (np. tylko wygrane szanse) CRM kopiuje do celu.
 */
final readonly class GoalTemplate
{
    /**
     * @param string|null                        $entity          mierzona encja: `contractor`, `pipeline` (szanse),
     *                                                            `service`, `note`, `ticket`, `lead`; null = model
     *                                                            spoza kontraktu API
     * @param 'count'|'sum'|'average'|null       $measurementType liczba rekordów, suma albo średnia pola
     * @param string|null                        $valueField      pole sumowane albo uśredniane (nazwa pola API, np.
     *                                                            `amount`); null przy `count` albo gdy pole nie ma
     *                                                            odpowiednika w API
     * @param string|null                        $dateField       pole daty, po którym rekord trafia do okresu
     * @param bool|null                          $isDefault       szablon dostarczony z systemem
     * @param int|null                           $creatorUserId   autor; null przy szablonach systemowych
     * @param array<string, mixed>               $raw             pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $description,
        public ?string $entity,
        public ?string $measurementType,
        public ?string $valueField,
        public ?string $dateField,
        public ?bool $isDefault,
        public ?int $creatorUserId,
        public ?int $goalsCount,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        /** @var 'count'|'sum'|'average'|null $measurementType wartość spoza zbioru traktujemy jak kontraktową */
        $measurementType = Cast::string($row['measurementType'] ?? null);

        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            description: Cast::string($row['description'] ?? null),
            entity: Cast::string($row['entity'] ?? null),
            measurementType: $measurementType,
            valueField: Cast::string($row['valueField'] ?? null),
            dateField: Cast::string($row['dateField'] ?? null),
            isDefault: Cast::bool($row['isDefault'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            goalsCount: Cast::int($row['goalsCount'] ?? null),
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
