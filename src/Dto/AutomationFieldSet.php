<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pola do budowy automatyzacji dla jednej encji wyzwalającej
 * (`automations()->fields()`, API >= 2.26.0).
 */
final readonly class AutomationFieldSet
{
    /**
     * @param list<FilterField>                               $conditionFields pola warunków i źródła `fromTrigger`
     * @param list<array{entity: string, types: list<string>}> $actions         encje akcji dostępne przy tym wyzwalaczu
     *                                                                         z dozwolonymi rodzajami (`create`, `update`...)
     * @param list<FilterField>|null                           $actionFields    pola ustawiane przez akcję - tylko gdy
     *                                                                         podano `$actionEntity` (z `required`
     *                                                                         i `acceptsCurrentUser`)
     * @param array<string, mixed>                             $raw             pełna odpowiedź z API
     */
    public function __construct(
        public ?string $entity,
        public array $conditionFields,
        public array $actions,
        public ?array $actionFields = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $actions = [];
        foreach (Cast::rows($row['actions'] ?? null) as $action) {
            $actions[] = [
                'entity' => Cast::requiredString($action['entity'] ?? null),
                'types' => Cast::stringList($action['types'] ?? null),
            ];
        }

        return new self(
            entity: Cast::string($row['entity'] ?? null),
            conditionFields: array_map(FilterField::fromArray(...), Cast::rows($row['conditionFields'] ?? null)),
            actions: $actions,
            actionFields: is_array($row['actionFields'] ?? null)
                ? array_map(FilterField::fromArray(...), Cast::rows($row['actionFields']))
                : null,
            raw: $row,
        );
    }

    /**
     * Pełna, surowa odpowiedź z API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
