<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Zmiana widgetu na pulpicie (`dashboards()->updateWidget()`, API >= 2.25.0).
 * Wysyłane są tylko podane pola.
 *
 * `filters` to PEŁNA lista filtrów, które klient może zmieniać - zastępuje
 * dotychczasowe. Filtry zablokowane (`locked`) i niewidoczne dla API
 * (`hiddenFiltersCount`) zostają bez zmian, więc listę z odczytu
 * (`DashboardWidget::$filters`) można odesłać razem z nimi.
 *
 *     new DashboardWidgetInput(name: 'Wygrane - kwartał', filters: [
 *         new DashboardWidgetFilter('pipelineStatusId', 'isIn', [3]),
 *         new DashboardWidgetFilter('realCloseDate', 'isEqual', 'thisQuarter'),
 *         new DashboardWidgetFilter('ownerUserId', 'isIn', ['currentUser']),
 *     ])
 */
final readonly class DashboardWidgetInput implements Arrayable
{
    /**
     * @param string|null                                            $name        do 255 znaków
     * @param string|null                                            $description do 2000 znaków; wyczyszczenie:
     *                                                                            `['description' => null]`
     * @param string|null                                            $chartType   typ dozwolony dla widgetu; zły typ =
     *                                                                            422 z listą dozwolonych
     * @param list<DashboardWidgetFilter|array<string, mixed>>|null  $filters     pełna lista filtrów
     */
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $chartType = null,
        public ?array $filters = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'description' => $this->description,
            'chartType' => $this->chartType,
            'filters' => $this->filters === null ? null : array_map(
                static fn (DashboardWidgetFilter|array $filter): array => $filter instanceof DashboardWidgetFilter ? $filter->toArray() : $filter,
                $this->filters,
            ),
        ]);
    }
}
