<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Właściciel celu przy zakładaniu ({@see GoalInput::$owners}): DOKŁADNIE jedno
 * z `userId` / `departmentId` i niepusta lista okresów.
 */
final readonly class GoalOwnerInput implements Arrayable
{
    /**
     * @param int|null                                       $userId       użytkownik (`users()`)
     * @param int|null                                       $departmentId dział (`dictionaries()->userDepartments()`)
     * @param list<GoalTargetInput|array<string, mixed>>     $targets      okresy z `startDate`, `endDate` i `value`
     */
    public function __construct(
        public ?int $userId = null,
        public ?int $departmentId = null,
        public array $targets = [],
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'userId' => $this->userId,
            'departmentId' => $this->departmentId,
            'targets' => array_map(
                static fn (GoalTargetInput|array $target): array => $target instanceof GoalTargetInput ? $target->toArray() : $target,
                $this->targets,
            ),
        ]);
    }
}
