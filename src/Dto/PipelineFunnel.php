<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Lejek sprzedaży (odczyt) - z zagnieżdżonymi etapami (`probability` per etap).
 *
 * Od API 2.23.0 zapis przyjmuje tę samą nazwę `isActive` ({@see PipelineFunnelInput::$isActive});
 * wcześniej tylko `active`, które działa do API 3.0.0 jako przestarzałe.
 */
final readonly class PipelineFunnel
{
    /**
     * @param list<ProcessStage>   $stages etapy lejka
     * @param array<string, mixed> $raw    pełny rekord z API
     * @param bool|null            $requireChangeReason   czy zamknięcie szansy w lejku wymaga powodu
     *                                                    wygranej/przegranej (od API 2.23.0; wcześniej null)
     * @param bool|null            $automaticAmountUpdate czy kwota szansy liczy się z produktów i usług
     *                                                    (od API 2.23.0; wcześniej null)
     * @param array<string, mixed>|null $acl ograniczenie widoczności lejka `{userIds, departmentIds, groupIds}`; null = bez ograniczeń
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?bool $isActive,
        public array $stages,
        public array $raw = [],
        public ?bool $requireChangeReason = null,
        public ?bool $automaticAmountUpdate = null,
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
            stages: array_map(ProcessStage::fromArray(...), Cast::rows($row['stages'] ?? null)),
            raw: $row,
            requireChangeReason: Cast::bool($row['requireChangeReason'] ?? null),
            automaticAmountUpdate: Cast::bool($row['automaticAmountUpdate'] ?? null),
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
