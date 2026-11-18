<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Proces obsługi zgłoszeń do zapisu. Wymagane `name`; etapy można podać od razu
 * (`stages`) albo dokładać później (`Dictionaries::createTicketStage()`).
 */
final readonly class TicketProcessInput implements Arrayable
{
    /**
     * @param array<string, mixed>|null                        $acl    ograniczenie widoczności
     *                                                                 `{userIds?, departmentIds?, groupIds?}`
     *                                                                 (format obiektowy od API 1.28.0);
     *                                                                 puste = bez ograniczeń
     * @param list<ProcessStageInput|array<string, mixed>>|null $stages etapy zakładane razem z procesem
     * @param bool|null $active   PRZESTARZAŁE od API 2.23.0 (działa do 3.0.0) - użyj `isActive`
     * @param bool|null $isActive aktywność (API >= 2.23.0; ta sama nazwa co w odczycie). Na starszej
     *                            instancji podaj `active`. Oba naraz to 422 `body.conflictingFields`
     */
    public function __construct(
        public ?string $name = null,
        public ?int $resolutionTimeMinutes = null,
        public ?int $autoCloseTimeMinutes = null,
        public ?bool $autoTicket = null,
        public ?int $order = null,
        public ?bool $active = null,
        public ?bool $pinProtected = null,
        public ?array $acl = null,
        public ?array $stages = null,
        public ?bool $isActive = null,
    ) {
    }

    public function toArray(): array
    {
        $stages = null;
        if ($this->stages !== null) {
            $stages = array_map(
                static fn (ProcessStageInput|array $stage): array => $stage instanceof ProcessStageInput ? $stage->toArray() : $stage,
                $this->stages,
            );
        }

        return Cast::withoutNulls([
            'name' => $this->name,
            'resolutionTimeMinutes' => $this->resolutionTimeMinutes,
            'autoCloseTimeMinutes' => $this->autoCloseTimeMinutes,
            'autoTicket' => $this->autoTicket,
            'order' => $this->order,
            'active' => $this->active,
            'isActive' => $this->isActive,
            'pinProtected' => $this->pinProtected,
            'acl' => $this->acl,
            'stages' => $stages,
        ]);
    }
}
