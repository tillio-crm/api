<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Lead (odczyt). `leadStatusId`/`leadStageId` z procesów leadowych
 * (`GET /v2/lead/statuses`). Pełny payload w `$raw`.
 */
final readonly class Lead
{
    /**
     * @param string|null          $lastName    nazwisko osoby kontaktowej; PRZY ZAPISIE musi przejść
     *                                          walidację CRM: 2-65 znaków - litery, spacje, myślnik,
     *                                          apostrof, kropka, przecinek, a cyfra tylko jako pierwszy
     *                                          znak. Od API 2.12.0 tak samo przy tworzeniu i aktualizacji
     * @param array<string, mixed> $customField wartości pól niestandardowych
     * @param list<string>         $emails      adresy e-mail leada, główny pierwszy; zapis przez
     *                                          `LeadInput::$emails` (od API 2.13.0)
     * @param list<int>            $leadTagIds  tagi leada (słownik `dictionaries()->leadTags()`),
     *                                          priorytet malejąco; zapis przez `LeadInput::$leadTagIds`
     *                                          (od API 2.15.0)
     * @param string|null          $url         adres karty leada w CRM - do powiadomień i linków
     *                                          "otwórz w CRM" (od API 2.17.0, także w `WriteResult::$data`
     *                                          po zapisie). Karta otwiera się jako okno nad listą leadów,
     *                                          stąd kotwica w adresie - nie sklejaj go samodzielnie
     * @param array<string, mixed> $raw         pełny rekord z API
     *
     * Pola od `$lastNoteAt` do `$firstMeetingAt` pochodzą z hurtowni CRM (API >= 2.23.0): data
     * ostatniej notatki oraz ostatniej i pierwszej interakcji (telefon, mail, spotkanie). CRM
     * wylicza je w tle, więc mogą chwilę odstawać od bieżącego stanu; null = brak danych albo
     * starsza instancja.
     * @param int|null $acl ZNACZNIK PRYWATNOŚCI (inny mechanizm niż obiektowy ACL): 0/null = publiczny, >0 = prywatny dla użytkownika o tym id
     */
    public function __construct(
        public int $id,
        public ?string $title,
        public ?string $note,
        public ?int $leadStatusId,
        public ?int $leadStageId,
        public ?int $statusChangeReasonId,
        public ?int $categoryId,
        public ?int $contractorSourceId,
        public ?int $priority,
        public ?int $ownerUserId,
        public ?int $creatorUserId,
        public ?int $contractorId,
        public ?int $contactId,
        public ?int $salesPipelineId,
        public ?string $companyName,
        public ?string $taxId,
        public ?string $regon,
        public ?string $domain,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $position,
        public ?string $phone,
        public ?string $phoneAlternative,
        public ?string $street,
        public ?string $street2,
        public ?string $postCode,
        public ?string $city,
        public ?string $region,
        public ?string $district,
        public ?string $country,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $closedAt,
        public ?string $lastActivityAt,
        public array $customField,
        public array $emails,
        public array $leadTagIds,
        public ?string $url,
        public array $raw = [],
        public ?string $lastNoteAt = null,
        public ?string $lastInteractionAt = null,
        public ?string $lastPhoneAt = null,
        public ?string $lastEmailAt = null,
        public ?string $lastMeetingAt = null,
        public ?string $firstInteractionAt = null,
        public ?string $firstPhoneAt = null,
        public ?string $firstEmailAt = null,
        public ?string $firstMeetingAt = null,
        public ?int $acl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            title: Cast::string($row['title'] ?? null),
            note: Cast::string($row['note'] ?? null),
            leadStatusId: Cast::int($row['leadStatusId'] ?? null),
            leadStageId: Cast::int($row['leadStageId'] ?? null),
            statusChangeReasonId: Cast::int($row['statusChangeReasonId'] ?? null),
            categoryId: Cast::int($row['categoryId'] ?? null),
            contractorSourceId: Cast::int($row['contractorSourceId'] ?? null),
            priority: Cast::int($row['priority'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            contractorId: Cast::int($row['contractorId'] ?? null),
            contactId: Cast::int($row['contactId'] ?? null),
            salesPipelineId: Cast::int($row['salesPipelineId'] ?? null),
            companyName: Cast::string($row['companyName'] ?? null),
            taxId: Cast::string($row['taxId'] ?? null),
            regon: Cast::string($row['regon'] ?? null),
            domain: Cast::string($row['domain'] ?? null),
            firstName: Cast::string($row['firstName'] ?? null),
            lastName: Cast::string($row['lastName'] ?? null),
            position: Cast::string($row['position'] ?? null),
            phone: Cast::string($row['phone'] ?? null),
            phoneAlternative: Cast::string($row['phoneAlternative'] ?? null),
            street: Cast::string($row['street'] ?? null),
            street2: Cast::string($row['street2'] ?? null),
            postCode: Cast::string($row['postCode'] ?? null),
            city: Cast::string($row['city'] ?? null),
            region: Cast::string($row['region'] ?? null),
            district: Cast::string($row['district'] ?? null),
            country: Cast::string($row['country'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            closedAt: Cast::string($row['closedAt'] ?? null),
            lastActivityAt: Cast::string($row['lastActivityAt'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
            emails: Cast::stringList($row['emails'] ?? null),
            leadTagIds: Cast::intList($row['leadTagIds'] ?? null),
            url: Cast::string($row['url'] ?? null),
            raw: $row,
            lastNoteAt: Cast::string($row['lastNoteAt'] ?? null),
            lastInteractionAt: Cast::string($row['lastInteractionAt'] ?? null),
            lastPhoneAt: Cast::string($row['lastPhoneAt'] ?? null),
            lastEmailAt: Cast::string($row['lastEmailAt'] ?? null),
            lastMeetingAt: Cast::string($row['lastMeetingAt'] ?? null),
            firstInteractionAt: Cast::string($row['firstInteractionAt'] ?? null),
            firstPhoneAt: Cast::string($row['firstPhoneAt'] ?? null),
            firstEmailAt: Cast::string($row['firstEmailAt'] ?? null),
            firstMeetingAt: Cast::string($row['firstMeetingAt'] ?? null),
            acl: Cast::int($row['acl'] ?? null),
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
