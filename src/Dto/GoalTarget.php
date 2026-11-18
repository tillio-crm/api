<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Okres celu (odczyt, `GoalOwner::$targets`). Wartości to liczby dziesiętne jako
 * string (2 miejsca po przecinku) - bez utraty precyzji przy kwotach.
 */
final readonly class GoalTarget
{
    /**
     * @param int|null    $id           id okresu - do zmiany wartości w `goals()->update()`
     * @param string|null $value        wartość docelowa
     * @param string|null $currentValue realizacja wyliczona przez CRM; null = jeszcze nie przeliczona
     */
    public function __construct(
        public ?int $id,
        public ?string $startDate,
        public ?string $endDate,
        public ?string $value,
        public ?string $currentValue,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::int($row['id'] ?? null),
            startDate: Cast::string($row['startDate'] ?? null),
            endDate: Cast::string($row['endDate'] ?? null),
            value: Cast::string($row['value'] ?? null),
            currentValue: Cast::string($row['currentValue'] ?? null),
        );
    }
}
