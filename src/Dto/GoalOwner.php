<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Właściciel celu (odczyt, `Goal::$owners`): użytkownik albo dział z wartościami
 * docelowymi na okresy. Dokładnie jedno z `userId` / `departmentId` jest ustawione.
 */
final readonly class GoalOwner
{
    /**
     * @param int|null          $goalId  id wiersza celu tego właściciela w CRM
     * @param list<GoalTarget>  $targets okresy z wartością docelową i realizacją
     */
    public function __construct(
        public ?int $goalId,
        public ?int $userId,
        public ?int $departmentId,
        public array $targets = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            goalId: Cast::int($row['goalId'] ?? null),
            userId: Cast::int($row['userId'] ?? null),
            departmentId: Cast::int($row['departmentId'] ?? null),
            targets: array_map(GoalTarget::fromArray(...), Cast::rows($row['targets'] ?? null)),
        );
    }
}
