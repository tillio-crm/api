<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Etap procesu/lejka (odczyt) - wspólny kształt etapów procesów zgłoszeń,
 * lejków sprzedaży i statusów procesów leadowych. `probability` i `requiredFields`
 * tylko w lejkach, `type` (`default|qualified|disqualified`) tylko w procesach leadowych.
 */
final readonly class ProcessStage
{
    /**
     * @param 'default'|'qualified'|'disqualified'|null $type tylko procesy leadowe
     * @param array<string, mixed>                      $raw  pełny rekord z API
     * @param list<string>                              $requiredFields pola szansy i klucze pól niestandardowych
     *                                                                  wymagane przed wejściem na etap (od API 2.24.0;
     *                                                                  starsza instancja i procesy inne niż lejki: `[]`)
     * @param int|null                                  $reminderDays   tylko lejki (od API 2.34.0): po tylu dniach
     *                                                                  szansy w etapie CRM przypomina opiekunowi;
     *                                                                  0 = bez przypomnienia, null = starsze API
     *                                                                  albo proces inny niż lejek
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $color,
        public ?int $order,
        public ?int $probability,
        public ?string $type,
        public array $raw = [],
        public array $requiredFields = [],
        public ?int $reminderDays = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        /** @var 'default'|'qualified'|'disqualified'|null $type wartość spoza zbioru traktujemy jak kontraktową */
        $type = Cast::string($row['type'] ?? null);

        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            color: Cast::string($row['color'] ?? null),
            order: Cast::int($row['order'] ?? null),
            probability: Cast::int($row['probability'] ?? null),
            type: $type,
            raw: $row,
            requiredFields: Cast::stringList($row['requiredFields'] ?? null),
            reminderDays: Cast::int($row['reminderDays'] ?? null),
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
