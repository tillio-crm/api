<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Wpis słownika systemowego (odczyt) - wspólny kształt dla wszystkich prostych
 * słowników (statusy, źródła, typy, priorytety, branże, działy...). Pola spoza
 * danego słownika przychodzą jako null/false i zostają w `$raw`.
 */
final readonly class DictionaryEntry
{
    /**
     * @param array<string, mixed> $raw pełny rekord z API
     * @param bool|null            $isSystem  wpis systemowy CRM (od API 2.23.0; starsza instancja pola
     *                                        nie zwraca - wychodzi null). Systemowych statusów kontrahenta
     *                                        nie da się przemianować ani wyłączyć - PUT ze zmianą `name`
     *                                        albo `active` to 422 `dictionary.systemReadonly`
     * @param string|null          $icon      ikona z zestawu CRM (np. `fal fa-ruler`) - w rodzajach wydarzeń
     *                                        kalendarza (`calendarEventTypes()`, od API 2.24.0)
     * @param array<string, mixed>|null $acl tylko typy notatek: ACL typu `{userIds, departmentIds, groupIds}` (notatka nie ma własnego ACL, ograniczenia niesie jej typ); null = bez ograniczeń
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?bool $active,
        public ?bool $isFinal,
        public ?string $color,
        public ?int $days,
        public ?bool $isDefault,
        public ?bool $isUnique,
        public ?int $order,
        public array $raw = [],
        public ?bool $isSystem = null,
        public ?string $icon = null,
        public ?array $acl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            active: Cast::bool($row['active'] ?? null),
            isFinal: Cast::bool($row['isFinal'] ?? null),
            color: Cast::string($row['color'] ?? null),
            days: Cast::int($row['days'] ?? null),
            isDefault: Cast::bool($row['isDefault'] ?? null),
            isUnique: Cast::bool($row['isUnique'] ?? null),
            order: Cast::int($row['order'] ?? null),
            raw: $row,
            isSystem: Cast::bool($row['isSystem'] ?? null),
            icon: Cast::string($row['icon'] ?? null),
            acl: Cast::mapOrNull($row['acl'] ?? null),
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
