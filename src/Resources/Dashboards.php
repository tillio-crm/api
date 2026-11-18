<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Cast;
use TillioCrm\Api\Dto\Dashboard;
use TillioCrm\Api\Dto\DashboardInput;
use TillioCrm\Api\Dto\DashboardWidgetInput;
use TillioCrm\Api\Dto\DashboardWidgetTemplate;
use TillioCrm\Api\Dto\FilterField;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Pulpity (dashboardy): widoki z widgetami i przypiętymi celami (API >= 2.25.0).
 *
 * API widzi pulpity wszystkich użytkowników (jak administrator pulpitów). Każda
 * trasa wymaga aktywnego modułu Pulpit - bez niego 403 `module.notActive`.
 * Pulpitów ani widgetów API nie usuwa: pulpit się archiwizuje (`isArchived`),
 * a widget zdejmuje pełną listą w {@see self::setWidgets()}.
 *
 * Każdy zapis zwraca pulpit po zmianie w kształcie `get()`:
 * `Dashboard::fromArray($result->data)`.
 */
final readonly class Dashboards extends Resource
{
    /**
     * `GET /v2/dashboards` - strona listy pulpitów BEZ widgetów i celów (są tylko
     * liczniki; komplet daje `get()`).
     *
     * Filtry (komplet wg kontraktu): `id`, `name` (zawiera), `ownerUserId`,
     * `isPublic`, `isArchived`, `sort` (`id`, `name`, `createdAt`)/`sortDir`,
     * `page`/`limit`.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Dashboard>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/dashboards', $filters), Dashboard::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Dashboard>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/dashboards', Dashboard::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/dashboards/{id}` - pulpit z widgetami (filtry w nazwach pól API)
     * i przypiętymi celami. Brak = 404 `dashboard.notFound`.
     */
    public function get(int $id): Dashboard
    {
        return Dashboard::fromArray(self::single($this->client->get('v2/dashboards/' . $id)));
    }

    /**
     * `POST /v2/dashboards` - nowy, pusty pulpit (wymagane `name`).
     *
     * @param DashboardInput|array<string, mixed> $input
     */
    public function create(DashboardInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->post('v2/dashboards', self::payload($input)), 'dashboardId');
    }

    /**
     * `PUT /v2/dashboards/{id}` - nazwa, widoczność (`isPublic`), archiwizacja
     * (`isArchived`) i `defaultForUserIds` (DOPISUJE osoby, nie zdejmuje).
     *
     * @param DashboardInput|array<string, mixed> $input
     */
    public function update(int $id, DashboardInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/dashboards/' . $id, self::payload($input)), 'dashboardId');
    }

    /**
     * `POST /v2/dashboards/{id}/duplicate` - kopia pulpitu z widgetami i celami.
     * Każdy widget kopii jest osobny - zmiana filtrów na kopii nie rusza oryginału.
     * Z `ownerUserId` kopia trafia do innej osoby (tylko z pulpitu publicznego;
     * prywatny kopiuje się wyłącznie dla jego właściciela).
     *
     * NIEPONAWIALNE na poziomie transportu: powtórka po timeoutcie, który
     * w rzeczywistości doszedł, to druga kopia.
     *
     * @param DashboardInput|array<string, mixed> $input
     */
    public function duplicate(int $id, DashboardInput|array $input = []): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->request('POST', sprintf('v2/dashboards/%d/duplicate', $id), body: self::payload($input), retry: false),
            'dashboardId',
        );
    }

    /**
     * `POST /v2/dashboards/{id}/widgets` - włącza widgety z katalogu
     * (`widgetTemplates()`) i przypina cele (`goals()`). Każdy włączony widget
     * to nowa, własna kopia - ten sam szablon można włączyć kilka razy. Cel już
     * przypięty jest pomijany. Na pulpicie mieści się najwyżej 16 widgetów
     * i celów razem (ponad limit: 422 `dashboard.tooManyWidgets`).
     *
     * NIEPONAWIALNE na poziomie transportu: powtórka po timeoutcie, który doszedł,
     * włączyłaby widgety drugi raz.
     *
     * @param list<int> $templateIds widgety katalogu
     * @param list<int> $goalIds     cele do przypięcia
     */
    public function addWidgets(int $id, array $templateIds = [], array $goalIds = []): WriteResult
    {
        $body = array_filter(
            ['templateIds' => $templateIds, 'goalIds' => $goalIds],
            static fn (array $ids): bool => $ids !== [],
        );

        return WriteResult::fromResponse(
            $this->client->request('POST', sprintf('v2/dashboards/%d/widgets', $id), body: $body, retry: false),
            'dashboardId',
        );
    }

    /**
     * `PUT /v2/dashboards/{id}/widgets` - PEŁNA lista tego, co ma zostać na pulpicie:
     * widgety (id z `Dashboard::$widgets`) i cele. Wszystko spoza list schodzi
     * z pulpitu - tak API zdejmuje widgety. Nowych widgetów ta metoda nie włącza
     * (do tego {@see self::addWidgets()}).
     *
     * @param list<int> $widgetIds widgety, które zostają
     * @param list<int> $goalIds   cele, które zostają; `[]` odpina wszystkie
     */
    public function setWidgets(int $id, array $widgetIds, array $goalIds): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->put(sprintf('v2/dashboards/%d/widgets', $id), ['widgetIds' => $widgetIds, 'goalIds' => $goalIds]),
            'dashboardId',
        );
    }

    /**
     * `PUT /v2/dashboards/{id}/widgets/{widgetId}` - nazwa, opis, typ wykresu
     * i filtry widgetu (`filters` to PEŁNA lista - patrz {@see DashboardWidgetInput}).
     * Gdy ten sam widget stoi też na innym pulpicie, zmiana jest widoczna i tam -
     * ostrzeżenie w `$result->warnings['sharedWidget']`. Brak widgetu na pulpicie =
     * 404 `dashboard.widgetNotFound`.
     *
     * @param DashboardWidgetInput|array<string, mixed> $input
     */
    public function updateWidget(int $id, int $widgetId, DashboardWidgetInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->put(sprintf('v2/dashboards/%d/widgets/%d', $id, $widgetId), self::payload($input)),
            'dashboardId',
        );
    }

    /**
     * `GET /v2/dashboard/widget-templates` - katalog widgetów do włączenia:
     * systemowe i publiczne.
     *
     * @param string|null $module tylko widgety modułu (`pipeline`, `contractor`, `contact`,
     *                            `service`, `order`, `note`, `lead`, `project`, `task`, `ticket`)
     *
     * @return list<DashboardWidgetTemplate>
     */
    public function widgetTemplates(?string $module = null): array
    {
        return self::mapList(
            $this->client->get('v2/dashboard/widget-templates', Cast::withoutNulls(['module' => $module])),
            DashboardWidgetTemplate::fromArray(...),
        );
    }

    /**
     * `GET /v2/dashboard/widget-fields` - pola, po których da się filtrować widgety
     * modułu, z typem (decyduje o warunkach i wartościach filtra - patrz
     * {@see FilterField}). Nazwy jak w liście encji modułu; pola kontrahenta
     * z prefiksem `contractor.`, pola niestandardowe `customFields.`.
     *
     * @param string $module moduł widgetu (`DashboardWidget::$module`)
     *
     * @return list<FilterField>
     */
    public function widgetFields(string $module): array
    {
        return self::mapList(
            $this->client->get('v2/dashboard/widget-fields', ['module' => $module]),
            FilterField::fromArray(...),
        );
    }
}
