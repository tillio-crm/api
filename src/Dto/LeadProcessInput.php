<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Proces leadowy do zapisu. Wymagane `name`; statusy razem z procesem (`stages`)
 * albo później (`Dictionaries::createLeadStatus()`).
 */
final readonly class LeadProcessInput implements Arrayable
{
    /**
     * @param array<string, mixed>|null                        $acl    ograniczenie widoczności
     *                                                                 `{userIds?, departmentIds?, groupIds?}`;
     *                                                                 puste = bez ograniczeń
     * @param list<ProcessStageInput|array<string, mixed>>|null $stages statusy zakładane razem z procesem
     * @param bool|null $active   PRZESTARZAŁE od API 2.23.0 (działa do 3.0.0) - użyj `isActive`
     * @param bool|null $isActive aktywność (API >= 2.23.0; ta sama nazwa co w odczycie). Na starszej
     *                            instancji podaj `active`. Oba naraz to 422 `body.conflictingFields`
     * @param bool|null $templateStatuses tylko przy zakładaniu (API >= 2.24.0): `false` = proces WYŁĄCZNIE
     *                                    ze statusów z `stages` (wymagane niepuste; zadbaj o statusy końcowe
     *                                    `qualified` i `disqualified`), bez statusów z szablonu CRM.
     *                                    Brak = `true` - statusy z `stages` dochodzą do szablonowych
     */
    public function __construct(
        public ?string $name = null,
        public ?int $order = null,
        public ?bool $active = null,
        public ?array $acl = null,
        public ?array $stages = null,
        public ?bool $isActive = null,
        public ?bool $templateStatuses = null,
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
            'order' => $this->order,
            'active' => $this->active,
            'isActive' => $this->isActive,
            'acl' => $this->acl,
            'stages' => $stages,
            'templateStatuses' => $this->templateStatuses,
        ]);
    }
}
