<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Zespół lidera (`leaderOf` użytkownika, API >= 2.24.0) - czyje dane (kontrahenci,
 * szanse, zadania, kalendarz) konto widzi jako lider, tak jak „Zespół” w edycji
 * użytkownika w panelu. Ten sam kształt w odczycie (`SystemUser::$leaderOf`)
 * i w zapisie (`UserUpdateInput::$leaderOf`), dlatego jedna klasa na obie strony.
 *
 * W zapisie to KOMPLETNY zespół docelowy: `new LeaderOf(all: true)` (cała firma)
 * albo listy użytkowników i działów. `new LeaderOf()` (puste listy, `all: false`)
 * zdejmuje kontu rolę lidera. Ograniczenia zespołu w poszczególnych modułach
 * ustawia się w panelu - zapis ich nie rusza, CRM zdejmuje tylko te dotyczące
 * osób i działów spoza nowego zespołu.
 */
final readonly class LeaderOf implements Arrayable
{
    /**
     * @param bool      $all           lider całej firmy - listy są wtedy puste
     * @param list<int> $userIds       użytkownicy w zespole (`users()`), rosnąco
     * @param list<int> $departmentIds całe działy w zespole (`dictionaries()->userDepartments()`), rosnąco
     */
    public function __construct(
        public bool $all = false,
        public array $userIds = [],
        public array $departmentIds = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            all: Cast::bool($row['all'] ?? null) ?? false,
            userIds: Cast::intList($row['userIds'] ?? null),
            departmentIds: Cast::intList($row['departmentIds'] ?? null),
        );
    }

    /** Czy konto w ogóle jest liderem (całej firmy albo kogokolwiek). */
    public function isLeader(): bool
    {
        return $this->all || $this->userIds !== [] || $this->departmentIds !== [];
    }

    /**
     * Payload zapisu - zawsze komplet trzech pól (zespół docelowy, nie łatka).
     *
     * @return array{all: bool, userIds: list<int>, departmentIds: list<int>}
     */
    public function toArray(): array
    {
        return [
            'all' => $this->all,
            'userIds' => $this->userIds,
            'departmentIds' => $this->departmentIds,
        ];
    }
}
