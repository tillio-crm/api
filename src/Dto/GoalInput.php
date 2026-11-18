<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Cel do zapisu (`POST /v2/goals` i `PUT /v2/goals/{id}`, API >= 2.24.0).
 *
 * Założenie (`goals()->create()`) wymaga `goalTemplateId`, `name`, `periodType`,
 * `startDate`, `endDate` i `owners`: wszyscy właściciele tego samego rodzaju
 * (wszyscy z `userId` ALBO wszyscy z `departmentId`), każdy z niepustą listą
 * okresów mieszczących się w zakresie celu.
 *
 * Zmiana (`goals()->update()`) przyjmuje tylko `name`, `isActive` i `targets`
 * (id okresu + nowa wartość); zakres dat, okresy, szablon i właściciele są stałe -
 * żeby je zmienić, załóż nowy cel i wyłącz stary (`isActive: false`). Usuwania
 * celów przez API nie ma.
 *
 *     new GoalInput(
 *         goalTemplateId: 1,
 *         name: 'Wartość wygranych szans Q4',
 *         periodType: 'month',
 *         startDate: '2026-10-01',
 *         endDate: '2026-12-31',
 *         owners: [new GoalOwnerInput(userId: 12, targets: [
 *             new GoalTargetInput(startDate: '2026-10-01', endDate: '2026-10-31', value: 50000),
 *         ])],
 *     )
 */
final readonly class GoalInput implements Arrayable
{
    /**
     * @param int|null                                           $goalTemplateId szablon (`goals()->templates()`); tylko
     *                                                                           przy założeniu
     * @param string|null                                        $name           do 255 znaków (znaczniki HTML są usuwane)
     * @param 'week'|'month'|'quarter'|'year'|'custom'|null      $periodType     tylko przy założeniu
     * @param string|null                                        $startDate      Y-m-d; tylko przy założeniu
     * @param string|null                                        $endDate        Y-m-d, nie wcześniej niż `startDate`;
     *                                                                           tylko przy założeniu
     * @param list<GoalOwnerInput|array<string, mixed>>|null     $owners         właściciele z okresami; tylko przy założeniu
     * @param bool|null                                          $isActive       tylko w zmianie; `false` wyłącza cel
     *                                                                           (dla wszystkich właścicieli)
     * @param list<GoalTargetInput|array<string, mixed>>|null    $targets        tylko w zmianie: nowe wartości okresów
     *                                                                           (`id` z `GoalTarget::$id` + `value`);
     *                                                                           okresy pominięte zostają bez zmian
     */
    public function __construct(
        public ?int $goalTemplateId = null,
        public ?string $name = null,
        public ?string $periodType = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?array $owners = null,
        public ?bool $isActive = null,
        public ?array $targets = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'goalTemplateId' => $this->goalTemplateId,
            'name' => $this->name,
            'periodType' => $this->periodType,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'owners' => $this->owners === null ? null : array_map(
                static fn (GoalOwnerInput|array $owner): array => $owner instanceof GoalOwnerInput ? $owner->toArray() : $owner,
                $this->owners,
            ),
            'isActive' => $this->isActive,
            'targets' => $this->targets === null ? null : array_map(
                static fn (GoalTargetInput|array $target): array => $target instanceof GoalTargetInput ? $target->toArray() : $target,
                $this->targets,
            ),
        ]);
    }
}
