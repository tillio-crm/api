<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Zmiana użytkownika (`PUT /v2/users/{id}`, API >= 2.23.0). Wysyłane są tylko
 * podane pola, reszta konta zostaje bez zmian.
 *
 * Login (`email`), telefon kontaktowy i płeć zmienia się w panelu CRM - tej
 * trasy nie da się nimi wywołać. Aktywacja konta (`userStatusId` aktywny) przy
 * wyczerpanym limicie licencji kończy się 409 `user.limitReached`.
 */
final readonly class UserUpdateInput implements Arrayable
{
    /**
     * @param string|null    $lastName     `''` czyści nazwisko
     * @param string|null    $jobTitle     `''` czyści stanowisko
     * @param int|null       $departmentId dział (`dictionaries()->userDepartments()`)
     * @param int|null       $userStatusId status konta (`dictionaries()->userStatuses()`)
     * @param string|null    $contactEmail służbowy adres e-mail do kontaktu (inny niż login);
     *                                     `''` czyści pole
     * @param list<int>|null $roleIds      KOMPLETNA lista ról docelowych (`dictionaries()->userRoles()`);
     *                                     pusta lista to 422 - konto musi mieć rolę
     * @param LeaderOf|array<string, mixed>|null $leaderOf KOMPLETNY zespół lidera (API >= 2.24.0):
     *                                     `new LeaderOf(all: true)` albo `new LeaderOf(userIds: [7, 12],
     *                                     departmentIds: [3])`; `new LeaderOf()` zdejmuje rolę lidera.
     *                                     Nieznany użytkownik albo dział = 422
     */
    public function __construct(
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?string $jobTitle = null,
        public ?int $departmentId = null,
        public ?int $userStatusId = null,
        public ?string $contactEmail = null,
        public ?array $roleIds = null,
        public LeaderOf|array|null $leaderOf = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'jobTitle' => $this->jobTitle,
            'departmentId' => $this->departmentId,
            'userStatusId' => $this->userStatusId,
            'contactEmail' => $this->contactEmail,
            'roleIds' => $this->roleIds,
            'leaderOf' => $this->leaderOf instanceof LeaderOf ? $this->leaderOf->toArray() : $this->leaderOf,
        ]);
    }
}
