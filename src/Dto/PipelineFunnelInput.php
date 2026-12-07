<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Lejek sprzedaży do zapisu. Wymagane `name`; etapy razem z lejkiem (`stages`)
 * albo później (`Dictionaries::createPipelineStage()`).
 */
final readonly class PipelineFunnelInput implements Arrayable
{
    /**
     * @param array<string, mixed>|null                        $acl    ograniczenie widoczności
     *                                                                 `{userIds?, departmentIds?, groupIds?}`;
     *                                                                 puste = bez ograniczeń
     * @param list<ProcessStageInput|array<string, mixed>>|null $stages etapy zakładane razem z lejkiem
     * @param bool|null $active   PRZESTARZAŁE od API 2.23.0 (działa do 3.0.0) - użyj `isActive`
     * @param bool|null $isActive aktywność (API >= 2.23.0; ta sama nazwa co w odczycie). Na starszej
     *                            instancji podaj `active`. Oba naraz to 422 `body.conflictingFields`
     * @param int|null  $defaultCloseDays domyślna liczba dni do planowanej daty zamknięcia nowej szansy
     *                                    w lejku, 0-3650 (API >= 2.34.0; starsze API odrzuci pole)
     */
    public function __construct(
        public ?string $name = null,
        public ?int $order = null,
        public ?bool $requireChangeReason = null,
        public ?bool $automaticAmountUpdate = null,
        public ?bool $active = null,
        public ?array $acl = null,
        public ?array $stages = null,
        public ?bool $isActive = null,
        public ?int $defaultCloseDays = null,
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
            'requireChangeReason' => $this->requireChangeReason,
            'automaticAmountUpdate' => $this->automaticAmountUpdate,
            'active' => $this->active,
            'isActive' => $this->isActive,
            'acl' => $this->acl,
            'stages' => $stages,
            'defaultCloseDays' => $this->defaultCloseDays,
        ]);
    }
}
