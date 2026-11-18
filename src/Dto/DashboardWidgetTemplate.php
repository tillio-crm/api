<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Widget z katalogu (odczyt, `GET /v2/dashboard/widget-templates`, API >= 2.25.0) -
 * systemowy (dostarczony z CRM) albo publiczny (udostępniony przez użytkownika).
 * Włączenie (`dashboards()->addWidgets()` z `templateIds`) tworzy na pulpicie
 * własną kopię, którą potem się edytuje.
 */
final readonly class DashboardWidgetTemplate
{
    /**
     * @param bool|null                   $isSystem    true = widget systemowy CRM, false = publiczny użytkownika
     * @param int|null                    $ownerUserId autor widgetu publicznego; null przy systemowych
     * @param list<DashboardWidgetFilter> $filters     filtry, z którymi widget trafia na pulpit
     * @param array<string, mixed>        $raw         pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?string $module,
        public ?string $name,
        public ?string $description,
        public ?string $chartType,
        public ?bool $isSystem,
        public ?int $ownerUserId,
        public array $filters = [],
        public ?int $hiddenFiltersCount = null,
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
            module: Cast::string($row['module'] ?? null),
            name: Cast::string($row['name'] ?? null),
            description: Cast::string($row['description'] ?? null),
            chartType: Cast::string($row['chartType'] ?? null),
            isSystem: Cast::bool($row['isSystem'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            filters: array_map(DashboardWidgetFilter::fromArray(...), Cast::rows($row['filters'] ?? null)),
            hiddenFiltersCount: Cast::int($row['hiddenFiltersCount'] ?? null),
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
