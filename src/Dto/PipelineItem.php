<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Szansa sprzedaży (odczyt) - pozycja w lejku (`pipelineStageId` z lejków
 * `GET /v2/pipeline/funnels`). Kwoty jako stringi dziesiętne. Pełny payload w `$raw`.
 *
 * Inne encje wskazują szansę różnymi nazwami pól: `pipelineId` (Note),
 * `pipelineItemId` (TaskInput), `salesPipelineId` (Lead, GeneratedDocument) -
 * wszystkie znaczą id pozycji lejka.
 *
 * `contractor` przychodzi WYŁĄCZNIE przy `include=contractor` (API >= 2.17.0,
 * `pipelineItems()->list(['include' => 'contractor'])` albo
 * `get($id, include: ['contractor'])`). Bez tego parametru jest tu zawsze `null`,
 * a klucza `contractor` nie ma w `$raw` - po nim odróżnisz "nie pytano" od
 * "kontrahenta już nie ma w CRM" (`array_key_exists('contractor', $item->raw)`).
 *
 * `services` i `products` (API >= 2.27.0) - pozycje dopięte do szansy - przychodzą
 * tak samo wyłącznie na życzenie: `include=services`, `include=products` (łączone
 * z `contractor` po przecinku albo jako lista w `get()`). Bez parametru są `null`;
 * pusta lista = szansa bez pozycji. Liczniki `servicesCount`/`productsCount`
 * pochodzą z hurtowni CRM i mogą odstawać - prawdziwy stan to te listy.
 */
final readonly class PipelineItem
{
    /**
     * @param array<string, mixed> $customField      wartości pól niestandardowych
     * @param list<int>            $contactIds       kontakty przypięte do szansy, w kolejności z panelu;
     *                                               zawsze osoby kontrahenta szansy. Zapis przez
     *                                               `PipelineItemInput::$contactIds` (od API 2.15.0)
     * @param int|null             $pipelineFunnelId lejek szansy (`dictionaries()->pipelineFunnels()`) -
     *                                               wynika z etapu i zmienia się razem z nim
     *                                               (`changeStage()`); tylko odczyt i filtr listy
     *                                               `pipelineFunnelId` (od API 2.17.0)
     * @param string|null          $url              adres karty szansy w CRM - do powiadomień i linków
     *                                               "otwórz w CRM" (od API 2.17.0, także w
     *                                               `WriteResult::$data` po zapisie). Karta otwiera się
     *                                               jako okno nad widokiem lejka, stąd kotwica w adresie
     * @param Contractor|null      $contractor       kontrahent szansy w kształcie z `contractors()->list()`
     *                                               (z `customField`, bez `address`) - tylko przy
     *                                               `include=contractor` (od API 2.17.0), patrz opis klasy
     * @param array<string, mixed> $raw              pełny rekord z API
     *
     * `$lastActivityAt` - ostatnia aktywność na szansie (API >= 2.22.0). Pola od `$lastDoneTaskAt`
     * do `$meetingNotesCount` pochodzą z hurtowni CRM (API >= 2.23.0): zadania (ostatnie wykonane,
     * najbliższe, liczniki), usługi i produkty (liczba i suma - kwoty jako stringi dziesiętne)
     * oraz notatki (ostatnia, liczniki wg rodzaju). CRM wylicza je w tle, więc mogą chwilę
     * odstawać od bieżącego stanu; null = brak danych albo starsza instancja.
     * @param int|null $acl ZNACZNIK PRYWATNOŚCI (inny mechanizm niż obiektowy ACL): 0/null = publiczna, >0 = prywatna dla użytkownika o tym id
     * @param list<PipelineItemService>|null $services usługi dopięte do szansy, także przeniesione do usług
     *                                                 kontrahenta - tylko przy `include=services` (od API 2.27.0)
     * @param list<PipelineItemProduct>|null $products produkty dopięte do szansy, także przeniesione do
     *                                                 zamówienia - tylko przy `include=products` (od API 2.27.0)
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?int $contractorId,
        public ?int $pipelineStageId,
        public ?int $pipelineStatusId,
        public ?int $ownerUserId,
        public ?int $creatorUserId,
        public ?int $closerUserId,
        public ?string $amount,
        public ?string $currency,
        public ?int $probability,
        public ?string $closeDate,
        public ?string $realCloseDate,
        public ?string $lostReason,
        public ?string $note,
        public ?string $externalId,
        public ?int $leadId,
        public ?string $createdAt,
        public ?string $updatedAt,
        public array $customField,
        public array $contactIds,
        public ?int $pipelineFunnelId,
        public ?string $url,
        public ?Contractor $contractor,
        public array $raw = [],
        public ?string $lastActivityAt = null,
        public ?string $lastDoneTaskAt = null,
        public ?string $nextTaskAt = null,
        public ?int $tasksCount = null,
        public ?int $tasksDoneCount = null,
        public ?int $tasksUndoneCount = null,
        public ?int $servicesCount = null,
        public ?string $servicesTotal = null,
        public ?int $productsCount = null,
        public ?string $productsTotal = null,
        public ?string $lastNoteAt = null,
        public ?int $notesCount = null,
        public ?int $phoneNotesCount = null,
        public ?int $emailNotesCount = null,
        public ?int $meetingNotesCount = null,
        public ?int $acl = null,
        public ?array $services = null,
        public ?array $products = null,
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
            contractorId: Cast::int($row['contractorId'] ?? null),
            pipelineStageId: Cast::int($row['pipelineStageId'] ?? null),
            pipelineStatusId: Cast::int($row['pipelineStatusId'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            closerUserId: Cast::int($row['closerUserId'] ?? null),
            amount: Cast::string($row['amount'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            probability: Cast::int($row['probability'] ?? null),
            closeDate: Cast::string($row['closeDate'] ?? null),
            realCloseDate: Cast::string($row['realCloseDate'] ?? null),
            lostReason: Cast::string($row['lostReason'] ?? null),
            note: Cast::string($row['note'] ?? null),
            externalId: Cast::string($row['externalId'] ?? null),
            leadId: Cast::int($row['leadId'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
            contactIds: Cast::intList($row['contactIds'] ?? null),
            pipelineFunnelId: Cast::int($row['pipelineFunnelId'] ?? null),
            url: Cast::string($row['url'] ?? null),
            contractor: is_array($row['contractor'] ?? null) ? Contractor::fromArray(Cast::map($row['contractor'])) : null,
            raw: $row,
            lastActivityAt: Cast::string($row['lastActivityAt'] ?? null),
            lastDoneTaskAt: Cast::string($row['lastDoneTaskAt'] ?? null),
            nextTaskAt: Cast::string($row['nextTaskAt'] ?? null),
            tasksCount: Cast::int($row['tasksCount'] ?? null),
            tasksDoneCount: Cast::int($row['tasksDoneCount'] ?? null),
            tasksUndoneCount: Cast::int($row['tasksUndoneCount'] ?? null),
            servicesCount: Cast::int($row['servicesCount'] ?? null),
            servicesTotal: Cast::string($row['servicesTotal'] ?? null),
            productsCount: Cast::int($row['productsCount'] ?? null),
            productsTotal: Cast::string($row['productsTotal'] ?? null),
            lastNoteAt: Cast::string($row['lastNoteAt'] ?? null),
            notesCount: Cast::int($row['notesCount'] ?? null),
            phoneNotesCount: Cast::int($row['phoneNotesCount'] ?? null),
            emailNotesCount: Cast::int($row['emailNotesCount'] ?? null),
            meetingNotesCount: Cast::int($row['meetingNotesCount'] ?? null),
            acl: Cast::int($row['acl'] ?? null),
            services: is_array($row['services'] ?? null)
                ? array_map(PipelineItemService::fromArray(...), Cast::rows($row['services']))
                : null,
            products: is_array($row['products'] ?? null)
                ? array_map(PipelineItemProduct::fromArray(...), Cast::rows($row['products']))
                : null,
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
