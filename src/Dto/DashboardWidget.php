<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Widget na pulpicie (odczyt, `Dashboard::$widgets`, API >= 2.25.0) - własna kopia
 * widgetu z katalogu, którą można edytować (`dashboards()->updateWidget()`).
 */
final readonly class DashboardWidget
{
    /**
     * @param int|null                    $templateId             widget katalogu, z którego powstał; null = założony
     *                                                            w panelu od zera albo źródło usunięte
     * @param string|null                 $module                 moduł danych: `pipeline`, `contractor`, `contact`,
     *                                                            `service`, `order`, `note`, `lead`, `project`, `task`,
     *                                                            `ticket`
     * @param string|null                 $chartType              `bar`, `column`, `pie`, `result`, `table` i typy
     *                                                            właściwe modułowi
     * @param list<DashboardWidgetFilter> $filters                filtry w nazwach pól API
     * @param int|null                    $hiddenFiltersCount     filtry na polach spoza kontraktu - działają i zostają
     *                                                            przy zapisie, ale API ich nie pokazuje
     * @param list<int>                   $sharedWithDashboardIds inne pulpity z TYM SAMYM widgetem - zmiana jest
     *                                                            widoczna także tam
     * @param array<string, mixed>        $raw                    pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?int $templateId,
        public ?string $module,
        public ?string $name,
        public ?string $description,
        public ?string $chartType,
        public array $filters,
        public ?int $hiddenFiltersCount,
        public ?int $ownerUserId,
        public array $sharedWithDashboardIds = [],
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
            templateId: Cast::int($row['templateId'] ?? null),
            module: Cast::string($row['module'] ?? null),
            name: Cast::string($row['name'] ?? null),
            description: Cast::string($row['description'] ?? null),
            chartType: Cast::string($row['chartType'] ?? null),
            filters: array_map(DashboardWidgetFilter::fromArray(...), Cast::rows($row['filters'] ?? null)),
            hiddenFiltersCount: Cast::int($row['hiddenFiltersCount'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            sharedWithDashboardIds: Cast::intList($row['sharedWithDashboardIds'] ?? null),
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
