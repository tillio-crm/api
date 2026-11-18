<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Powód wygranej albo przegranej szansy sprzedaży (`POST /v2/pipeline/status-change-reasons`
 * i `PUT /v2/pipeline/status-change-reasons/{id}`, API >= 2.23.0).
 *
 * Przy założeniu wymagane są `name` i `pipelineStatusId`. Status i lejek ustala
 * się raz - w zmianie (`PUT`) przyjmowane są tylko `name`, `active` i `noteRequired`.
 */
final readonly class StatusChangeReasonInput implements Arrayable
{
    public const STATUS_LOST = 2;
    public const STATUS_WON = 3;

    /**
     * @param int|null  $pipelineStatusId `STATUS_LOST` (2) albo `STATUS_WON` (3); tylko przy założeniu
     * @param int|null  $pipelineFunnelId lejek (`dictionaries()->pipelineFunnels()`); brak = powód wspólny
     *                                    dla wszystkich lejków; tylko przy założeniu
     * @param bool|null $active           brak przy założeniu = `true`
     * @param bool|null $noteRequired     czy przy wyborze powodu trzeba dopisać notatkę (brak przy
     *                                    założeniu = `false`)
     */
    public function __construct(
        public ?string $name = null,
        public ?int $pipelineStatusId = null,
        public ?int $pipelineFunnelId = null,
        public ?bool $active = null,
        public ?bool $noteRequired = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'pipelineStatusId' => $this->pipelineStatusId,
            'pipelineFunnelId' => $this->pipelineFunnelId,
            'active' => $this->active,
            'noteRequired' => $this->noteRequired,
        ]);
    }
}
