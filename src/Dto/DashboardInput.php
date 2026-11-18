<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pulpit do zapisu (API >= 2.25.0): `dashboards()->create()`, `update()`
 * i `duplicate()`.
 *
 *  - `create()`: wymagane `name`; `ownerUserId` (brak = konto klucza API),
 *    `isPublic`, `defaultForUserIds`. Pulpit powstaje pusty - widgety włącza
 *    `dashboards()->addWidgets()`.
 *  - `update()`: `name`, `isPublic`, `isArchived`, `defaultForUserIds`.
 *    Właściciela nie da się zmienić - zrób kopię z `ownerUserId`.
 *  - `duplicate()`: `name` (brak = „(kopia) <nazwa oryginału>”), `isPublic`
 *    (brak = false), `ownerUserId` (brak = właściciel oryginału),
 *    `defaultForUserIds`.
 *
 * `defaultForUserIds` DOPISUJE: osobom spoza listy domyślny pulpit się nie
 * zmienia. Prywatny pulpit może być domyślny tylko dla właściciela.
 */
final readonly class DashboardInput implements Arrayable
{
    /**
     * @param string|null    $name              do 255 znaków (znaczniki HTML są usuwane)
     * @param int|null       $ownerUserId       tylko `create()` i `duplicate()`
     * @param bool|null      $isArchived        tylko `update()`; API nie usuwa pulpitów - archiwizuje
     * @param list<int>|null $defaultForUserIds komu pulpit ma być domyślnym widokiem
     */
    public function __construct(
        public ?string $name = null,
        public ?bool $isPublic = null,
        public ?int $ownerUserId = null,
        public ?bool $isArchived = null,
        public ?array $defaultForUserIds = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'isPublic' => $this->isPublic,
            'ownerUserId' => $this->ownerUserId,
            'isArchived' => $this->isArchived,
            'defaultForUserIds' => $this->defaultForUserIds,
        ]);
    }
}
