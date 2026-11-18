# Playbook: Slowniki (dictionaries)

Slowniki to CENTRALNY zasob calej integracji. Ilekroc inny playbook mowi
"wez id ze slownika" - chodzi wlasnie tutaj. `dictionaries()` zwraca mapy
`id -> nazwa` dla wszystkich pol `*Id` API v2 (statusy, typy, priorytety,
zrodla, dzialy, tagi...) oraz struktury zlozone z zagniezdzonymi etapami
(procesy zgloszen, lejki sprzedazy, procesy leadowe). Pisane dla asystenta AI -
zaklada wspolne wzorce z [ai_integration.md](../ai_integration.md) (zwlaszcza
`findByName()`, `WriteResult` i "Zlota zasade: nie zgaduj id").

Zadanie tego playbooka: nauczyc Cie (1) jak znalezc id po nazwie, (2) ktore
slowniki sa tylko do odczytu, a ktore mozna zapisywac, (3) jak dodawac wpisy
prostych slownikow (`DictionaryEntryInput`) i etapy procesow
(`ProcessStageInput`).

## Pola

Wiekszosc slownikow to PROSTE listy `DictionaryEntry` (odczyt) zapisywane przez
`DictionaryEntryInput`. Jeden typ input obsluguje rozne warianty pol - `null` =
nie wysylaj pola, wiec podajesz tylko to, co dany slownik przyjmuje.

Zapis prostego slownika: `DictionaryEntryInput` (`src/Dto/DictionaryEntryInput.php`).

| pole | typ | po co (ktory slownik) |
|---|---|---|
| `name` | `?string` | nazwa wpisu; wymagana przy wiekszosci slownikow (statusy, zrodla, typy, priorytety, dzialy, tagi) |
| `color` | `?string` | kolor etykiety (statusy, zrodla, typy, tagi); zwykle hex |
| `order` | `?int` | pozycja na liscie w kolejnosci z panelu (1 = pierwsza; od API 2.24.0 - wczesniej wartosc trafiala wprost do priorytetu CRM i order 1 ladowal na koncu); pominiete = bez zmian |
| `active` | `?bool` | czy wpis czynny (statusy, zrodla, typy, terminy platnosci) |
| `days` | `?int` | liczba dni; WYMAGANE dla `service/payment-terms` (0-365), nieuzywane gdzie indziej |
| `isDefault` | `?bool` | czy wpis domyslny (np. domyslny termin platnosci) |
| `isFinal` | `?bool` | status koncowy - `task/statuses`, `ticket/statuses` |
| `icon` | `?string` | ikona z zestawu CRM (np. `fal fa-ruler`) - `note/types`, `contractor/priorities`, `calendar/event-types` |
| `description` | `?string` | opis widoczny w panelu - `contractor/payment-types` |
| `isUnique` | `?bool` | jeden adres tego typu na kontrahenta - `address/types` |
| `passTasks` | `?bool` | zadania projektu przechodza dalej przy zmianie statusu - `project/statuses` |
| `acl` | `?array` | ograniczenie widocznosci `{userIds?, departmentIds?, groupIds?}` - `note/types`; puste = bez ograniczen |

Odczyt prostego slownika: `DictionaryEntry` (`src/Dto/DictionaryEntry.php`).
Pola spoza danego slownika przychodza jako null/false i zostaja w `$raw`.

| pole | typ | po co |
|---|---|---|
| `id` | `int` | to jest szukane id do pola `*Id` w innych playbookach |
| `name` | `?string` | nazwa do dopasowania przez `findByName()` |
| `active` | `?bool` | czy wpis czynny |
| `isSystem` | `?bool` | wpis systemowy CRM (API >= 2.23.0; wczesniej null). Systemowego statusu kontrahenta nie przemianujesz ani nie wylaczysz - PUT ze zmiana `name`/`active` to 422 `dictionary.systemReadonly` |
| `isFinal` | `?bool` | czy status koncowy (np. zamykajacy zgloszenie/zamowienie) |
| `color` | `?string` | kolor etykiety |
| `icon` | `?string` | ikona - rodzaje wydarzen kalendarza (API >= 2.24.0) |
| `days` | `?int` | liczba dni (terminy platnosci) |
| `isDefault` | `?bool` | czy wpis domyslny |
| `isUnique` | `?bool` | czy wartosc musi byc unikalna |
| `order` | `?int` | kolejnosc |
| `raw` | `array` | pelny surowy rekord, gdy potrzebne pole spoza mapowania |

Zapis etapu procesu/lejka: `ProcessStageInput` (`src/Dto/ProcessStageInput.php`).
Wspolny dla etapow zgloszen, lejkow i statusow leadowych - `null` = nie wysylaj.

| pole | typ | po co |
|---|---|---|
| `name` | `?string` | nazwa etapu; WYMAGANA |
| `color` | `?string` | kolor etapu |
| `order` | `?int` | kolejnosc etapu |
| `probability` | `?int` | prawdopodobienstwo (%) - TYLKO etapy lejkow sprzedazy. Pominiete przy zakladaniu (od API 2.24.0) = wartosc rosnaca z pozycja: round(100 * pozycja / liczba etapow), np. 4 etapy: 25, 50, 75, 100 (wczesniej kazdy etap dostawal 100) |
| `type` | `?string` | `default`/`qualified`/`disqualified` - TYLKO statusy procesow leadowych |
| `requiredFields` | `?list<string>` | TYLKO etapy lejkow (API >= 2.24.0): KOMPLETNA lista pol, ktore musza byc wypelnione, zanim szansa wejdzie na etap - pola szansy (`amount`, `closeDate`, `currency`...) i klucze pol niestandardowych szansy. `[]` zdejmuje wymagania, null = bez zmian; pole spoza dozwolonych = 422 z lista |

Odczyt etapu: `ProcessStage` (`src/Dto/ProcessStage.php`) - te same pola co
input plus `id`; `probability` i `requiredFields` tylko w lejkach (`requiredFields`
od API 2.24.0, wczesniej `[]`), `type` tylko w leadach.

Powody zmiany statusu (API >= 2.15.0) maja wlasne DTO odczytu:
`StatusChangeReason` (`src/Dto/StatusChangeReason.php`). Powody LEADOW zaklada sie
w panelu CRM; powody wygranej i przegranej SZANSY od API 2.23.0 zalozysz i zmienisz
przez `createPipelineStatusChangeReason()`/`updatePipelineStatusChangeReason()`
(`StatusChangeReasonInput`: `name`, `pipelineStatusId`, `pipelineFunnelId`, `active`,
`noteRequired`; status i lejek tylko przy zalozeniu).

| pole | typ | po co |
|---|---|---|
| `id` | `int` | to leci jako `statusChangeReasonId` do `leads()->changeStatus()` albo `pipelineItems()->changeStatus()` |
| `name` | `?string` | nazwa do dopasowania przez `findByName()` |
| `active` | `?bool` | nieaktywne tez wracaja - stare rekordy nadal je maja |
| `noteRequired` | `?bool` | `true` = zmiana z tym powodem WYMAGA notatki (inaczej 422) |
| `leadStatusId` | `?int` | status leada, do ktorego nalezy powod (tylko slownik leadowy) |
| `pipelineStatusId` | `?int` | 2 = stracona, 3 = wygrana (tylko slownik szans) |
| `pipelineFunnelId` | `?int` | lejek powodu; `null` = powod wspolny dla wszystkich lejkow |
| `isDefault` | `?bool` | powod wspolny (systemowy) dla wszystkich lejkow |

Slowniki zlozone maja wlasne input-DTO: role - `UserRoleInput` (`name` max 32
znaki, `permissions` jako klucze z `userPermissions()`), procesy zgloszen -
`TicketProcessInput`, lejki - `PipelineFunnelInput`, procesy leadowe -
`LeadProcessInput` (wszystkie wymagaja `name`). Etapy tych struktur zapisuje
sie `ProcessStageInput` (tabela wyzej).

`LeadProcessInput::$templateStatuses` (API >= 2.24.0, tylko przy zakladaniu):
`false` = proces WYLACZNIE ze statusow z `stages` (wymagane niepuste), bez statusow
z szablonu CRM. Zadbaj o statusy koncowe (`qualified` i `disqualified`), bo bez
nich leada nie da sie zakwalifikowac ani odrzucic. Domyslnie statusy ze `stages`
dochodza do szablonowych.

## Model danych w skrocie

Trzy poziomy zlozonosci:

1. **Proste slowniki** (`DictionaryEntry`) - plaska lista `{id, name, ...}` bez
   stronicowania. Czesc jest tylko do odczytu, czesc ma `createXxx`/`updateXxx`
   przyjmujace `DictionaryEntryInput`.
2. **Struktury zlozone** (`ticketProcesses`, `pipelineFunnels`, `leadProcesses`)
   - proces/lejek z zagniezdzonymi etapami. Sam proces zapisujesz jego wlasnym
   input-DTO, a etapy osobnymi metodami `ProcessStageInput`.
3. **Role** (`userRoles`) - wpis z lista kluczy uprawnien (`userPermissions`).

Zapisy zwracaja `WriteResult` (`->id`, `->created`, `->warnings`). Odczyty
proste zwracaja listy bez stronicowania - nie ma tu `iterate()` ani filtrow.

Kluczowa konsekwencja: to jest miejsce, gdzie inne playbooki przychodza po id.
Gdy uzytkownik mowi "status W toku", "priorytet wysoki", "zrodlo polecenie" -
tlumaczysz nazwe na id przez odpowiedni slownik i `findByName()`.

## Katalog metod slownikowych

Pogrupowane wg domeny. Kolumna "zapis" mowi, czy slownik ma `createXxx`/
`updateXxx` (`+`), czy jest tylko do odczytu (`ro`).

### Kontrahenci

| metoda | zapis | po co |
|---|---|---|
| `contractorTypes()` | ro | typy kontrahentow (firma/osoba...) |
| `contractorStatuses()` | + | statusy kontrahentow |
| `contractorSources()` | + | zrodla pozyskania |
| `contractorPriorities()` | + | priorytety kontrahentow |
| `contractorIndustries()` | + | branze |
| `contractorLegalForms()` | + | formy prawne |
| `contractorPaymentTypes()` | + | typy platnosci |

### Adresy, notatki, zamowienia, projekty

| metoda | zapis | po co |
|---|---|---|
| `addressTypes()` | + | typy adresow (1 = podstawowy) |
| `noteTypes()` | + | typy notatek |
| `orderStatuses()` | + | statusy zamowien |
| `projectStatuses()` | + | statusy projektow |

### Zgloszenia

| metoda | zapis | po co |
|---|---|---|
| `ticketStatuses()` | + | statusy zgloszen |
| `ticketSources()` | ro | zrodla zgloszen |
| `ticketProcesses()` | + zlozony | procesy obslugi z etapami (`resolutionTimeMinutes` = SLA); etapy przez `createTicketStage()`/`updateTicketStage()` |

### Zadania

| metoda | zapis | po co |
|---|---|---|
| `taskStatuses()` | + | statusy zadan |
| `taskTags()` | + | tagi zadan (bez `#` - CRM doda sam); `Task::$taskTagIds`, zapis `taskTagIds`, filtr `taskTagId` (API >= 2.21.0) |

### Uzytkownicy

| metoda | zapis | po co |
|---|---|---|
| `userStatuses()` | ro | statusy kont (NIEAKTYWNE nie licza sie do limitu licencji) |
| `userRoles()` | + (`UserRoleInput`) | role z kluczami uprawnien |
| `userPermissions()` | ro | slownik kluczy uprawnien do rol |
| `userDepartments()` | + | dzialy |

### Uslugi

| metoda | zapis | po co |
|---|---|---|
| `serviceStatuses()` | ro | statusy uslug |
| `serviceBillingPeriods()` | ro | okresy rozliczeniowe |
| `servicePaymentTerms()` | + (`days`) | terminy platnosci (0-365 dni) |
| `serviceInvoiceTypes()` | + | typy faktur uslug |

### Lejki sprzedazy

| metoda | zapis | po co |
|---|---|---|
| `pipelineFunnels()` | + zlozony (`PipelineFunnelInput`) | lejki z etapami (`probability` per etap), od API 2.23.0 z `requireChangeReason` i `automaticAmountUpdate`; etapy przez `createPipelineStage()`/`updatePipelineStage()` |
| `pipelineFunnelStages(int $funnelId)` | ro (`ProcessStage`) | etapy jednego lejka w kolejnosci (`order` 1 = pierwszy) - odczyt po zapisie etapow; API >= 2.23.0 |
| `pipelineStatusChangeReasons(?int $pipelineStatusId, ?int $pipelineFunnelId)` | + (`StatusChangeReasonInput`, API >= 2.23.0) | powody zmiany statusu szansy do `pipelineItems()->changeStatus()`; filtr lejka oddaje jego powody RAZEM ze wspolnymi; odczyt API >= 2.15.0, zapis `createPipelineStatusChangeReason()`/`updatePipelineStatusChangeReason()` API >= 2.23.0 |

### Leady

| metoda | zapis | po co |
|---|---|---|
| `leadProcesses()` | + zlozony (`LeadProcessInput`) | procesy leadowe ze statusami (`type`: default/qualified/disqualified); statusy przez `createLeadStatus()`/`updateLeadStatus()`. UWAGA: trasa to `GET /v2/lead/statuses`, ale zwraca PROCESY |
| `leadCategories()` | ro | kategorie leadow (`Lead::$categoryId`, zapis `categoryId`); API >= 2.15.0 |
| `leadTags()` | ro | tagi leadow (`Lead::$leadTagIds`, zapis `leadTagIds`, filtr `leadTagId`); API >= 2.15.0 |
| `leadStatusChangeReasons(?int $leadStatusId)` | ro (`StatusChangeReason`) | powody zmiany statusu leada do `leads()->changeStatus()`; API >= 2.15.0 |

### Kalendarze i pozostale

| metoda | zapis | po co |
|---|---|---|
| `calendarTypes()` | ro | rodzaje KALENDARZY (Tillio/Microsoft/Google); wymaga API >= 2.2.0 |
| `calendarEventTypes()` | + (`name`, `color`, `icon`) | rodzaje WYDARZEN ("Pomiar", "Montaz") z kolorem i ikona - wartosc `eventTypeId` wydarzenia; zapis `createCalendarEventType()`/`updateCalendarEventType()`; API >= 2.24.0. Kolejnosc ustawia sie w panelu |
| `currencies()` | ro | kody walut instancji (`list<string>`, nie `DictionaryEntry`) |

## Mapowanie intencji uzytkownika na dane API

| Uzytkownik mowi | Potrzebujesz | Skad wziac |
|---|---|---|
| "status zgloszenia Nowe" | `ticketStatusId` | `findByName($client->dictionaries()->ticketStatuses(), 'Nowe')` |
| "priorytet wysoki" (kontrahent) | id priorytetu | `findByName($client->dictionaries()->contractorPriorities(), 'Wysoki')` |
| "zrodlo: polecenie" | id zrodla | `findByName($client->dictionaries()->contractorSources(), 'Polecenie')` |
| "dodaj status zamowienia Wyslane" | `WriteResult` | `createOrderStatus(new DictionaryEntryInput(name: 'Wyslane'))` |
| "dodaj tag zadania pilne" | `WriteResult` | `createTaskTag(new DictionaryEntryInput(name: 'pilne'))` (bez `#`) |
| "termin platnosci 14 dni" | id terminu | `findByName(servicePaymentTerms(), '14 dni')`; nowy: `createServicePaymentTerm(new DictionaryEntryInput(days: 14))` |
| "dodaj etap do lejka Sprzedaz" | `WriteResult` | `createPipelineStage($funnelId, new ProcessStageInput(name: 'Negocjacje', probability: 60))` |
| "jakie sa role w systemie" | `list<UserRole>` | `userRoles()` (odczyt, bez zapisu przez `DictionaryEntryInput`) |
| "kategoria leada Kampania wiosenna" | `categoryId` | `findByName($client->dictionaries()->leadCategories(), 'Kampania wiosenna')` |
| "otaguj leada jako VIP" | id tagu do `leadTagIds` | `findByName($client->dictionaries()->leadTags(), 'VIP')` |
| "dlaczego lead odpadl" (powod dyskwalifikacji) | `statusChangeReasonId` | `leadStatusChangeReasons($leadStatusId)` - sprawdz `noteRequired` |
| "szansa stracona, bo cena" | `statusChangeReasonId` | `pipelineStatusChangeReasons(2, $funnelId)` |

## Scenariusz flagowy: rozwiazanie id statusu, a gdy brak - dodanie wpisu

Polecenie uzytkownika: *"Ustaw status zgloszenia na 'Oczekuje na klienta'.
Jesli takiego statusu nie ma, dodaj go."*

To typowy przeplyw: najpierw szukasz id po nazwie, a dopiero gdy slownik go nie
ma, zakladasz wpis. Nigdy nie zgadujesz id ani nie tworzysz duplikatu na slepo.

```php
use TillioCrm\Api\Dto\DictionaryEntryInput;

$wanted = 'Oczekuje na klienta';

// Krok 1: sprobuj znalezc istniejacy status po nazwie.
// findByName() z ai_integration.md zwraca ?int (null gdy brak dopasowania).
$statusId = findByName($client->dictionaries()->ticketStatuses(), $wanted);

// Krok 2: gdy statusu nie ma, zaloz go. createTicketStatus zwraca WriteResult.
if ($statusId === null) {
    $result = $client->dictionaries()->createTicketStatus(new DictionaryEntryInput(
        name: $wanted,
        color: '#f0ad4e',   // opcjonalnie - kolor etykiety
    ));
    // WriteResult->id niesie id nowego wpisu (albo trafionego duplikatu).
    $statusId = $result->id;

    // Ciche korekty normalizacji - pokaz uzytkownikowi, jesli sa.
    foreach ($result->warnings as $warning) {
        echo "Ostrzezenie slownika: " . (is_string($warning) ? $warning : json_encode($warning)) . "\n";
    }
    echo "Dodano status zgloszenia '{$wanted}' (#{$statusId}).\n";
} else {
    echo "Status '{$wanted}' juz istnieje (#{$statusId}).\n";
}

// Krok 3: id gotowe do uzycia w innym playbooku (np. aktualizacja zgloszenia).
// Tu zwracamy je uzytkownikowi albo przekazujemy dalej.
```

Co zwrocic uzytkownikowi: id statusu i informacje, czy zostal znaleziony, czy
dopiero utworzony. Gdy tworzysz wpis, pokaz ewentualne `->warnings`.

## Warianty

### Dodanie etapu do lejka sprzedazy (probability)

```php
use TillioCrm\Api\Dto\ProcessStageInput;

// Najpierw znajdz lejek po nazwie wsrod struktur zlozonych.
$funnelId = null;
foreach ($client->dictionaries()->pipelineFunnels() as $funnel) {
    if (mb_strtolower((string) $funnel->name) === mb_strtolower('Sprzedaz B2B')) {
        $funnelId = $funnel->id;
        break;
    }
}
if ($funnelId === null) {
    throw new RuntimeException('Nie znaleziono lejka "Sprzedaz B2B" - dopytaj albo zaloz lejek.');
}

// probability i requiredFields sa sensowne TYLKO w etapach lejkow.
$client->dictionaries()->createPipelineStage($funnelId, new ProcessStageInput(
    name: 'Negocjacje',
    probability: 60,
    order: 3,
    requiredFields: ['amount', 'closeDate'],   // API >= 2.24.0
));
```

### Dodanie statusu do procesu leadowego (type)

```php
use TillioCrm\Api\Dto\ProcessStageInput;

// leadProcesses() zwraca PROCESY (mimo trasy /lead/statuses).
$processId = 12;   // id procesu leadowego z leadProcesses()

// type jest sensowne TYLKO w statusach procesow leadowych.
$client->dictionaries()->createLeadStatus($processId, new ProcessStageInput(
    name: 'Zakwalifikowany',
    type: 'qualified',
));
```

### Dodanie terminu platnosci (days zamiast name)

```php
use TillioCrm\Api\Dto\DictionaryEntryInput;

// Termin platnosci opisuje sie liczba DNI, nie nazwa. isDefault ustawia domyslny.
$client->dictionaries()->createServicePaymentTerm(new DictionaryEntryInput(
    days: 14,
    isDefault: false,
));
```

### Przeglad calego slownika (bez zapisu)

```php
// Proste slowniki nie maja paginacji ani filtrow - zwracaja pelna liste.
foreach ($client->dictionaries()->contractorStatuses() as $entry) {
    $final = $entry->isFinal === true ? ' [koncowy]' : '';
    echo "{$entry->id}: {$entry->name}{$final}\n";
}

// Waluty to lista stringow, nie DictionaryEntry.
foreach ($client->dictionaries()->currencies() as $code) {
    echo "waluta: {$code}\n";
}
```

## Pulapki

- **Nie kazdy slownik da sie zapisywac.** Tylko-do-odczytu sa m.in.
  `contractorTypes`, `ticketSources`, `userStatuses`, `userPermissions`,
  `serviceStatuses`, `serviceBillingPeriods`, `calendarTypes`, `currencies`.
  Sprawdz kolumne "zapis" w katalogu wyzej, zanim zaproponujesz dodanie wpisu.
- **`findByName()` zwraca null przy braku dopasowania.** Nie interpretuj null
  jako id. Albo zaloz wpis (gdy slownik zapisywalny), albo dopytaj uzytkownika -
  nigdy nie wstawiaj liczby z glowy do pola `*Id`.
- **`ProcessStageInput`: `probability` tylko w lejkach, `type` tylko w leadach.**
  Podanie `probability` do etapu zgloszenia albo `type` do etapu lejka nie ma
  sensu - CRM je zignoruje albo odrzuci.
- **`leadProcesses()` zwraca PROCESY, nie statusy**, mimo trasy
  `GET /v2/lead/statuses`. Nazwa metody idzie za typem wyniku (`LeadProcess`).
- **Aktywnosc procesu i lejka: `isActive` (API >= 2.23.0).** `TicketProcessInput`,
  `PipelineFunnelInput` i `LeadProcessInput` przyjmuja `isActive` - te sama nazwe
  co odczyt. Stare `active` dziala do API 3.0.0 i tylko ono dziala na instancji
  < 2.23.0. Oba naraz to 422 `body.conflictingFields`.
- **Struktury zlozone maja wlasne input-DTO.** Sam proces/lejek/role zapisujesz
  odpowiednio `TicketProcessInput`/`PipelineFunnelInput`/`LeadProcessInput`/
  `UserRoleInput`, a NIE `DictionaryEntryInput`. Etapy zawsze `ProcessStageInput`.
- **Terminy platnosci opisuje `days`, nie `name`.** `createServicePaymentTerm`
  wymaga `days` (0-365).
- **Tagi zadan bez `#`.** `createTaskTag(new DictionaryEntryInput(name: 'pilne'))`
  - CRM sam doda `#`.
- **Slowniki nie maja paginacji.** Zwracaja pelne listy - nie szukaj tu
  `iterate()` ani filtrow jak w zasobach CRM.
- **Proces z etapami zapisuje sie w calosci albo wcale** (API >= 2.14.0).
  `createTicketProcess()`/`createPipelineFunnel()`/`createLeadProcess()` z blednym
  etapem daja 422 z bledami WSZYSTKICH etapow i nic nie zapisuja. Gdy CRM odmowi
  zapisu poprawnego etapu, 422 `process.partialCreate` podaje id procesu i etapow,
  ktore juz powstaly - nie zakladaj procesu drugi raz, dopisz brakujace etapy.
  Na starszej instancji proces i poprawne etapy zostawaly mimo bledu.
- **Powodow zmiany statusu leada, kategorii i tagow leada nie zalozysz z API.** To
  slowniki TYLKO do odczytu - powstaja w panelu CRM (powody wygranej i przegranej
  SZANSY - od API 2.23.0 juz tak, patrz katalog wyzej). Gdy `findByName()` nic nie
  znajdzie, dopytaj uzytkownika albo popros o dodanie pozycji w CRM; nie probuj
  wysylac nazwy zamiast id.
- **Powod musi pasowac do statusu.** Leadowy nalezy do jednego statusu
  KONCZACEGO (`leadStatusId`), a powod szansy do statusu 2 albo 3 i do lejka
  (albo jest wspolny, `pipelineFunnelId === null`). Powod z innego zestawu to
  422 - filtruj slownik parametrami, nie recznie po nazwie.
- **`noteRequired` to warunek twardy.** Zmiana z takim powodem bez notatki konczy
  sie 422; sprawdz flage ZANIM wywolasz `changeStatus()`.
- **`calendarTypes()` wymaga API >= 2.2.0.** Na starszej instancji trasa nie
  istnieje - sprawdz `health()['version']` albo obsluz `ServiceUnavailableException`.
