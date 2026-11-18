<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Automatyzacja CRM (API >= 2.24.0) - reguła „gdy rekord encji powstanie albo się
 * zmieni i spełni warunki, wykonaj akcje”.
 *
 * Lista (`automations()->list()`) pokazuje, co i kiedy się uruchomi; warunki
 * (`$conditions`) i wartości akcji (`AutomationAction::$values`) zwraca dopiero
 * `get()` i odpowiedzi zapisu (API >= 2.26.0). Warunki i wartości na polach spoza
 * kontraktu API nie wychodzą - liczą je `$hiddenConditionsCount` i
 * `AutomationAction::$hiddenValuesCount`, a zapis zostawia je bez zmian.
 */
final readonly class Automation
{
    /**
     * @param string|null               $entity                encja wyzwalająca: `contractor`, `contact`, `pipeline`,
     *                                                         `lead`, `task`, `project`, `ticket`, `service`, `note`,
     *                                                         `mail`, `notification`, `order`; null = spoza kontraktu
     * @param 'create'|'update'|null    $trigger               po utworzeniu albo po zmianie rekordu
     * @param int|null                  $delayMinutes          ile minut po spełnieniu warunków CRM czeka z akcjami
     * @param list<AutomationAction>    $actions               akcje w kolejności z panelu
     * @param list<AutomationCondition> $conditions            tylko `get()` i zapis (API >= 2.26.0); na liście `[]`
     * @param int|null                  $hiddenConditionsCount tylko `get()` i zapis: warunki spoza kontraktu
     * @param array<string, mixed>      $raw                   pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $description,
        public ?string $entity,
        public ?string $trigger,
        public ?bool $isActive,
        public ?int $creatorUserId,
        public ?string $createdAt,
        public ?int $delayMinutes,
        public array $actions = [],
        public array $conditions = [],
        public ?int $hiddenConditionsCount = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        /** @var 'create'|'update'|null $trigger wartość spoza zbioru traktujemy jak kontraktową */
        $trigger = Cast::string($row['trigger'] ?? null);

        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            description: Cast::string($row['description'] ?? null),
            entity: Cast::string($row['entity'] ?? null),
            trigger: $trigger,
            isActive: Cast::bool($row['isActive'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            delayMinutes: Cast::int($row['delayMinutes'] ?? null),
            actions: array_map(AutomationAction::fromArray(...), Cast::rows($row['actions'] ?? null)),
            conditions: array_map(AutomationCondition::fromArray(...), Cast::rows($row['conditions'] ?? null)),
            hiddenConditionsCount: Cast::int($row['hiddenConditionsCount'] ?? null),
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
