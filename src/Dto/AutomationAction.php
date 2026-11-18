<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Akcja automatyzacji - ten sam kształt w odczycie (`Automation::$actions`)
 * i w zapisie (`AutomationInput::$actions`), dlatego jedna klasa na obie strony.
 *
 * Na liście automatyzacji (`automations()->list()`) akcja niesie tylko `entity`,
 * `type` i `delayMinutes`; `id`, `templateId` i `values` zwraca `get()` (API >= 2.26.0).
 *
 * `values` to pola akcji (`automations()->fields($entity, $actionEntity)`) z wartością:
 *  - stałą: `'title' => 'Zadzwoń do klienta'`, `'taskStatusId' => 1`,
 *  - `'currentUser'` - osoba, której zapis uruchomił automatyzację (pola użytkownika),
 *  - `['fromTrigger' => 'contractorId']` - wartość z rekordu wyzwalacza,
 *  - przy datach terminem: `['in' => 2, 'unit' => 'day', 'includeFreeDays' => false]`
 *    (`unit`: `day|week|month|year`; opcjonalnie `dayOfMonth`, `weekday`).
 *
 * W zmianie (`automations()->update()`) akcja z `id` zmienia istniejącą - jej
 * `values` zastępują wszystkie wartości akcji (zostają tylko te na polach spoza
 * kontraktu, liczone w `hiddenValuesCount`); akcja bez `id` jest dodawana.
 */
final readonly class AutomationAction implements Arrayable
{
    /**
     * @param string                $entity            `task`, `contractor`, `pipeline`, `contact`, `lead`, `ticket`,
     *                                                 `note`, `notification`; w odczycie null = encja spoza kontraktu
     * @param string                $type              `create`, `update` albo `createFromTemplate` (zadanie z szablonu);
     *                                                 w odczycie bywa też `createFromSalespipeline` z panelu
     * @param array<string, mixed>  $values            pola akcji z wartościami
     * @param int|null              $delayMinutes      opóźnienie tej akcji w minutach (0 = od razu)
     * @param int|null              $templateId        szablon zadania (`tasks()->templates()`) - tylko `createFromTemplate`
     * @param int|null              $id                id akcji - w zmianie wskazuje akcję do zmiany
     * @param int|null              $hiddenValuesCount tylko odczyt: wartości na polach spoza kontraktu
     */
    public function __construct(
        public ?string $entity,
        public string $type,
        public array $values = [],
        public ?int $delayMinutes = null,
        public ?int $templateId = null,
        public ?int $id = null,
        public ?int $hiddenValuesCount = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            entity: Cast::string($row['entity'] ?? null),
            type: Cast::requiredString($row['type'] ?? null),
            values: Cast::map($row['values'] ?? null),
            delayMinutes: Cast::int($row['delayMinutes'] ?? null),
            templateId: Cast::int($row['templateId'] ?? null),
            id: Cast::int($row['id'] ?? null),
            hiddenValuesCount: Cast::int($row['hiddenValuesCount'] ?? null),
        );
    }

    /**
     * Payload zapisu: bez null-i i bez `hiddenValuesCount` (tylko odczyt).
     * Puste `values` nie są wysyłane.
     */
    public function toArray(): array
    {
        return Cast::withoutNulls([
            'id' => $this->id,
            'entity' => $this->entity,
            'type' => $this->type,
            'delayMinutes' => $this->delayMinutes,
            'templateId' => $this->templateId,
            'values' => $this->values === [] ? null : $this->values,
        ]);
    }
}
