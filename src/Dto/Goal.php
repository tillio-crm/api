<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Cel sprzedażowy albo aktywnościowy (moduł Cele, API >= 2.24.0) - jedna pozycja
 * jak w panelu: definicja celu i właściciele (użytkownicy ALBO działy) z wartościami
 * docelowymi na kolejne okresy i realizacją wyliczaną przez CRM w tle.
 *
 * `id` to najmniejsze id wiersza celu w CRM; `goals()->get()` z id dowolnego
 * właściciela (`owners[].goalId`) oddaje ten sam cel.
 */
final readonly class Goal
{
    /**
     * @param int|null                                          $goalTemplateId  szablon (`goals()->templates()`); null =
     *                                                                           cel z panelu bez szablonu
     * @param string|null                                       $entity          mierzona encja (jak w {@see GoalTemplate})
     * @param 'count'|'sum'|'average'|null                      $measurementType sposób liczenia
     * @param 'week'|'month'|'quarter'|'year'|'custom'|null     $periodType      podział zakresu na okresy
     * @param string|null                                       $startDate       początek całego zakresu (Y-m-d)
     * @param string|null                                       $endDate         koniec całego zakresu (Y-m-d)
     * @param 'user'|'department'|null                          $ownerType       rodzaj właścicieli (w celu zawsze jeden)
     * @param string|null                                       $refreshedAt     ostatnie przeliczenie realizacji; null =
     *                                                                           jeszcze nie przeliczony
     * @param list<GoalOwner>                                   $owners          właściciele w kolejności założenia
     * @param array<string, mixed>                              $raw             pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?int $goalTemplateId,
        public ?string $name,
        public ?string $entity,
        public ?string $measurementType,
        public ?string $periodType,
        public ?string $startDate,
        public ?string $endDate,
        public ?string $ownerType,
        public ?bool $isActive,
        public ?int $creatorUserId,
        public ?string $createdAt,
        public ?string $refreshedAt,
        public array $owners = [],
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        /** @var 'count'|'sum'|'average'|null $measurementType */
        $measurementType = Cast::string($row['measurementType'] ?? null);
        /** @var 'week'|'month'|'quarter'|'year'|'custom'|null $periodType */
        $periodType = Cast::string($row['periodType'] ?? null);
        /** @var 'user'|'department'|null $ownerType */
        $ownerType = Cast::string($row['ownerType'] ?? null);

        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            goalTemplateId: Cast::int($row['goalTemplateId'] ?? null),
            name: Cast::string($row['name'] ?? null),
            entity: Cast::string($row['entity'] ?? null),
            measurementType: $measurementType,
            periodType: $periodType,
            startDate: Cast::string($row['startDate'] ?? null),
            endDate: Cast::string($row['endDate'] ?? null),
            ownerType: $ownerType,
            isActive: Cast::bool($row['isActive'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            refreshedAt: Cast::string($row['refreshedAt'] ?? null),
            owners: array_map(GoalOwner::fromArray(...), Cast::rows($row['owners'] ?? null)),
            raw: $row,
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
