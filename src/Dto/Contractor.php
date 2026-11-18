<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Kontrahent (odczyt) - pola wg kanonu 2.0.0 (`ownerUserId`, pola słownikowe
 * z nazwą słownika: `contractorStatusId`, `contractorSourceId`...).
 *
 * `revenue` i inne kwoty są STRINGAMI dziesiętnymi - patrz {@see Cast}.
 * Nieznane pola odpowiedzi nie giną: pełny payload w `$raw`.
 */
final readonly class Contractor
{
    /**
     * @param array<string, mixed> $customField wartości pól niestandardowych: klucz => wartość
     * @param list<Address>        $address     LISTA adresów (każdy z addressTypeId)
     * @param array<string, mixed> $raw         pełny rekord z API
     *
     * Pola od `$lastDoneTaskAt` do `$activeAgreementsCount` pochodzą z hurtowni CRM (API >= 2.23.0):
     * daty ostatniej i pierwszej interakcji (notatka, telefon, mail, spotkanie), ostatniego
     * wykonanego i najbliższego zadania, ostatniej notatki, data zamknięcia ostatniej szansy
     * (`Y-m-d`) i liczniki powiązanych kontaktów, szans, zamówień, usług i umów. CRM wylicza je
     * w tle, więc mogą chwilę odstawać od bieżącego stanu; null = brak danych albo starsza instancja.
     * @param array<string, mixed>|null $acl ACL rekordu `{userIds, departmentIds, groupIds}` z CRM; null = bez ograniczeń. Do respektowania ograniczeń dostępu po stronie konsumenta
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $alias,
        public ?string $fullName,
        public ?string $taxId,
        public ?string $regon,
        public ?string $pesel,
        public ?string $email,
        public ?string $phone,
        public ?string $domain,
        public ?string $country,
        public ?string $externalId,
        public ?string $note,
        public ?int $contractorTypeId,
        public ?int $contractorStatusId,
        public ?int $industryId,
        public ?int $contractorSourceId,
        public ?int $contractorPriorityId,
        public ?int $paymentTypeId,
        public ?int $legalFormId,
        public ?int $ownerUserId,
        public ?int $parentId,
        public ?int $employeesCount,
        public ?string $revenue,
        public ?string $revenueCurrency,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $lastActivityAt,
        public array $customField,
        public array $address,
        public ?string $url,
        public array $raw = [],
        public ?string $lastDoneTaskAt = null,
        public ?string $nextTaskAt = null,
        public ?string $lastNoteAt = null,
        public ?string $lastInteractionAt = null,
        public ?string $lastPhoneAt = null,
        public ?string $lastEmailAt = null,
        public ?string $lastMeetingAt = null,
        public ?string $firstInteractionAt = null,
        public ?string $firstPhoneAt = null,
        public ?string $firstEmailAt = null,
        public ?string $firstMeetingAt = null,
        public ?int $contactsCount = null,
        public ?int $activeContactsCount = null,
        public ?int $opportunitiesCount = null,
        public ?int $activeOpportunitiesCount = null,
        public ?string $lastOpportunityCloseDate = null,
        public ?int $ordersCount = null,
        public ?int $activeOrdersCount = null,
        public ?int $servicesCount = null,
        public ?int $servicesWithoutAgreementCount = null,
        public ?int $agreementsCount = null,
        public ?int $activeAgreementsCount = null,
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
            alias: Cast::string($row['alias'] ?? null),
            fullName: Cast::string($row['fullName'] ?? null),
            taxId: Cast::string($row['taxId'] ?? null),
            regon: Cast::string($row['regon'] ?? null),
            pesel: Cast::string($row['pesel'] ?? null),
            email: Cast::string($row['email'] ?? null),
            phone: Cast::string($row['phone'] ?? null),
            domain: Cast::string($row['domain'] ?? null),
            country: Cast::string($row['country'] ?? null),
            externalId: Cast::string($row['externalId'] ?? null),
            note: Cast::string($row['note'] ?? null),
            contractorTypeId: Cast::int($row['contractorTypeId'] ?? null),
            contractorStatusId: Cast::int($row['contractorStatusId'] ?? null),
            industryId: Cast::int($row['industryId'] ?? null),
            contractorSourceId: Cast::int($row['contractorSourceId'] ?? null),
            contractorPriorityId: Cast::int($row['contractorPriorityId'] ?? null),
            paymentTypeId: Cast::int($row['paymentTypeId'] ?? null),
            legalFormId: Cast::int($row['legalFormId'] ?? null),
            ownerUserId: Cast::int($row['ownerUserId'] ?? null),
            parentId: Cast::int($row['parentId'] ?? null),
            employeesCount: Cast::int($row['employeesCount'] ?? null),
            revenue: Cast::string($row['revenue'] ?? null),
            revenueCurrency: Cast::string($row['revenueCurrency'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            lastActivityAt: Cast::string($row['lastActivityAt'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
            address: array_map(Address::fromArray(...), Cast::rows($row['address'] ?? null)),
            url: Cast::string($row['url'] ?? null),
            raw: $row,
            lastDoneTaskAt: Cast::string($row['lastDoneTaskAt'] ?? null),
            nextTaskAt: Cast::string($row['nextTaskAt'] ?? null),
            lastNoteAt: Cast::string($row['lastNoteAt'] ?? null),
            lastInteractionAt: Cast::string($row['lastInteractionAt'] ?? null),
            lastPhoneAt: Cast::string($row['lastPhoneAt'] ?? null),
            lastEmailAt: Cast::string($row['lastEmailAt'] ?? null),
            lastMeetingAt: Cast::string($row['lastMeetingAt'] ?? null),
            firstInteractionAt: Cast::string($row['firstInteractionAt'] ?? null),
            firstPhoneAt: Cast::string($row['firstPhoneAt'] ?? null),
            firstEmailAt: Cast::string($row['firstEmailAt'] ?? null),
            firstMeetingAt: Cast::string($row['firstMeetingAt'] ?? null),
            contactsCount: Cast::int($row['contactsCount'] ?? null),
            activeContactsCount: Cast::int($row['activeContactsCount'] ?? null),
            opportunitiesCount: Cast::int($row['opportunitiesCount'] ?? null),
            activeOpportunitiesCount: Cast::int($row['activeOpportunitiesCount'] ?? null),
            lastOpportunityCloseDate: Cast::string($row['lastOpportunityCloseDate'] ?? null),
            ordersCount: Cast::int($row['ordersCount'] ?? null),
            activeOrdersCount: Cast::int($row['activeOrdersCount'] ?? null),
            servicesCount: Cast::int($row['servicesCount'] ?? null),
            servicesWithoutAgreementCount: Cast::int($row['servicesWithoutAgreementCount'] ?? null),
            agreementsCount: Cast::int($row['agreementsCount'] ?? null),
            activeAgreementsCount: Cast::int($row['activeAgreementsCount'] ?? null),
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
