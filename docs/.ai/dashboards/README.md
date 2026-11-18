# Playbook: Pulpity (dashboards)

Pulpity CRM: widoki z widgetami (wykresy, liczby, tabele) i przypiętymi celami.
Pisane dla asystenta AI - zakłada wspólne wzorce z
[ai_integration.md](../ai_integration.md). Wymaga API >= 2.25.0 i aktywnego
modułu Pulpit (bez niego 403 `module.notActive`).

Zasób: `$client->dashboards()`.

## Model danych w skrócie

- **Pulpit** (`Dashboard`) ma właściciela (`ownerUserId`), widoczność
  (`isPublic` - niepubliczny widzi tylko właściciel), archiwizację
  (`isArchived`) i listę osób, którym otwiera się jako domyślny
  (`defaultForUserIds`). API widzi pulpity wszystkich użytkowników.
- **Katalog widgetów** (`widgetTemplates()`, `DashboardWidgetTemplate`) to widgety
  systemowe i publiczne. Włączenie widgetu na pulpicie (`addWidgets()`) tworzy
  jego **własną kopię** (`DashboardWidget`) - tę kopię się potem edytuje.
- **Filtry widgetu** (`DashboardWidgetFilter`) mają nazwy pól z list encji modułu
  (np. `ownerUserId`, `pipelineStatusId`, `realCloseDate`), pola kontrahenta
  z prefiksem `contractor.`, pola niestandardowe `customFields.<klucz>`. Listę pól
  z typami daje `widgetFields($module)`.
- Lista (`list()`) nie niesie widgetów ani celów - tylko liczniki. Komplet zwraca
  `get()` i każdy zapis (`Dashboard::fromArray($result->data)`).

Pulpitów i widgetów API nie usuwa: pulpit się archiwizuje, widget zdejmuje
pełną listą w `setWidgets()`. Na pulpicie mieści się najwyżej 16 widgetów
i celów razem.

## Pola

`DashboardInput` (`create()`, `update()`, `duplicate()`):

| pole | typ | po co |
|---|---|---|
| `name` | string | WYMAGANE w `create()`. Do 255 znaków; w `duplicate()` brak = „(kopia) <nazwa>” |
| `ownerUserId` | int | `create()` (brak = konto klucza API) i `duplicate()` (brak = właściciel oryginału). W `update()` nie do zmiany |
| `isPublic` | bool | Widoczność dla wszystkich; brak = false |
| `isArchived` | bool | Tylko `update()` - „usunięcie” pulpitu |
| `defaultForUserIds` | list<int> | DOPISUJE osoby, którym pulpit ma być domyślny; prywatny tylko dla właściciela |

`DashboardWidgetInput` (`updateWidget()`): `name`, `description` (do 2000 znaków),
`chartType` (`bar`, `column`, `pie`, `result`, `table` i typy modułu; zły = 422
z listą dozwolonych), `filters` - PEŁNA lista filtrów (zastępuje dotychczasowe).

`DashboardWidgetFilter(field, condition, value, or)`:

| typ pola (`widgetFields()`) | warunki | wartość |
|---|---|---|
| `int` | `isIn`, `isNotIn`, porównania | lista id (pola użytkownika także `'currentUser'` = osoba oglądająca) albo liczba |
| `decimal` | `isEqual`, `isNotEqual`, porównania | liczba |
| `date`, `datetime` | `isEqual`, `isNotEqual` | okres (`today`, `thisWeek`, `thisMonth`, `lastQuarter`, `thisYear`...) albo `['from' => ..., 'to' => ...]` |
| `date`, `datetime` | porównania (`isMoreThan`...) | data Y-m-d |
| `string` | `contains`, `notContains` | tekst |
| `bool` | `isTrue`, `isFalse` | brak |

Na każdym polu działa też `isNull` i `isNotNull`. `or: true` łączy filtr
z poprzednimi przez LUB.

Pełna lista: `src/Dto/Dashboard*.php`, `src/Dto/FilterField.php`,
`src/Resources/Dashboards.php`.

## Mapowanie intencji użytkownika na dane API

| Użytkownik mówi | Potrzebujesz | Skąd wziąć |
|---|---|---|
| "zrób Ani pulpit sprzedażowy" | `duplicate()` wzorcowego publicznego pulpitu z `ownerUserId` | `list(['isPublic' => true])` |
| "dodaj wykres wygranych szans" | `addWidgets(templateIds: [...])` | `widgetTemplates('pipeline')` po `name` |
| "pokaż na wykresie tylko ten kwartał" | `updateWidget()` z filtrem `realCloseDate isEqual thisQuarter` | `widgetFields('pipeline')` |
| "każdy ma widzieć swoje" | filtr `ownerUserId isIn ['currentUser']` | - |
| "zdejmij ten widget" | `setWidgets()` z listą BEZ niego | `get()` -> `widgets[].id` |
| "przypnij cel" | `addWidgets(goalIds: [...])` | [goals](../goals/README.md) |
| "ustaw ten pulpit jako domyślny dla zespołu" | `update()` z `defaultForUserIds` | `users()` |

## Scenariusz flagowy: wzorcowy pulpit dla nowego handlowca

Polecenie: *"Daj Annie pulpit jak nasz wzorcowy 'Sprzedaż' i ustaw go jako jej
domyślny. Wykres wygranych ma pokazywać tylko jej szanse z bieżącego kwartału."*

```php
<?php
use TillioCrm\Api\Dto\Dashboard;
use TillioCrm\Api\Dto\DashboardInput;
use TillioCrm\Api\Dto\DashboardWidgetFilter;
use TillioCrm\Api\Dto\DashboardWidgetInput;

$source = $client->dashboards()->list(['name' => 'Sprzedaż', 'isPublic' => true])->rows[0] ?? null;
if ($source === null) {
    throw new RuntimeException('Brak publicznego pulpitu "Sprzedaż".');
}

// Kopia ma własne widgety - zmiany nie ruszą wzorca.
$copy = Dashboard::fromArray($client->dashboards()->duplicate($source->id, new DashboardInput(
    name: 'Sprzedaż - Anna',
    ownerUserId: $annaId,
    defaultForUserIds: [$annaId],
))->data);

foreach ($copy->widgets as $widget) {
    if ($widget->module !== 'pipeline' || !str_contains((string) $widget->name, 'Wygrane')) {
        continue;
    }
    // Filtry zablokowane (locked) zostają same - odsyłamy tylko te do zmiany.
    $client->dashboards()->updateWidget($copy->id, $widget->id, new DashboardWidgetInput(filters: [
        new DashboardWidgetFilter('pipelineStatusId', 'isIn', [3]),
        new DashboardWidgetFilter('realCloseDate', 'isEqual', 'thisQuarter'),
        new DashboardWidgetFilter('ownerUserId', 'isIn', ['currentUser']),
    ]));
}
```

## Pułapki

- `duplicate()` i `addWidgets()` są NIEPONAWIALNE w SDK (powtórka = druga kopia,
  drugi widget). Po `TransportException` sprawdź stan przez `get()` / `list()`.
- `filters` w `updateWidget()` to PEŁNA lista - filtr pominięty znika. Najbezpieczniej:
  weź `DashboardWidget::$filters` z `get()`, zmień i odeślij. Filtry z `locked: true`
  wychodzą z tą flagą i API je pomija (zostają bez zmian). Nie buduj ich od nowa
  bez `locked` - API dopisałoby je jako drugi, zwykły filtr.
- Widget z niepustym `sharedWithDashboardIds` stoi też na innych pulpitach -
  zmiana jest widoczna i tam (`$result->warnings['sharedWidget']`). Zapytaj
  użytkownika, zanim go zmienisz.
- `hiddenFiltersCount > 0`: widget ma filtry, których API nie pokazuje. Zostają
  przy zapisie - nie obiecuj użytkownikowi, że widzisz „wszystkie” filtry.
- `defaultForUserIds` w `update()` tylko DOPISUJE. Żeby zdjąć komuś domyślny
  pulpit, ustaw mu inny jako domyślny.
- Limit 16 widgetów i celów: 422 `dashboard.tooManyWidgets`.
