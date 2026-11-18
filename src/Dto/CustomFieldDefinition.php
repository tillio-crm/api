<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Definicja pola niestandardowego (odczyt).
 *
 * `key` GENERUJE CRM z etykiety (nie da się go narzucić) - odczytaj go
 * z odpowiedzi po założeniu pola i zapisz po swojej stronie; nim adresuje się
 * wartości (`customField[<key>]`). Definicje adresuje się kluczem `key`, nie `id`.
 */
final readonly class CustomFieldDefinition
{
    /**
     * @param array<string, mixed>       $config     konfiguracja typu (np. opcje select)
     * @param list<array<string, mixed>> $options    opcje pól wyboru
     * @param list<int>                  $assignedTo id podtypów rekordów, w których pole działa (typy
     *                                               notatek, procesy zgłoszeń, lejki...) - tylko encje
     *                                               z przypisaniami pól
     * @param array<string, mixed>       $raw        pełny rekord z API
     * @param array<string, mixed>|null $editableBy kto widzi i edytuje pole `{userIds, departmentIds, groupIds}`; null = wszyscy (symetryczne z `CustomFieldInput::$editableBy`)
     */
    public function __construct(
        public ?string $key,
        public ?string $name,
        public ?string $displayName,
        public ?string $type,
        public ?int $fieldTypeId,
        public ?bool $required,
        public array $config,
        public array $options,
        public array $assignedTo,
        public array $raw = [],
        public ?array $editableBy = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            key: Cast::string($row['key'] ?? null),
            name: Cast::string($row['name'] ?? null),
            displayName: Cast::string($row['displayName'] ?? null),
            type: Cast::string($row['type'] ?? null),
            fieldTypeId: Cast::int($row['fieldTypeId'] ?? null),
            required: Cast::bool($row['required'] ?? null),
            config: Cast::map($row['config'] ?? null),
            options: Cast::rows($row['options'] ?? null),
            assignedTo: Cast::intList($row['assignedTo'] ?? null),
            raw: $row,
            editableBy: Cast::mapOrNull($row['editableBy'] ?? null),
        );
    }

    /**
     * Czy to pole typu URL (link). W odczycie `type` to typ kolumny CRM (`VARCHAR` - ten sam dla
     * URL, e-maila, telefonu i domeny), rodzaj pola rozróżnia `config.validation`.
     */
    public function isLink(): bool
    {
        return ($this->config['validation'] ?? null) === 'url';
    }

    /** Tekst linku pola URL (pusty = CRM pokazuje sam adres); null przy polu innego typu. */
    public function linkAnchor(): ?string
    {
        return $this->isLink() ? (Cast::string($this->config['anchor'] ?? null) ?? '') : null;
    }

    /** Sposób otwarcia linku pola URL (`CustomFieldInput::LINK_*`); null przy polu innego typu. */
    public function linkTarget(): ?string
    {
        return $this->isLink() ? Cast::string($this->config['target'] ?? null) : null;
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
