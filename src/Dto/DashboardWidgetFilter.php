<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Filtr widgetu pulpitu (API >= 2.25.0) - ten sam kształt w odczycie
 * (`DashboardWidget::$filters`) i w zapisie (`DashboardWidgetInput::$filters`),
 * dlatego jedna klasa na obie strony. Listę z odczytu można odesłać po zmianach.
 *
 * `field` to nazwa pola z listy encji modułu (np. `ownerUserId`, `pipelineStatusId`),
 * pole kontrahenta z prefiksem `contractor.` albo pole niestandardowe
 * `customFields.<klucz>`; pola modułu z typami: `dashboards()->widgetFields()`.
 *
 * `value` zależy od warunku: lista id (`[3]`, `['currentUser']` - osoba oglądająca
 * pulpit), tekst, liczba, data Y-m-d, okres (`today`, `thisWeek`, `thisMonth`,
 * `lastQuarter`, `thisYear`...) albo zakres `['from' => 'Y-m-d', 'to' => 'Y-m-d']`;
 * null przy `isNull`, `isNotNull`, `isTrue`, `isFalse`.
 *
 * W `toArray()` (payload) null-e znikają. Filtr zablokowany w panelu wychodzi
 * z `locked: true` - API go wtedy pomija i zostawia bez zmian. Bez tej flagi
 * zostałby dopisany jako zwykły filtr klienta, obok zablokowanego oryginału
 * (sprawdzone na żywym API 2.26.0).
 */
final readonly class DashboardWidgetFilter implements Arrayable
{
    public const CONDITIONS = [
        'isIn', 'isNotIn', 'isEqual', 'isNotEqual', 'isMoreThan', 'isMoreOrEqualThan',
        'isLessThan', 'isLessOrEqualThan', 'isNull', 'isNotNull', 'isTrue', 'isFalse',
        'contains', 'notContains',
    ];

    /**
     * @param string    $condition jeden z {@see self::CONDITIONS}
     * @param bool|null $or        true = łączony z poprzednimi przez LUB; brak = I
     * @param bool|null $locked    tylko odczyt: filtr zablokowany w panelu
     */
    public function __construct(
        public string $field,
        public string $condition,
        public mixed $value = null,
        public ?bool $or = null,
        public ?bool $locked = null,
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
            locked: Cast::bool($row['locked'] ?? null),
        );
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'field' => $this->field,
            'condition' => $this->condition,
            'value' => $this->value,
            'or' => $this->or,
            'locked' => $this->locked === true ? true : null,
        ]);
    }
}
