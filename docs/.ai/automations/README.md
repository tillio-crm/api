# Playbook: Automatyzacje (automations)

Automatyzacje CRM: „gdy rekord encji powstanie albo się zmieni i spełni warunki,
wykonaj akcje” (np. zadanie dla opiekuna 2 dni po przejściu szansy na etap
Oferta). Pisane dla asystenta AI - zakłada wspólne wzorce z
[ai_integration.md](../ai_integration.md).

Zasób: `$client->automations()`. Odczyt i włączanie/wyłączanie od API 2.24.0,
zakładanie i pełna edycja (warunki, akcje) od 2.26.0. Wymaga aktywnego modułu
Automatyzacje (403 `module.notActive`), zapis - uprawnień administratora systemu.

## Model danych w skrócie

- **Wyzwalacz**: `entity` (encja, której zdarzenie uruchamia automatyzację) +
  `trigger` (`create` - po utworzeniu, `update` - po zmianie). Zakładać można
  wyzwalacze na: `contractor`, `pipeline`, `service`, `contact`, `note`, `project`,
  `ticket`, `lead`. Encji wyzwalającej nie da się później zmienić.
- **Warunki** (`AutomationCondition`) - jak filtry widgetów pulpitu: pole rekordu
  wyzwalacza, warunek (`isIn`, `isEqual`, `contains`...), wartość. Łącznik
  `or: true` = „lub” z poprzednim warunkiem.
- **Akcje** (`AutomationAction`, 1-20, wykonywane po kolei): `entity` akcji (`task`,
  `contractor`, `pipeline`, `contact`, `lead`, `ticket`, `note`, `notification`),
  `type` (`create`, `update` - rekord wyzwalacza albo powiązany, `createFromTemplate`
  - zadanie z szablonu z `templateId`) i `values` - pola akcji z wartościami.
- `delayMinutes` automatyzacji: ile minut po spełnieniu warunków CRM czeka z akcjami
  (wymaga co najmniej jednego warunku); każda akcja może mieć własne opóźnienie.
- Lista (`list()`) pokazuje wyzwalacz, aktywność i akcje bez wartości; warunki
  i `values` zwraca `get()` i każdy zapis.

Wartości w `values`:

| wartość | znaczenie |
|---|---|
| `'Zadzwoń do klienta'`, `1` | stała |
| `'currentUser'` | osoba, której zapis uruchomił automatyzację (tylko pola z `acceptsCurrentUser`) |
| `['fromTrigger' => 'contractorId']` | wartość pola rekordu wyzwalacza w chwili uruchomienia |
| `['in' => 2, 'unit' => 'day', 'includeFreeDays' => false]` | termin (pola dat) liczony od uruchomienia; `unit`: `day`, `week`, `month`, `year`; opcjonalnie `dayOfMonth`, `weekday`; `includeFreeDays: false` przesuwa na dzień roboczy |

Pola, których kontrakt API nie opisuje, nie wychodzą w odczycie: liczą je
`Automation::$hiddenConditionsCount` i `AutomationAction::$hiddenValuesCount`.
Zapis zostawia je bez zmian.

## Pola

`AutomationInput`:

| pole | typ | po co |
|---|---|---|
| `name` | string | Nazwa (w panelu na liście automatyzacji) |
| `description` | ?string | Opis; czyszczenie: `['description' => null]` |
| `entity` | string | Tylko `create()`. Encja wyzwalająca |
| `trigger` | string | `create` albo `update` |
| `isActive` | bool | Włączenie/wyłączenie (samo to pole działa od 2.24.0 - `setActive()`) |
| `delayMinutes` | int | Opóźnienie po spełnieniu warunków |
| `conditions` | list<AutomationCondition> | Nowa lista warunków |
| `actions` | list<AutomationAction> | Lista akcji, która ma zostać: z `id` = zmiana (jej `values` zastępują wszystkie), bez `id` = nowa, spoza listy = usunięta |

Dozwolone pary wyzwalacz -> akcja i pola akcji: `fields($entity, $actionEntity)`
(`AutomationFieldSet`: `conditionFields`, `actions` z `types`, `actionFields`
z `required` i `acceptsCurrentUser`).

Pełna lista: `src/Dto/Automation*.php`, `src/Resources/Automations.php`.

## Mapowanie intencji użytkownika na dane API

| Użytkownik mówi | Potrzebujesz | Skąd wziąć |
|---|---|---|
| "czy import kontrahentów coś odpali" | `list(['entity' => 'contractor', 'isActive' => true])` | pusta lista = nic |
| "wyłącz automatyzacje na czas importu" | `setActive($id, false)`, potem `true` | ids z listy |
| "co robi ta automatyzacja" | `get($id)` - warunki i `values` | - |
| "po przejściu szansy na etap X dodaj zadanie" | `create()` z `entity: pipeline`, `trigger: update`, warunek `pipelineStageId isIn [X]`, akcja `task/create` | etap z `dictionaries()->pipelineFunnelStages()` |
| "zadanie z szablonu" | akcja `type: createFromTemplate`, `templateId` | `tasks()->templates()` |
| "jakie pola mogę ustawić w zadaniu" | `fields('pipeline', 'task')->actionFields` | - |

## Scenariusz flagowy: follow-up po ofercie

Polecenie: *"Gdy szansa wejdzie na etap Oferta, załóż opiekunowi zadanie
'Zapytać o ofertę' na 2 dni robocze później."*

1. Rozwiąż etap „Oferta” na id (`dictionaries()->pipelineFunnelStages($funnelId)`).
2. Sprawdź pola akcji `task` przy wyzwalaczu `pipeline` (`fields()`), zwłaszcza
   wymagane (`required`).
3. Załóż automatyzację. `create()` jest NIEPONAWIALNE - druga kopia wykonywałaby
   każdą akcję dwa razy; po `TransportException` sprawdź listą po `name`.

```php
<?php
use TillioCrm\Api\Dto\Automation;
use TillioCrm\Api\Dto\AutomationAction;
use TillioCrm\Api\Dto\AutomationCondition;
use TillioCrm\Api\Dto\AutomationInput;

$fields = $client->automations()->fields('pipeline', 'task');
$required = [];
foreach ($fields->actionFields ?? [] as $field) {
    if ($field->required === true) {
        $required[] = $field->field; // np. title
    }
}

$result = $client->automations()->create(new AutomationInput(
    name: 'Follow-up po ofercie',
    entity: 'pipeline',
    trigger: 'update',
    conditions: [new AutomationCondition('pipelineStageId', 'isIn', [$offerStageId])],
    actions: [new AutomationAction(entity: 'task', type: 'create', values: [
        'title' => 'Zapytać o ofertę',
        'ownerUserId' => ['fromTrigger' => 'ownerUserId'],
        'pipelineItemId' => ['fromTrigger' => 'id'],
        'contractorId' => ['fromTrigger' => 'contractorId'],
        'dueDate' => ['in' => 2, 'unit' => 'day', 'includeFreeDays' => false],
    ])],
));

$automation = Automation::fromArray($result->data);
```

## Warianty

### Import bez uruchamiania automatyzacji

```php
<?php
$disabled = [];
foreach ($client->automations()->iterate(['entity' => 'contractor', 'isActive' => true]) as $automation) {
    $client->automations()->setActive($automation->id, false);
    $disabled[] = $automation->id;
}
try {
    // ... import kontrahentów ...
} finally {
    foreach ($disabled as $id) {
        $client->automations()->setActive($id, true); // zdarzeń z przerwy nie nadrabia
    }
}
```

### Zmiana jednej akcji bez ruszania pozostałych

`actions` w `update()` to lista, która ma ZOSTAĆ - odeślij wszystkie akcje
z `get()`, zmieniając tylko tę jedną.

```php
<?php
use TillioCrm\Api\Dto\AutomationAction;
use TillioCrm\Api\Dto\AutomationInput;

$automation = $client->automations()->get($automationId);
$actions = array_map(
    static fn (AutomationAction $a): AutomationAction => $a->id === $actionId
        ? new AutomationAction($a->entity, $a->type, ['title' => 'Nowy tytuł'] + $a->values, $a->delayMinutes, $a->templateId, $a->id)
        : $a,
    $automation->actions,
);
$client->automations()->update($automationId, new AutomationInput(actions: $actions));
```

## Pułapki

- Po włączeniu automatyzacja NIE nadrabia zdarzeń z czasu, gdy była wyłączona.
- `actions` pominięte w `update()` = akcje bez zmian; `actions` podane = lista
  docelowa (akcja spoza niej znika). `values` akcji z `id` zastępują WSZYSTKIE jej
  wartości - zostają tylko pola spoza kontraktu.
- Wyzwalacz spoza kontraktu API (np. `mail`, `order` założone w panelu) można
  odczytać, ale zapis jego warunków i akcji to 422 `automation.unsupported`;
  samo `isActive` działa.
- Lista automatyzacji ma limit strony 500 (`iterate()` używa go domyślnie).
- Zadanie bez podanego właściciela dostaje osobę, której zapis uruchomił
  automatyzację, i status 1 - jak w kreatorze panelu.
