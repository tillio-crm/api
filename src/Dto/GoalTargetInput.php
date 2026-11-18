<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Okres celu do zapisu. Przy zakładaniu ({@see GoalOwnerInput::$targets}):
 * `startDate`, `endDate` i `value`. W zmianie ({@see GoalInput::$targets}):
 * `id` okresu (`GoalTarget::$id`) i nowa `value`.
 *
 * `value` to liczba >= 0 z najwyżej 2 miejscami po przecinku: przy szablonie
 * `count` liczba rekordów, przy `sum`/`average` wartość pola (np. kwota szansy).
 */
final readonly class GoalTargetInput implements Arrayable
{
    public function __construct(
        public int|float|null $value = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?int $id = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'id' => $this->id,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'value' => $this->value,
        ]);
    }
}
