<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Etap procesu/lejka do zapisu. Wymagane `name`; `probability` i `requiredFields`
 * tylko w lejkach sprzedaży, `type` (`default|qualified|disqualified`) tylko
 * w procesach leadowych.
 */
final readonly class ProcessStageInput implements Arrayable
{
    /**
     * @param int|null                                  $probability    tylko lejki; pominięte przy zakładaniu
     *                                                                  (od API 2.24.0) = wartość rosnąca z pozycją
     *                                                                  etapu, np. 4 etapy: 25, 50, 75, 100
     * @param 'default'|'qualified'|'disqualified'|null $type           tylko procesy leadowe
     * @param list<string>|null                         $requiredFields tylko lejki (od API 2.24.0): KOMPLETNA lista
     *                                                                  pól, które muszą być wypełnione, zanim szansa
     *                                                                  wejdzie na etap - nazwy pól szansy (`amount`,
     *                                                                  `closeDate`...) i klucze pól niestandardowych
     *                                                                  szansy. `[]` zdejmuje wymagania, null = bez zmian
     * @param int|null                                  $reminderDays   tylko lejki (od API 2.34.0): po tylu dniach
     *                                                                  szansy w etapie CRM przypomina opiekunowi,
     *                                                                  0-365; 0 wyłącza przypomnienie
     */
    public function __construct(
        public ?string $name = null,
        public ?string $color = null,
        public ?int $order = null,
        public ?int $probability = null,
        public ?string $type = null,
        public ?array $requiredFields = null,
        public ?int $reminderDays = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'color' => $this->color,
            'order' => $this->order,
            'probability' => $this->probability,
            'type' => $this->type,
            'requiredFields' => $this->requiredFields,
            'reminderDays' => $this->reminderDays,
        ]);
    }
}
