# Playbook: Cele (goals)

Cele sprzedażowe i aktywnościowe z modułu Cele: ile ma sprzedać handlowiec albo
dział w kolejnych okresach i ile już zrobił. Pisane dla asystenta AI - zakłada
wspólne wzorce z [ai_integration.md](../ai_integration.md). Wymaga API >= 2.24.0
i aktywnego modułu Cele (bez niego każda trasa to 403 `module.notActive`).

Zasób: `$client->goals()`.

## Model danych w skrócie

- **Szablon celu** (`templates()`, `GoalTemplate`) mówi, CO cel mierzy: encję
  (`pipeline`, `contractor`, `service`, `note`, `ticket`, `lead`), sposób liczenia
  (`count` - liczba rekordów, `sum` - suma pola, `average` - średnia pola), pole
  wartości (`valueField`, np. `amount` szansy) i pole daty, po którym rekord
  trafia do okresu. Filtry szablonu (np. tylko wygrane szanse) CRM kopiuje do celu.
- **Cel** (`Goal`) to jedna pozycja jak w panelu: szablon, nazwa, podział zakresu
  (`periodType`: `week`, `month`, `quarter`, `year`, `custom`), zakres dat i lista
  **właścicieli** (`owners`). Właściciele są jednego rodzaju (`ownerType`): wszyscy
  to użytkownicy ALBO wszyscy to działy.
- Każdy właściciel ma **okresy** (`targets`) z wartością docelową (`value`)
  i realizacją (`currentValue`), którą CRM przelicza w tle po zapisie i co noc.
  Wartości przychodzą jako string z dwoma miejscami po przecinku.
- Id celu to najmniejsze id wiersza w CRM; `get()` z id dowolnego właściciela
  (`owners[].goalId`) oddaje ten sam cel.

Celów nie da się usunąć przez API - wyłącza się je (`isActive: false`). Zakres
dat, okresy, szablon i właściciele są stałe; zmienisz tylko nazwę, aktywność
i wartości okresów. Zapis wymaga uprawnienia `system.admin`.

## Pola

`GoalInput` (zakładanie - `create()`):

| pole | typ | po co (skąd wziąć) |
|---|---|---|
| `goalTemplateId` | int | WYMAGANE. Szablon z `goals()->templates()` - dobierz po `name` albo `entity` + `measurementType` |
| `name` | string | WYMAGANE. Nazwa celu, do 255 znaków |
| `periodType` | string | WYMAGANE. `week`, `month`, `quarter`, `year`, `custom` - jak dzielisz zakres |
| `startDate`, `endDate` | string Y-m-d | WYMAGANE. Cały zakres celu; okresy muszą się w nim mieścić |
| `owners` | list<GoalOwnerInput> | WYMAGANE. Każdy z DOKŁADNIE jednym z `userId` / `departmentId` i niepustą listą `targets` |

`GoalTargetInput` przy zakładaniu: `startDate`, `endDate`, `value` (liczba >= 0,
najwyżej 2 miejsca po przecinku; przy `count` to liczba rekordów, przy
`sum`/`average` wartość pola, np. kwota).

`GoalInput` (zmiana - `update()`): tylko `name`, `isActive` i `targets`
z `GoalTargetInput(id: <GoalTarget::$id>, value: ...)`. Okresy pominięte zostają.

Odczyt `Goal`: `id`, `goalTemplateId`, `name`, `entity`, `measurementType`,
`periodType`, `startDate`, `endDate`, `ownerType`, `isActive`, `creatorUserId`,
`createdAt`, `refreshedAt` (null = jeszcze nie przeliczony), `owners`
(`GoalOwner`: `goalId`, `userId`, `departmentId`, `targets` -> `GoalTarget`: `id`,
`startDate`, `endDate`, `value`, `currentValue`).

Pełna lista: `src/Dto/Goal*.php`, `src/Resources/Goals.php`.

## Mapowanie intencji użytkownika na dane API

| Użytkownik mówi | Potrzebujesz | Skąd wziąć |
|---|---|---|
| "jak idzie Ani w tym miesiącu" | `currentValue` / `value` okresu z bieżącą datą | `list(['ownerUserId' => $id, 'isActive' => true])` |
| "cele działu handlowego" | filtr `departmentId` | `dictionaries()->userDepartments()` |
| "ustaw cel 50 tys. miesięcznie na Q4" | `create()` z `periodType: 'month'` i trzema okresami | szablon z `templates()` |
| "podnieś cel na grudzień" | `update()` z `targets: [id okresu, nowa wartość]` | `GoalTarget::$id` z `get()` |
| "wyłącz ten cel" | `update()` z `isActive: false` | - |
| "pokaż cel na pulpicie" | `dashboards()->addWidgets(goalIds: [...])` | [dashboards](../dashboards/README.md) |

## Scenariusz flagowy: cel miesięczny dla dwóch handlowców

Polecenie: *"Ustaw Ani i Piotrowi cel wartości wygranych szans na Q4: po 50 tys.
miesięcznie."*

1. Rozwiąż osoby na `userId` (wzorzec z ai_integration.md).
2. Znajdź szablon mierzący sumę kwot wygranych szans (`entity: pipeline`,
   `measurementType: sum`). Nie zgaduj id - jeśli pasuje kilka, zapytaj.
3. Zbuduj okresy miesięczne w zakresie celu i załóż cel jednym żądaniem.
4. `create()` jest NIEPONAWIALNE w SDK - po `TransportException` sprawdź listą
   (`name`, `ownerUserId`), czy cel nie powstał, zanim spróbujesz znowu.

```php
<?php
use TillioCrm\Api\Dto\Goal;
use TillioCrm\Api\Dto\GoalInput;
use TillioCrm\Api\Dto\GoalOwnerInput;
use TillioCrm\Api\Dto\GoalTargetInput;

$template = null;
foreach ($client->goals()->templates() as $candidate) {
    if ($candidate->entity === 'pipeline' && $candidate->measurementType === 'sum') {
        $template = $candidate;
        break;
    }
}
if ($template === null) {
    throw new RuntimeException('Brak szablonu sumy kwot szans - załóż go w panelu.');
}

$months = [['2026-10-01', '2026-10-31'], ['2026-11-01', '2026-11-30'], ['2026-12-01', '2026-12-31']];
$targets = array_map(
    static fn (array $m): GoalTargetInput => new GoalTargetInput(startDate: $m[0], endDate: $m[1], value: 50000),
    $months,
);

$result = $client->goals()->create(new GoalInput(
    goalTemplateId: $template->id,
    name: 'Wartość wygranych szans Q4',
    periodType: 'month',
    startDate: '2026-10-01',
    endDate: '2026-12-31',
    owners: [
        new GoalOwnerInput(userId: $annaId, targets: $targets),
        new GoalOwnerInput(userId: $piotrId, targets: $targets),
    ],
));

$goal = Goal::fromArray($result->data);
```

## Warianty

### Realizacja w bieżącym okresie

```php
<?php
$today = date('Y-m-d');
foreach ($client->goals()->iterate(['ownerUserId' => $userId, 'isActive' => true]) as $goal) {
    foreach ($goal->owners as $owner) {
        if ($owner->userId !== $userId) {
            continue; // cel przychodzi z kompletem właścicieli
        }
        foreach ($owner->targets as $target) {
            if ($target->startDate <= $today && $today <= $target->endDate) {
                echo "{$goal->name}: {$target->currentValue} / {$target->value}\n";
            }
        }
    }
}
```

### Zmiana wartości jednego okresu

```php
<?php
use TillioCrm\Api\Dto\GoalInput;
use TillioCrm\Api\Dto\GoalTargetInput;

$client->goals()->update($goalId, new GoalInput(targets: [
    new GoalTargetInput(value: 60000, id: $decemberTargetId),
]));
```

## Pułapki

- Moduł Cele spoza licencji: 403 `module.notActive` na każdej trasie,
  a `updateModule('goals', true)` odpowie 409 `module.notLicensed` - dostęp
  przydziela wsparcie Tillio. Nie próbuj w kółko.
- Filtr `ownerUserId` zwraca cele, w których osoba JEST właścicielem, ale cel
  przychodzi z WSZYSTKIMI właścicielami - wybierz swojego po `userId`.
- `currentValue` null = CRM jeszcze nie przeliczył (np. tuż po zapisie). To nie
  zero.
- Właściciele mieszani (użytkownik i dział w jednym celu) to 422 - załóż dwa cele.
- Zmiana zakresu dat, okresów albo właścicieli: nowy cel + wyłączenie starego.
