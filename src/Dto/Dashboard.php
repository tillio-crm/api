<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pulpit (dashboard) - widok z widgetami i przypiętymi celami (API >= 2.25.0).
 *
 * Lista (`dashboards()->list()`) NIE niesie widgetów ani celów - `$widgets`
 * i `$goalIds` są wtedy puste, a liczniki `widgetsCount`/`goalsCount` pokazują,
 * ile ich jest. Komplet zwraca `dashboards()->get()` i każdy zapis.
 */
final readonly class Dashboard
{
    /**
     * @param int|null              $ownerUserId       właściciel - pulpit niepubliczny widzi tylko on
     * @param bool|null             $isPublic          pulpit widzą wszyscy użytkownicy
     * @param list<int>             $defaultForUserIds użytkownicy, którym pulpit otwiera się jako domyślny
     * @param int|null              $goalsCount        cele przypięte do pulpitu
     * @param list<DashboardWidget> $widgets           tylko w `get()` i odpowiedziach zapisu
     * @param list<int>             $goalIds           cele (`goals()`); tylko w `get()` i odpowiedziach zapisu
     * @param array<string, mixed>  $raw               pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?int $ownerUserId,
        public ?bool $isPublic,
        public ?bool $isArchived,
        public ?string $createdAt,
        public array $defaultForUserIds,
        public ?int $widgetsCount,
        public ?int $goalsCount,
        public array $widgets = [],
        public array $goalIds = [],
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
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            isPublic: Cast::bool($row['isPublic'] ?? null),
            isArchived: Cast::bool($row['isArchived'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            defaultForUserIds: Cast::intList($row['defaultForUserIds'] ?? null),
            widgetsCount: Cast::int($row['widgetsCount'] ?? null),
            goalsCount: Cast::int($row['goalsCount'] ?? null),
            widgets: array_map(DashboardWidget::fromArray(...), Cast::rows($row['widgets'] ?? null)),
            goalIds: Cast::intList($row['goalIds'] ?? null),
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
