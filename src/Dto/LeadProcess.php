<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Proces leadowy (odczyt) - z zagnieżdżonymi statusami (`type`:
 * `default|qualified|disqualified`). To odpowiedź `GET /v2/lead/statuses`.
 *
 * Od API 2.23.0 zapis przyjmuje tę samą nazwę `isActive` ({@see LeadProcessInput::$isActive});
 * wcześniej tylko `active`, które działa do API 3.0.0 jako przestarzałe. Asymetria,
 * która zostaje: odczyt niesie statusy w polu `statuses`, a zapis w
 * {@see LeadProcessInput} przyjmuje je jako `stages`.
 */
final readonly class LeadProcess
{
    /**
     * @param list<ProcessStage>   $statuses statusy procesu
     * @param array<string, mixed> $raw      pełny rekord z API
     * @param array<string, mixed>|null $acl ograniczenie widoczności procesu `{userIds, departmentIds, groupIds}`; null = bez ograniczeń
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?bool $isActive,
        public array $statuses,
        public array $raw = [],
        public ?array $acl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            isActive: Cast::bool($row['isActive'] ?? null),
            statuses: array_map(ProcessStage::fromArray(...), Cast::rows($row['statuses'] ?? null)),
            raw: $row,
            acl: Cast::mapOrNull($row['acl'] ?? null),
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
