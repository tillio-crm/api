<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Osoba kontaktowa (odczyt). `contractorIds` to WSZYSTKIE kartoteki, do których
 * osoba jest przypięta (`contractorId` - główna). Pełny payload w `$raw`.
 */
final readonly class Contact
{
    /**
     * @param string|null          $lastName      nazwisko; PRZY ZAPISIE musi przejść walidację CRM:
     *                                            2-65 znaków - litery, spacje, myślnik, apostrof,
     *                                            kropka, przecinek, a cyfra tylko jako pierwszy znak.
     *                                            Od API 2.12.0 ta sama reguła obowiązuje przy tworzeniu
     *                                            i aktualizacji (wcześniej POST przepuszczał wartości,
     *                                            których PUT już nie przyjmował)
     * @param list<int>            $contractorIds kartoteki, do których osoba jest przypięta
     * @param string|null          $url           adres karty kontaktu w CRM - do powiadomień i linków
     *                                            "otwórz w CRM" (od API 2.12.0). Kontakt otwiera się
     *                                            jako okno nad kartoteką firmy głównej, więc kontakt
     *                                            bez powiązanej firmy ma tu `null`
     * @param array<string, mixed> $customField   wartości pól niestandardowych
     * @param array<string, mixed> $raw           pełny rekord z API
     *
     * Pola od `$lastInteractionAt` do `$activeOpportunitiesCount` pochodzą z hurtowni CRM
     * (API >= 2.23.0): ostatnia interakcja, ostatni mail (wysłany i odebrany), ostatnie spotkanie
     * i liczniki powiązanych kontrahentów i szans. CRM wylicza je w tle, więc mogą chwilę
     * odstawać od bieżącego stanu; null = brak danych albo starsza instancja.
     * @param int|null $acl ZNACZNIK PRYWATNOŚCI (inny mechanizm niż obiektowy ACL): null = publiczny, 0 = dostęp wyłącznie przez powiązanych kontrahentów, >0 = prywatny dla użytkownika o tym id
     */
    public function __construct(
        public int $id,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $name,
        public ?string $position,
        public ?string $email,
        public ?string $phone,
        public ?string $phoneAlternative,
        public ?string $note,
        public ?int $contactStatusId,
        public ?int $ownerUserId,
        public ?string $externalId,
        public ?int $contractorId,
        public array $contractorIds,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $lastActivityAt,
        public ?string $url,
        public array $customField,
        public array $raw = [],
        public ?string $lastInteractionAt = null,
        public ?string $lastEmailAt = null,
        public ?string $lastOutgoingEmailAt = null,
        public ?string $lastIncomingEmailAt = null,
        public ?string $lastMeetingAt = null,
        public ?int $contractorsCount = null,
        public ?int $opportunitiesCount = null,
        public ?int $activeOpportunitiesCount = null,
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
            firstName: Cast::string($row['firstName'] ?? null),
            lastName: Cast::string($row['lastName'] ?? null),
            name: Cast::string($row['name'] ?? null),
            position: Cast::string($row['position'] ?? null),
            email: Cast::string($row['email'] ?? null),
            phone: Cast::string($row['phone'] ?? null),
            phoneAlternative: Cast::string($row['phoneAlternative'] ?? null),
            note: Cast::string($row['note'] ?? null),
            contactStatusId: Cast::int($row['contactStatusId'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            externalId: Cast::string($row['externalId'] ?? null),
            contractorId: Cast::int($row['contractorId'] ?? null),
            contractorIds: Cast::intList($row['contractorIds'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            lastActivityAt: Cast::string($row['lastActivityAt'] ?? null),
            url: Cast::string($row['url'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
            raw: $row,
            lastInteractionAt: Cast::string($row['lastInteractionAt'] ?? null),
            lastEmailAt: Cast::string($row['lastEmailAt'] ?? null),
            lastOutgoingEmailAt: Cast::string($row['lastOutgoingEmailAt'] ?? null),
            lastIncomingEmailAt: Cast::string($row['lastIncomingEmailAt'] ?? null),
            lastMeetingAt: Cast::string($row['lastMeetingAt'] ?? null),
            contractorsCount: Cast::int($row['contractorsCount'] ?? null),
            opportunitiesCount: Cast::int($row['opportunitiesCount'] ?? null),
            activeOpportunitiesCount: Cast::int($row['activeOpportunitiesCount'] ?? null),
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
