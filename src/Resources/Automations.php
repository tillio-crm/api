<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Automation;
use TillioCrm\Api\Dto\AutomationFieldSet;
use TillioCrm\Api\Dto\AutomationInput;
use TillioCrm\Api\Dto\Cast;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Automatyzacje CRM (odczyt i włączanie od API 2.24.0, zakładanie i pełna edycja
 * od 2.26.0). Każda trasa wymaga aktywnego modułu Automatyzacje (bez niego 403
 * `module.notActive`), zapis - uprawnień administratora systemu.
 *
 * Typowe użycie przed masową aktualizacją przez API: sprawdź, czy zapis coś
 * uruchomi, i na czas importu wyłącz automatyzacje:
 *
 *     foreach ($client->automations()->iterate(['entity' => 'contractor', 'isActive' => true]) as $a) {
 *         $client->automations()->setActive($a->id, false);
 *     }
 *
 * Każdy zapis zwraca automatyzację w kształcie `get()`:
 * `Automation::fromArray($result->data)`.
 */
final readonly class Automations extends Resource
{
    /**
     * `GET /v2/automations` - strona listy automatyzacji: wyzwalacz, aktywność,
     * opóźnienie i akcje (bez warunków i wartości akcji - te daje `get()`).
     *
     * Filtry (komplet wg kontraktu): `entity` (encja wyzwalająca), `trigger`
     * (`create|update`), `isActive`, `id`, `name` (zawiera), `creatorUserId`,
     * `sort` (`id`, `name`, `createdAt`)/`sortDir`, `page`/`limit` (najwyżej 500).
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Automation>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/automations', $filters), Automation::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`). Strona
     * automatyzacji ma w API limit 500 (nie 1000 jak większość list).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Automation>
     */
    public function iterate(array $filters = [], int $pageSize = 500): \Generator
    {
        return $this->iterateMapped('v2/automations', Automation::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/automations/{id}` - automatyzacja z warunkami i wartościami akcji
     * w nazwach pól API (od API 2.26.0; na 2.24.x-2.25.x kształt jak pozycja listy).
     * Brak = 404 `automation.notFound`.
     */
    public function get(int $id): Automation
    {
        return Automation::fromArray(self::single($this->client->get('v2/automations/' . $id)));
    }

    /**
     * `POST /v2/automations` - nowa automatyzacja (API >= 2.26.0): wyzwalacz,
     * warunki i akcje (patrz {@see AutomationInput}). Dozwolone pary wyzwalacz →
     * akcja i pola akcji: {@see self::fields()}. CRM odrzucający zapis to 422
     * `automation.saveFailed`.
     *
     * NIEPONAWIALNE na poziomie transportu: automatyzacje nie mają
     * `duplicateCheck`, a druga kopia wykonywałaby każdą akcję dwa razy.
     * Po TransportException sprawdź `list()`, zanim ponowisz.
     *
     * @param AutomationInput|array<string, mixed> $input
     */
    public function create(AutomationInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->request('POST', 'v2/automations', body: self::payload($input), retry: false),
            'automationId',
        );
    }

    /**
     * `PUT /v2/automations/{id}` - zmiana automatyzacji. Samo `isActive` działa od
     * API 2.24.0 (skrót: {@see self::setActive()}); `name`, `description`, `trigger`,
     * `delayMinutes`, `conditions` i `actions` od 2.26.0. Ciało z `get()` można
     * odesłać po zmianach. Wyzwalacz spoza kontraktu API to 422 `automation.unsupported`.
     *
     * @param AutomationInput|array<string, mixed> $input
     */
    public function update(int $id, AutomationInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/automations/' . $id, self::payload($input)), 'automationId');
    }

    /**
     * Włączenie albo wyłączenie automatyzacji (`PUT /v2/automations/{id}` z samym
     * `isActive`, API >= 2.24.0) - np. na czas importu, żeby zapis tysięcy rekordów
     * nie uruchomił zadań. Po włączeniu automatyzacja NIE nadrabia zdarzeń z czasu
     * wyłączenia.
     */
    public function setActive(int $id, bool $isActive): WriteResult
    {
        return $this->update($id, new AutomationInput(isActive: $isActive));
    }

    /**
     * `GET /v2/automation/fields` - pola do budowy automatyzacji (API >= 2.26.0).
     * Z samym `$entity`: pola warunków i źródła `fromTrigger` oraz encje akcji
     * z dozwolonymi rodzajami. Z `$actionEntity` dodatkowo pola, które ta akcja
     * ustawia (typ, czy wymagane przy `create`, czy przyjmuje `'currentUser'`).
     *
     * @param string      $entity       encja wyzwalająca: `contractor`, `pipeline`, `service`, `contact`,
     *                                  `note`, `project`, `ticket`, `lead`
     * @param string|null $actionEntity encja akcji: `task`, `contractor`, `pipeline`, `contact`, `lead`,
     *                                  `ticket`, `note`, `notification`
     */
    public function fields(string $entity, ?string $actionEntity = null): AutomationFieldSet
    {
        $query = Cast::withoutNulls(['entity' => $entity, 'actionEntity' => $actionEntity]);

        return AutomationFieldSet::fromArray(self::single($this->client->get('v2/automation/fields', $query)));
    }
}
