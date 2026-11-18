<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Warunek automatyzacji (API >= 2.26.0) - ten sam kształt w odczycie
 * (`Automation::$conditions`) i w zapisie (`AutomationInput::$conditions`),
 * dlatego jedna klasa na obie strony.
 *
 * Działa jak filtr widgetu pulpitu ({@see DashboardWidgetFilter}, bez `locked`):
 * `field` to pole rekordu wyzwalacza (lista: `automations()->fields($entity)`),
 * `condition` jeden z {@see DashboardWidgetFilter::CONDITIONS}, `value` - lista id
 * (przy polach użytkownika także `'currentUser'`), tekst, liczba, okres daty
 * (`today`, `thisMonth`...), zakres `['from' => ..., 'to' => ...]` albo data Y-m-d;
 * przy `isNull`/`isNotNull`/`isTrue`/`isFalse` pomijana.
 */
final readonly class AutomationCondition implements Arrayable
{
    /**
     * @param bool|null $or true = łącznik „lub” z poprzednim warunkiem; brak = „oraz”
     */
    public function __construct(
        public string $field,
        public string $condition,
        public mixed $value = null,
        public ?bool $or = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            field: Cast::requiredString($row['field'] ?? null),
            condition: Cast::requiredString($row['condition'] ?? null),
            value: $row['value'] ?? null,
            or: Cast::bool($row['or'] ?? null),
        );
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'field' => $this->field,
            'condition' => $this->condition,
            'value' => $this->value,
            'or' => $this->or,
        ]);
    }
}
