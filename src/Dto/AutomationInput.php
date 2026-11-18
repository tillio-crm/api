<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Automatyzacja do zapisu (`automations()->create()` i `update()`).
 *
 * Założenie (API >= 2.26.0): wyzwalacz `entity` (`contractor`, `pipeline`,
 * `service`, `contact`, `note`, `project`, `ticket`, `lead`) + `trigger`
 * (`create|update`), warunki i 1-20 akcji. Automatyzacja od razu działa
 * i otwiera się w panelu z opisem kroków.
 *
 * Zmiana: wysyłasz tylko to, co zmieniasz. Samo `isActive` (API >= 2.24.0)
 * włącza albo wyłącza; pozostałe pola od API 2.26.0. `conditions` to nowa lista
 * warunków (warunki na polach spoza kontraktu zostają), `actions` - lista akcji,
 * która ma zostać (z `id` zmiana, bez `id` nowa, akcja spoza listy znika).
 * Encji wyzwalającej nie zmienisz.
 *
 *     new AutomationInput(
 *         name: 'Follow-up po ofercie',
 *         entity: 'pipeline',
 *         trigger: 'update',
 *         conditions: [new AutomationCondition('pipelineStageId', 'isIn', [159])],
 *         actions: [new AutomationAction(entity: 'task', type: 'create', values: [
 *             'title' => 'Zapytać o ofertę',
 *             'ownerUserId' => ['fromTrigger' => 'ownerUserId'],
 *             'pipelineItemId' => ['fromTrigger' => 'id'],
 *             'dueDate' => ['in' => 2, 'unit' => 'day', 'includeFreeDays' => false],
 *         ])],
 *     )
 */
final readonly class AutomationInput implements Arrayable
{
    /**
     * @param string|null                                          $description wyczyszczenie: `['description' => null]`
     * @param string|null                                          $entity      encja wyzwalająca; tylko przy założeniu
     * @param 'create'|'update'|null                               $trigger     po utworzeniu albo po zmianie rekordu
     * @param int|null                                             $delayMinutes ile minut po spełnieniu warunków ruszają
     *                                                                           akcje; wymaga co najmniej jednego warunku
     * @param list<AutomationCondition|array<string, mixed>>|null  $conditions  pełna lista warunków
     * @param list<AutomationAction|array<string, mixed>>|null     $actions     pełna lista akcji
     */
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $entity = null,
        public ?string $trigger = null,
        public ?bool $isActive = null,
        public ?int $delayMinutes = null,
        public ?array $conditions = null,
        public ?array $actions = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'description' => $this->description,
            'entity' => $this->entity,
            'trigger' => $this->trigger,
            'isActive' => $this->isActive,
            'delayMinutes' => $this->delayMinutes,
            'conditions' => $this->conditions === null ? null : array_map(
                static fn (AutomationCondition|array $condition): array => $condition instanceof AutomationCondition ? $condition->toArray() : $condition,
                $this->conditions,
            ),
            'actions' => $this->actions === null ? null : array_map(
                static fn (AutomationAction|array $action): array => $action instanceof AutomationAction ? $action->toArray() : $action,
                $this->actions,
            ),
        ]);
    }
}
