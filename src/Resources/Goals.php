<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Goal;
use TillioCrm\Api\Dto\GoalInput;
use TillioCrm\Api\Dto\GoalTemplate;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Cele sprzedażowe i aktywnościowe (moduł Cele, API >= 2.24.0).
 *
 * Każda trasa wymaga aktywnego modułu Cele - bez niego 403 `module.notActive`.
 * Moduł spoza licencji instancji nie da się włączyć przez API
 * ({@see \TillioCrm\Api\TillioClient::updateModule()} odpowie 409
 * `module.notLicensed`). Zapis wymaga uprawnienia `system.admin`.
 */
final readonly class Goals extends Resource
{
    /**
     * `GET /v2/goal/templates` - szablony celów (co mierzą: encja, liczba/suma/średnia,
     * pole wartości i daty). Kolejność: systemowe, potem własne. Id trafia do
     * `GoalInput::$goalTemplateId`.
     *
     * @return list<GoalTemplate>
     */
    public function templates(): array
    {
        return self::mapList($this->client->get('v2/goal/templates'), GoalTemplate::fromArray(...));
    }

    /**
     * `GET /v2/goals` - strona listy celów z właścicielami, okresami i realizacją.
     *
     * Filtry (komplet wg kontraktu): `ownerUserId` i `departmentId` (cele, w których
     * ten użytkownik albo dział jest właścicielem - cel przychodzi z kompletem
     * właścicieli), `goalTemplateId`, `isActive`, `id` (id dowolnego właściciela),
     * `name` (zawiera), `periodType`, `ownerType`, `creatorUserId`, `sort` (`id`,
     * `name`, `startDate`, `endDate`, `createdAt`)/`sortDir`, `page`/`limit`.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Goal>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/goals', $filters), Goal::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Goal>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/goals', Goal::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/goals/{id}` - cel po id; id dowolnego właściciela
     * (`GoalOwner::$goalId`) też prowadzi do całego celu. Brak = 404 `goal.notFound`.
     */
    public function get(int $id): Goal
    {
        return Goal::fromArray(self::single($this->client->get('v2/goals/' . $id)));
    }

    /**
     * `POST /v2/goals` - nowy cel z szablonu dla wielu osób albo działów naraz.
     * Realizację CRM przelicza w tle zaraz po zapisie, potem co noc.
     *
     * Cel w typowanym widoku: `Goal::fromArray($result->data)`.
     *
     * NIEPONAWIALNE na poziomie transportu: cele nie mają `duplicateCheck`,
     * a powtórka po timeoutcie, który w rzeczywistości doszedł, to drugi cel
     * liczony równolegle. Po TransportException sprawdź `list()`, zanim ponowisz.
     *
     * @param GoalInput|array<string, mixed> $input
     */
    public function create(GoalInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->request('POST', 'v2/goals', body: self::payload($input), retry: false),
            'goalId',
        );
    }

    /**
     * `PUT /v2/goals/{id}` - zmiana nazwy, aktywności (`isActive: false` wyłącza
     * cel) i wartości okresów (`targets` z id okresu). Pozostałe pola celu są
     * stałe - pole spoza tej trójki to 422 `body.fieldNotWritable`, puste żądanie
     * 422 `body.emptyUpdate`.
     *
     * Cel po zmianie: `Goal::fromArray($result->data)`.
     *
     * @param GoalInput|array<string, mixed> $input
     */
    public function update(int $id, GoalInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/goals/' . $id, self::payload($input)), 'goalId');
    }
}
