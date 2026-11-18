<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pole do budowy filtra albo warunku: filtry widgetów pulpitu
 * (`dashboards()->widgetFields()`, API >= 2.25.0) oraz warunki i akcje
 * automatyzacji (`automations()->fields()`, API >= 2.26.0).
 *
 * `type` decyduje o dozwolonych warunkach i wartościach:
 *  - `int` - `isIn`/`isNotIn` (lista id, pola użytkownika także `currentUser`)
 *    i porównania liczbowe,
 *  - `decimal` - porównania liczbowe,
 *  - `date`, `datetime` - `isEqual`/`isNotEqual` (okres albo `{from, to}`)
 *    i porównania z datą Y-m-d,
 *  - `string` - `contains`/`notContains`,
 *  - `bool` - `isTrue`/`isFalse`.
 * Na każdym polu działa też `isNull` i `isNotNull`.
 */
final readonly class FilterField
{
    /**
     * @param 'int'|'decimal'|'date'|'datetime'|'string'|'bool'|null $type
     * @param string|null                                             $label              nazwa pola w panelu (tylko automatyzacje)
     * @param bool|null                                               $required           tylko pola akcji automatyzacji:
     *                                                                                    wymagane przy `create`
     * @param bool|null                                               $acceptsCurrentUser tylko pola akcji automatyzacji:
     *                                                                                    przyjmuje `'currentUser'`
     */
    public function __construct(
        public string $field,
        public ?string $type,
        public ?string $label = null,
        public ?bool $required = null,
        public ?bool $acceptsCurrentUser = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        /** @var 'int'|'decimal'|'date'|'datetime'|'string'|'bool'|null $type wartość spoza zbioru traktujemy jak kontraktową */
        $type = Cast::string($row['type'] ?? null);

        return new self(
            field: Cast::requiredString($row['field'] ?? null),
            type: $type,
            label: Cast::string($row['label'] ?? null),
            required: Cast::bool($row['required'] ?? null),
            acceptsCurrentUser: Cast::bool($row['acceptsCurrentUser'] ?? null),
        );
    }
}
