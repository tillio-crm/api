<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Zadanie do zapisu - named arguments, null = nie wysyłaj pola.
 * Przy tworzeniu API wymaga `title` i niepustej listy `assignedUserIds`.
 */
final readonly class TaskInput implements Arrayable
{
    /**
     * @param int|null                  $priority        0 = standard, 1 = wysoki, 2 = najwyższy; brak = 0.
     *                                                   Inna wartość to 422 przed zapisem (od API 2.15.0)
     * @param list<int>|null            $assignedUserIds wykonawcy - tylko przy tworzeniu
     * @param int|null                  $contactId       osoba kontaktowa powiązana z zadaniem (od API 2.8.0)
     * @param int|null                  $pipelineItemId  szansa sprzedaży (`pipelineItems()`) - musi należeć do
     *                                                   kontrahenta zadania. Bez `contractorId` przy tworzeniu
     *                                                   zadanie dostaje kontrahenta szansy, szansa innego
     *                                                   kontrahenta to 422 (od API 2.13.0; wcześniej CRM po
     *                                                   cichu nadpisywał kontrahenta albo odpinał szansę).
     *                                                   Odpięcie w `update()`: `['pipelineItemId' => null]`
     *                                                   (pusty string nie odpina)
     * @param int|null                  $taskStatusId    tylko przy tworzeniu
     * @param array<string, mixed>|null $customField     tylko przy tworzeniu
     * @param string|null               $createdAt       data utworzenia przy imporcie historycznym
     * @param int|null                  $creatorUserId   tylko przy tworzeniu
     * @param list<int>|null            $taskTagIds      tagi ze słownika `dictionaries()->taskTags()` (od API 2.21.0,
     *                                                   najwyżej 50). W `create()` przypinane razem z zadaniem,
     *                                                   w `update()` to KOMPLETNA lista docelowa - `[]` zdejmuje
     *                                                   wszystkie. Nieznany tag = 422 i nic się nie zapisuje
     * @param int|null                  $projectId       projekt zadania (`projects()`, od API 2.24.0). W `create()`
     *                                                   zakłada zadanie w projekcie - zadanie dostaje kontrahenta
     *                                                   projektu, więc `contractorId` razem z `projectId` to 422.
     *                                                   W `update()` przepina zadanie (z podzadaniami) do innego
     *                                                   projektu; odpięcie: `['projectId' => null]`. Nieistniejący
     *                                                   albo zarchiwizowany projekt = 422
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?int $priority = null,
        public ?int $ownerUserId = null,
        public ?array $assignedUserIds = null,
        public ?int $contractorId = null,
        public ?int $contactId = null,
        public ?int $pipelineItemId = null,
        public ?int $leadId = null,
        public ?string $startDate = null,
        public ?string $dueDate = null,
        public ?int $taskStatusId = null,
        public ?array $customField = null,
        public ?string $createdAt = null,
        public ?int $creatorUserId = null,
        public ?array $taskTagIds = null,
        public ?int $projectId = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'ownerUserId' => $this->ownerUserId,
            'assignedUserIds' => $this->assignedUserIds,
            'contractorId' => $this->contractorId,
            'contactId' => $this->contactId,
            'pipelineItemId' => $this->pipelineItemId,
            'leadId' => $this->leadId,
            'startDate' => $this->startDate,
            'dueDate' => $this->dueDate,
            'taskStatusId' => $this->taskStatusId,
            'taskTagIds' => $this->taskTagIds,
            'projectId' => $this->projectId,
            'customField' => $this->customField,
            'createdAt' => $this->createdAt,
            'creatorUserId' => $this->creatorUserId,
        ]);
    }
}
