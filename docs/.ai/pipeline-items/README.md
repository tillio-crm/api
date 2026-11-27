# Playbook: Szanse sprzedaży (pipeline-items)

Realizacja poleceń użytkownika dotyczących szans sprzedaży (pozycji w lejkach):
zakładanie szansy dla kontrahenta, kwota i waluta, lejek i etap, opiekun,
prawdopodobieństwo, przypięte kontakty, przesuwanie po etapach, zamykanie
(wygrana/stracona), notatka pod szansą, odczyt z kontrahentem, filtry i wykrywanie
usuniętych szans. Pisane dla asystenta AI - zakłada wspólne
wzorce z [ai_integration.md](../ai_integration.md) (zwłaszcza `resolveUserId()`,
`findByName()`, opis `WriteResult` i "Złotą zasadę: nie zgaduj id").

## Pola

Szansę zapisuje się przez `PipelineItemInput` (named arguments, `null` = nie
wysyłaj pola). Źródło prawdy: `src/Dto/PipelineItemInput.php`. Poniżej KAŻDE pole
zapisu i po co jest.

| pole | typ | po co (i skąd wziąć wartość) |
|---|---|---|
| `name` | string | nazwa szansy - WYMAGANE przy tworzeniu; krótki opis, np. "Wdrozenie CRM - Acme" |
| `pipelineStageId` | int | ETAP w lejku - WYMAGANE przy tworzeniu; z `dictionaries()->pipelineFunnels()`, wybierz lejek i weź `->id` jego etapu (`->stages[]->id`), nie id lejka. Ustawiane TYLKO przy tworzeniu - potem `changeStage()` |
| `contractorId` | int | kartoteka kontrahenta, którego dotyczy szansa - WYMAGANE przy tworzeniu; z `contractors()->list(['name' => ...])`. Ustawiane TYLKO przy tworzeniu |
| `note` | string | opis/notatka szansy |
| `amount` | string | wartość szansy jako string dziesiętny, np. `'12000.00'` (NIE float - patrz Pułapki) |
| `currency` | string | waluta kwoty, np. `'PLN'` |
| `closeDate` | string | planowana data zamknięcia (ISO 8601) |
| `probability` | int | prawdopodobieństwo wygranej w procentach (0-100); często wynika z etapu lejka, można nadpisać |
| `ownerUserId` | int | opiekun szansy; z `resolveUserId($client, imie, nazwisko)` |
| `pipelineStatusId` | int | status szansy: `1` = aktywna, `2` = stracona, `3` = wygrana. Ustawiane TYLKO przy tworzeniu - potem `changeStatus()` |
| `contactIds` | list<int> | osoby kontaktowe przypięte do szansy (API >= 2.15.0, najwyżej 50); WYŁĄCZNIE kontakty jej kontrahenta - obcy kontakt to 422 na `contactIds`. W `update()` to KOMPLETNA lista docelowa (`[]` odpina wszystkie) |
| `customField` | array<string,mixed> | wartości pól niestandardowych, mapa `klucz => wartosc`; klucze z `customFields()` |
| `createdAt` | string | data utworzenia przy imporcie historycznym (ISO 8601); pomiń dla bieżących szans |
| `creatorUserId` | int | autor przy imporcie historycznym; z `resolveUserId()`. Ustawiane TYLKO przy tworzeniu |

Odczyt (`PipelineItem`, `src/Dto/PipelineItem.php`) niesie pola, których
`PipelineItemInput` NIE przyjmuje - ustawia je CRM. Najważniejsze różnice:

| pole odczytu | typ | znaczenie |
|---|---|---|
| `closerUserId` | ?int | kto zamknął szansę |
| `realCloseDate` | ?string | faktyczna data zamknięcia (vs planowana `closeDate`) |
| `lostReason` | ?string | powód przegranej |
| `externalId` | ?string | identyfikator z systemu zewnętrznego |
| `leadId` | ?int | lead, z którego powstała szansa (patrz playbook leads) |
| `contactIds` | list<int> | kontakty przypięte do szansy, w kolejności z panelu (to samo pole przyjmuje zapis) |
| `pipelineFunnelId` | ?int | lejek szansy (API >= 2.17.0) - wynika z etapu i zmienia się razem z nim (`changeStage()`); też filtr listy. Nie trzeba go już wyliczać z `pipelineFunnels()` |
| `url` | ?string | link "otwórz w CRM" do karty szansy (API >= 2.17.0) - do powiadomień dla ludzi; nie sklejaj adresu sam |
| `contractor` | ?Contractor | kontrahent szansy (nazwa, NIP, telefon, e-mail, domena, `customField`), WYŁĄCZNIE przy `include=contractor` (API >= 2.17.0); bez tego parametru zawsze `null` |
| `services` | ?list<PipelineItemService> | usługi dopięte do szansy (pozycja katalogu `catalogId`/`catalogName`, `payValue`, `currency`, `billingPeriodId`, `agreementMonths`, pola niestandardowe pozycji w `customField`; przeniesione do usług kontrahenta z `transferred` i `serviceId`), WYŁĄCZNIE przy `include=services` (API >= 2.27.0) |
| `products` | ?list<PipelineItemProduct> | produkty dopięte do szansy (`productId`, `name`, `sku`, `measure`, `quantity`, `price`, `currency`; przeniesione do zamówienia z `transferred` i `orderId`), WYŁĄCZNIE przy `include=products` (API >= 2.27.0) |
| `updatedAt` | ?string | znacznik ostatniej zmiany |
| `lastActivityAt` | ?string | ostatnia aktywność na szansie (API >= 2.22.0) |
| `lastDoneTaskAt`, `nextTaskAt`, `tasksCount`, `tasksDoneCount`, `tasksUndoneCount`, `servicesCount`, `servicesTotal`, `productsCount`, `productsTotal`, `lastNoteAt`, `notesCount`, `phoneNotesCount`, `emailNotesCount`, `meetingNotesCount` | ?string / ?int | zadania, usługi i produkty (liczba i suma - kwoty jako string dziesiętny) oraz notatki szansy (API >= 2.23.0). CRM wylicza je w tle (hurtownia danych), więc mogą chwilę odstawać od bieżącego stanu; `null` = brak danych albo instancja < 2.23.0 |

## Model danych w skrócie

Szansa tworzy się przez `PipelineItemInput`. Przy tworzeniu API WYMAGA trzech pól:

- `name` (string) - nazwa szansy,
- `pipelineStageId` (int) - etap w lejku,
- `contractorId` (int) - kartoteka kontrahenta.

Konsekwencja dla Ciebie: użytkownik poda nazwę firmy i nazwę lejka/etapu, nie id.
Twoje dwa pierwsze kroki to zawsze zamiana nazwy kontrahenta na `contractorId`
oraz nazwy etapu (w wybranym lejku) na `pipelineStageId`.

Metody zasobu: `create(PipelineItemInput)`, `update(int $id, PipelineItemInput)`,
`get(int $id, array $include = [])`, `list(array $filters)`, `iterate(array $filters)`,
od API 2.15.0 `changeStage(int $id, int $pipelineStageId)` i
`changeStatus(int $id, int $pipelineStatusId, ?int $statusChangeReasonId, ?string $note)`,
a od API 2.17.0 `createNote(int $pipelineItemId, NoteInput)` (notatka pod szansą).
NIE ma metody `upsert` - szansa nie ma wbudowanego wykrywania duplikatów.

## Mapowanie intencji użytkownika na dane API

| Użytkownik mówi | Potrzebujesz | Skąd wziąć |
|---|---|---|
| "szansa 'Wdrozenie CRM'" | `name` | tekst polecenia |
| "dla kontrahenta Acme" | `contractorId` | `contractors()->list(['name' => 'Acme', 'limit' => 1])->first()` |
| "w lejku Sprzedaz, etap Oferta" | `pipelineStageId` | `pipelineFunnels()`, wybierz lejek "Sprzedaz", w nim etap "Oferta" -> `->id` etapu |
| "wartość 12 tys. zł" | `amount`, `currency` | `amount: '12000.00'` (string), `currency: 'PLN'` |
| "opiekun Anna Nowak" | `ownerUserId` | `resolveUserId($client, 'Anna', 'Nowak')` |
| "zamknięcie do końca września" | `closeDate` | policz datę, sformatuj ISO 8601 (`DATE_ATOM`) |
| "szansa 60% pewna" | `probability` | `probability: 60` (0-100) |
| "przypnij do szansy Jana Kowalskiego" | `contactIds` | `contacts()->list(['contractorId' => ..., 'lastName' => 'Kowalski'])`; w `update()` podaj KOMPLET kontaktów |
| "przesuń na etap Negocjacje" | `changeStage($id, $stageId)` | etap z `pipelineFunnels()`; NIE przez `update()` |
| "wygrana" / "straciliśmy, bo cena" | `changeStatus($id, 3)` / `changeStatus($id, 2, $reasonId, $note)` | powód z `pipelineStatusChangeReasons($statusId, $funnelId)` |
| "dopisz notatkę do szansy" | `createNote($id, NoteInput)` | typ z `dictionaries()->noteTypes()`; kontrahenta NIE podajesz - API bierze go z szansy |
| "szanse z lejka Sprzedaż" | filtr `pipelineFunnelId` | id lejka z `pipelineFunnels()` (API >= 2.17.0) |
| "pokaż szanse z danymi firm" | `list(['include' => 'contractor'])` | kontrahent w `$item->contractor`, bez osobnego zapytania na szansę |

## Scenariusz flagowy: szansa dla kontrahenta w konkretnym lejku

Polecenie użytkownika: *"Załóż szansę 'Wdrozenie CRM - Acme' dla kontrahenta
Acme, lejek 'Sprzedaz', etap 'Oferta', wartość 12000 PLN, opiekun Anna Nowak."*

Twój tok postępowania:

1. Wyłuskaj z polecenia: nazwę szansy, kontrahenta, lejek, etap, kwotę, opiekuna.
2. Rozwiąż kontrahenta na `contractorId` (odpytując `contractors()`); przy braku
   trafienia PRZERWIJ i dopytaj albo zaproponuj założenie kartoteki.
3. Znajdź lejek po nazwie, a w nim etap po nazwie -> `pipelineStageId`; przy braku
   dopasowania dopytaj, nie zgaduj id.
4. Rozwiąż opiekuna na `ownerUserId`.
5. Utwórz szansę (kwota jako string dziesiętny) i zwróć potwierdzenie z id.

```php
use TillioCrm\Api\Dto\PipelineItemInput;

// Krok 1: dane z polecenia (Ty je wyłuskujesz z tekstu użytkownika).
$name       = 'Wdrozenie CRM - Acme';
$funnelName = 'Sprzedaz';
$stageName  = 'Oferta';
$amount     = '12000.00';   // string dziesiętny, NIE float
$currency   = 'PLN';

// Krok 2: kontrahent - rozwiąż nazwę na id, nie zgaduj.
$contractor = $client->contractors()->list(['name' => 'Acme', 'limit' => 1])->first();
if ($contractor === null) {
    // Bez kartoteki nie ma szansy - dopytaj albo zaproponuj zalozenie kontrahenta.
    throw new RuntimeException('Nie znaleziono kontrahenta Acme - dopytaj albo zaloz kartoteke.');
}

// Krok 3: lejek i etap. pipelineFunnels() zwraca lejki {id, name, stages[...]};
// wybieramy lejek po nazwie, a w nim ETAP po nazwie. pipelineStageId to id ETAPU
// (stage->id), a nie id lejka.
$pipelineStageId = null;
foreach ($client->dictionaries()->pipelineFunnels() as $funnel) {
    if (mb_strtolower((string) $funnel->name) !== mb_strtolower($funnelName)) {
        continue;
    }
    foreach ($funnel->stages as $stage) {
        if (mb_strtolower((string) $stage->name) === mb_strtolower($stageName)) {
            $pipelineStageId = $stage->id;
            break 2;
        }
    }
}
if ($pipelineStageId === null) {
    // Lejek albo etap spoza słownika tej instancji - dopytaj, nie wstawiaj losowego id.
    throw new RuntimeException("Nie znaleziono etapu '{$stageName}' w lejku '{$funnelName}' - dopytaj uzytkownika.");
}

// Krok 4: opiekun szansy.
$ownerUserId = resolveUserId($client, 'Anna', 'Nowak');

// Krok 5: utworzenie szansy. Wymagane name + pipelineStageId + contractorId - mamy je.
// create() zwraca WriteResult: ->id (id szansy), ->created, ->warnings.
$result = $client->pipelineItems()->create(new PipelineItemInput(
    name:            $name,
    pipelineStageId: $pipelineStageId,
    contractorId:    $contractor->id,
    amount:          $amount,
    currency:        $currency,
    ownerUserId:     $ownerUserId,
));

// Potwierdzenie dla użytkownika:
echo "Utworzono szanse #{$result->id}: {$name} ({$amount} {$currency}).\n";
```

Co zwrócić użytkownikowi: numer szansy (`$result->id`), nazwę, kwotę i etap.
`WriteResult` niesie też `->warnings` (ciche korekty normalizacji) - jeśli
niepuste, pokaż je użytkownikowi.

## Warianty

### Odczyt i filtrowanie listy

```php
// Szanse jednego kontrahenta - filtry wg kontraktu zasobu PipelineItems.
$page = $client->pipelineItems()->list([
    'contractorId' => 42,
    'limit'        => 50,
]);
foreach ($page as $item) {
    echo "#{$item->id} {$item->name} ({$item->amount} {$item->currency})\n";
}
```

Dostępne filtry (komplet wg kontraktu): `contractorId`, `contactId` (szanse
z tą osobą przypiętą, API >= 2.15.0), `pipelineStageId`, `pipelineStatusId`,
`pipelineFunnelId` (lejek, API >= 2.17.0), `ownerUserId`, `name`, `id`,
`creatorUserId`, `closerUserId`, `currency`, `probability`, `note`, `externalId`,
`leadId`, `updatedAfter`/`updatedBefore`, `createdAfter`/`createdBefore`,
`customField[klucz]`, `include` (`contractor` od API 2.17.0, `services`
i `products` od API 2.27.0; CSV albo lista), `sort`/`sortDir`,
`page`/`limit`. Filtry po liczbie całkowitej przyjmują od API 2.17.0 listę do 100
wartości (`['ownerUserId' => [7, 8]]`). Do pełnego przebiegu wszystkich stron
użyj `iterate()` (wymusza `sort=id` - patrz [queries](../queries/README.md)).

### Szanse z danymi kontrahenta jednym zapytaniem (API >= 2.17.0)

```php
// include=contractor osadza kontrahenta (kształt z contractors()->list(): z customField,
// bez adresów) w każdej szansie strony - bez osobnego contractors()->get() na szansę.
foreach ($client->pipelineItems()->iterate(['pipelineFunnelId' => 2, 'include' => 'contractor']) as $item) {
    $company = $item->contractor;   // null = kontrahenta już nie ma w CRM
    echo "#{$item->id} {$item->name} - " . ($company?->name ?? 'brak kontrahenta') . " ({$item->url})\n";
}

// Jedna szansa z kontrahentem.
$item = $client->pipelineItems()->get(7, include: ['contractor']);
```

### Usługi i produkty dopięte do szansy (API >= 2.27.0)

```php
// include=services,products - pozycje szansy, dla całej strony jednym zapytaniem.
$item = $client->pipelineItems()->get(425, include: ['services', 'products']);
foreach ($item->services ?? [] as $service) {
    // Pozycja katalogu decyduje np. o tym, które dokumenty dołączyć do umowy.
    echo "{$service->catalogName}: {$service->payValue} {$service->currency}, "
        . "okres {$service->billingPeriodId}, umowa {$service->agreementMonths} mies.\n";
    $service->customField;      // parametry wpisane przy tej usłudze na szansie
    if ($service->transferred) {
        $service->serviceId;    // usługa kontrahenta, do której pozycja przeszła
    }
}
foreach ($item->products ?? [] as $product) {
    echo "{$product->name} ({$product->sku}) x {$product->quantity} {$product->measure} po {$product->price}\n";
}
```

`payPercent` to wartość płatności procentowej (okres rozliczeniowy „Procentowo”),
NIE rabat. Ilości, rabatu i stawki VAT pozycji usługi CRM nie prowadzi - jeśli
firma ich potrzebuje, trzyma je w polach niestandardowych usług (`customField`).

### Czy znane szanse jeszcze istnieją (API >= 2.17.0)

CRM kasuje szanse bez śladu, więc usunięcie widać wyłącznie jako brak rekordu
w odpowiedzi. Sprawdzaj paczką id, nie `get()` po jednej (każde `get()` na
usuniętej szansie to 404 i osobny round-trip):

```php
use TillioCrm\Api\QueryBuilder;

$deleted = [];
foreach (array_chunk($knownIds, QueryBuilder::MAX_LIST_VALUES) as $chunk) {
    $found = [];
    foreach ($client->pipelineItems()->list(['id' => $chunk, 'limit' => QueryBuilder::MAX_LIST_VALUES]) as $item) {
        $found[] = $item->id;
    }
    array_push($deleted, ...array_diff($chunk, $found));
}
// Szansa ze statusem "Usunięta" też znika z listy - wynik jest spójny.
```

### Notatka pod szansą (API >= 2.17.0)

```php
use TillioCrm\Api\Dto\NoteInput;

// Kontrahenta API bierze z szansy. Notatka wisi na nim i jest przypięta do szansy
// (w odczycie Note::$pipelineId) - widać ją na osi czasu firmy i szansy.
$result = $client->pipelineItems()->createNote(7, new NoteInput(
    noteTypeId: findByName($client->dictionaries()->noteTypes(), 'Rozmowa telefoniczna'),
    title:      'Ustalenia po demo',
    body:       '<p>Klient prosi o ofertę na 20 licencji.</p>',
));
echo "Dodano notatke #{$result->id} do szansy #7.\n";
```

### Przesunięcie szansy na inny etap (API >= 2.15.0)

Etapu NIE zmienia się przez `update()` - PUT odbija `pipelineStageId` błędem 422
`body.fieldNotUpdatable`. CRM prowadzi historię etapów (czas spędzony na każdym),
dobiera prawdopodobieństwo z nowego etapu i przy zmianie lejka przepina
przypisania pól niestandardowych, więc jest na to osobna metoda.

```php
// Etap z INNEGO lejka jest dozwolony - szansa przechodzi do tego lejka.
$result = $client->pipelineItems()->changeStage(7, $stageId);

// Etap może wymagać wypełnionych pól - wtedy 422 body.requiredFieldsMissing
// z ich listą w komunikacie (pola niestandardowe jako customField[<klucz>]).
// Uzupełnij je zwykłym update() i powtórz zmianę etapu.
foreach ($result->warnings as $field => $warning) {
    echo "Ostrzezenie {$field}: " . (is_string($warning) ? $warning : json_encode($warning)) . "\n";
}

// Do zwykłej korekty danych (kwota, opiekun) używaj update() normalnie:
$client->pipelineItems()->update(7, new PipelineItemInput(
    amount:      '15000.00',
    ownerUserId: resolveUserId($client, 'Piotr', 'Wisniewski'),
));
```

### Zamknięcie szansy: wygrana, stracona, ponowne otwarcie (API >= 2.15.0)

```php
// 3 = wygrana, 2 = stracona, 1 = ponowne otwarcie. Przy zamknięciu CRM zapisuje
// realCloseDate i closerUserId; przy ponownym otwarciu je zeruje.
$client->pipelineItems()->changeStatus(7, 3);

// Powód i notatkę przyjmują TYLKO statusy 2 i 3. Powód musi należeć do tego
// statusu i do lejka szansy albo być wspólny (pipelineFunnelId === null).
$reasons = $client->dictionaries()->pipelineStatusChangeReasons(2, $funnelId);
$reason = null;
foreach ($reasons as $candidate) {
    if ($candidate->active === true && mb_strtolower((string) $candidate->name) === mb_strtolower('Cena')) {
        $reason = $candidate;
        break;
    }
}

$client->pipelineItems()->changeStatus(
    7,
    2,
    $reason?->id,
    $reason?->noteRequired === true ? 'Klient wybral tansza oferte.' : null,
);

// Ponowne otwarcie: powód i notatka to tu 422 - podajesz sam status.
$client->pipelineItems()->changeStatus(7, 1);
```

### Kontakty przypięte do szansy (API >= 2.15.0)

```php
use TillioCrm\Api\Dto\PipelineItemInput;

// Wyłącznie osoby kontrahenta szansy - obcy kontakt to 422 na contactIds.
// W update() lista ZASTĘPUJE dotychczasową, więc dopisując kogoś, podaj komplet.
$item = $client->pipelineItems()->get(7);
$client->pipelineItems()->update(7, new PipelineItemInput(
    contactIds: [...$item->contactIds, $contactId],
));

// Pusta lista odpina wszystkich.
$client->pipelineItems()->update(7, new PipelineItemInput(contactIds: []));

// Szanse jednej osoby: filtr contactId na liście.
$page = $client->pipelineItems()->list(['contactId' => $contactId]);
```

### Powiązania: jak inne encje wskazują szansę

Ta sama szansa jest adresowana różnymi nazwami pól w innych zasobach (to kontrakt,
nie literówka):

- `pipelineItemId` w `TaskInput` (zadanie powiązane z szansą; od API 2.13.0 także
  w odczycie `Task` i jako filtr `tasks()->list(['pipelineItemId' => ...])`),
- `pipelineId` w notatce (`Note`),
- `salesPipelineId` w leadzie (`Lead`) i dokumencie (`GeneratedDocument`).

Wszystkie znaczą id pozycji lejka, czyli `PipelineItem->id`.

## Pułapki

- **Trzy pola wymagane przy tworzeniu.** Brak `name`, `pipelineStageId` albo
  `contractorId` = 422. Rozwiąż kontrahenta i etap ZANIM wywołasz `create()`.
- **`pipelineStageId` to ETAP, nie lejek.** `pipelineFunnels()` zwraca lejki
  z zagnieżdżonymi etapami (`->stages`); wysyłasz id konkretnego etapu
  (`stage->id`), nie id lejka. Podanie id lejka da 422 albo trafienie w zły etap.
- **`amount` jako string dziesiętny.** Wysyłaj `'12000.00'`, nie `12000` ani
  `12000.0` jako float - kwoty jadą i wracają jako stringi, żeby nie tracić
  groszy na zaokrągleniach.
- **`pipelineStageId`/`contractorId`/`pipelineStatusId`/`creatorUserId` tylko
  przy tworzeniu.** W PUT dają 422 `body.fieldNotUpdatable`; od zmiany etapu
  i statusu są `changeStage()` i `changeStatus()` (API >= 2.15.0).
- **Powód zmiany statusu musi pasować do statusu I lejka.** Powód innego statusu,
  innego lejka albo nieaktywny to 422; przy ponownym otwarciu (status 1) powód
  i notatka też są odrzucane. Bierz je zawsze z
  `dictionaries()->pipelineStatusChangeReasons($statusId, $funnelId)`.
- **`contactIds` to kontakty KONTRAHENTA szansy.** Kontakt spoza jego kartoteki
  to 422; `update()` wymienia całą listę, `[]` odpina wszystkich.
- **Brak upsert - brak wykrywania duplikatów.** Dwa `create()` dadzą dwie
  szanse. Chcesz uniknąć duplikatu - najpierw `list(['contractorId' => ..., 'name' => ...])`.
- **Nie zgaduj `contractorId` ani `ownerUserId`.** Rozwiąż nazwę na id przez
  odczyt; przy zerze/wielu trafieniach dopytaj, nie wybieraj pierwszego z brzegu.
- **Odczyt vs zapis.** `PipelineItem` (odczyt) ma pola nieobecne w input
  (`closerUserId`, `realCloseDate`, `lostReason`, `externalId`, `leadId`,
  `pipelineFunnelId`, `url`, `updatedAt`) - ustawia je CRM. Lejek zmienia się
  wyłącznie razem z etapem (`changeStage()`).
- **`contractor` tylko z `include=contractor`.** Bez tego parametru pole jest
  zawsze `null` - nie wnioskuj z tego, że szansa nie ma kontrahenta. Starsza
  instancja (< 2.17.0) odrzuci `include` błędem 400.
- **`services`/`products` tylko z `include` (API >= 2.27.0).** Bez parametru są
  `null` (nie pytano), pusta lista = szansa bez pozycji. Liczniki `servicesCount`/
  `productsCount` z hurtowni CRM bywają nieaktualne - przy decyzjach (np. które
  dokumenty dołączyć) bierz listy, nie liczniki. Pozycje przeniesione
  (`transferred`) też są na liście.
- **Notatka pod szansą: bez `pipelineItemId` w `NoteInput`.** Szansę wskazuje
  ścieżka `createNote($id, ...)`, a pole w body to 422. `contactIds` i `serviceId`
  muszą należeć do kontrahenta szansy; usunięta szansa to `NotFoundException`.
- **Lista id najwyżej 100 wartości.** Więcej, pusta lista albo element niebędący
  liczbą - SDK rzuca `InvalidFilterException`, zanim żądanie wyjdzie. Dziel paczki
  przez `array_chunk($ids, QueryBuilder::MAX_LIST_VALUES)`.
- **`create()` zwraca `WriteResult`** (`->id`, `->created`, `->warnings`), nie
  samo id. Szczegóły: sekcja "Co zwracają zapisy" w
  [ai_integration.md](../ai_integration.md).
