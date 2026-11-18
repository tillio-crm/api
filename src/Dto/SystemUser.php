<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Użytkownik systemowy (odczyt): dane identyfikacyjne i SŁUŻBOWE kontaktowe.
 * Prywatny telefon i e-mail, hasła, tokeny i ustawienia 2FA nigdy nie wychodzą
 * przez API; konta techniczne (ghost) też nie.
 *
 * Ostatnie logowanie i aktywność liczy osobna trasa - {@see UserActivity}.
 */
final readonly class SystemUser
{
    /**
     * @param string|null          $email        LOGIN systemowy (unikalny w instancji) - to nie musi
     *                                           być ten sam adres co `contactEmail`
     * @param string|null          $jobTitle     stanowisko (od API 2.16.0; do 2.15.x pole zapisu
     *                                           nazywało się `position`)
     * @param string|null          $contactPhone służbowy telefon do kontaktu w formacie
     *                                           międzynarodowym (od API 2.16.0; do 2.15.x pole
     *                                           zapisu nazywało się `phone`)
     * @param string|null          $contactEmail służbowy adres e-mail do kontaktu (od API 2.16.0)
     * @param string|null          $gender       `male`, `female` albo `unspecified` (od API 2.16.0)
     * @param array<string, mixed> $raw          pełny rekord z API
     * @param int|null             $departmentId dział (`dictionaries()->userDepartments()`; od API
     *                                           2.23.0 - starsza instancja pola nie zwraca, wychodzi null)
     * @param list<int>            $roleIds      role konta, rosnąco (`dictionaries()->userRoles()`;
     *                                           od API 2.23.0 - na starszej instancji `[]`)
     * @param LeaderOf|null        $leaderOf     zespół lidera - czyje dane konto widzi jako lider (od API
     *                                           2.24.0; starsza instancja pola nie zwraca - wychodzi null).
     *                                           Konto, które nie jest liderem: `all: false` i puste listy
     */
    public function __construct(
        public int $id,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $email,
        public ?int $userStatusId,
        public ?string $jobTitle,
        public ?string $contactPhone,
        public ?string $contactEmail,
        public ?string $gender,
        public array $raw = [],
        public ?int $departmentId = null,
        public array $roleIds = [],
        public ?LeaderOf $leaderOf = null,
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
            email: Cast::string($row['email'] ?? null),
            userStatusId: Cast::int($row['userStatusId'] ?? null),
            jobTitle: Cast::string($row['jobTitle'] ?? null),
            contactPhone: Cast::string($row['contactPhone'] ?? null),
            contactEmail: Cast::string($row['contactEmail'] ?? null),
            gender: Cast::string($row['gender'] ?? null),
            raw: $row,
            departmentId: Cast::int($row['departmentId'] ?? null),
            roleIds: Cast::intList($row['roleIds'] ?? null),
            leaderOf: is_array($row['leaderOf'] ?? null) ? LeaderOf::fromArray(Cast::map($row['leaderOf'])) : null,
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
