# Playbook: Zgloszenia (tickets)

Realizacja polecen uzytkownika dotyczacych zgloszen (ticketow): zakladanie,
przypisywanie opiekuna, powiazania z kontrahentem i usluga oraz prowadzenie
watku wiadomosci (odpowiedzi dla klienta). Pisane dla asystenta AI - zaklada
wspolne wzorce z [ai_integration.md](../ai_integration.md) (zwlaszcza
`resolveUserId()`, `findByName()`, `WriteResult` oraz "Zlota zasada: nie zgaduj id").

## Model danych w skrocie

Zgloszenie tworzy sie przez `TicketInput`. Przy tworzeniu API WYMAGA tylko
`title` (string). Reszta jest opcjonalna. Wiadomosc w watku tworzy sie przez
`TicketMessageInput` i WYMAGA `text`; jej `visibility` to `public` (korespondencja
z klientem, domyslnie) albo `internal` (komentarz wewnetrzny zespolu, tylko w CRM).
Obie wartosci dzialaja od API 2.35.0 - na starszym API `internal` to 422,
a `public` zapisywalo sie w CRM jak komentarz wewnetrzny (patrz Pulapki).
Wiadomosc `public` w zgloszeniu z panelem klienta (`clientPanelUrl`) klient
widzi w panelu. Pliki dodaje `addAttachment()` - do zgloszenia albo do wiadomosci.

Klluczowa konsekwencja: status, etap i zrodlo zgloszenia (`ticketStatusId`,
`ticketStageId`, `ticketSourceId`) API przyjmuje TYLKO przy tworzeniu. Po
utworzeniu zmienia je proces obslugi zgloszen, a nie goly `update()` (PUT te
pola odrzuca). Etap (`ticketStageId`) to etap w konkretnym procesie - liste
procesow z ich etapami daje `dictionaries()->ticketProcesses()`.

Pelna lista pol input-DTO: `src/Dto/TicketInput.php` i
`src/Dto/TicketMessageInput.php`.

## Pola

### `TicketInput` (tworzenie i aktualizacja zgloszenia)

| pole | typ | po co |
|---|---|---|
| `title` | string | tytul zgloszenia. WYMAGANE przy tworzeniu. |
| `description` | string | tresc/opis zgloszenia. |
| `priority` | int | priorytet: `0` = standard, `1` = wysoki, `2` = najwyzszy (API >= 2.15.0). Inna liczba to 422 - nie zgaduj skali. |
| `ownerUserId` | int | opiekun (osoba prowadzaca zgloszenie). Id przez `resolveUserId()`. |
| `email` | string | adres nadawcy spoza CRM - pozwala powiazac zgloszenie z osoba bez kartoteki. |
| `contractorId` | int | kontrahent, ktorego dotyczy zgloszenie. Id przez `contractors()->list(['name' => ...])`. |
| `contactId` | int | osoba kontaktowa u kontrahenta. Id przez `contacts()` danego kontrahenta. |
| `serviceId` | int | usluga powiazana ze zgloszeniem. Id przez `services()->list([...])` (patrz playbook uslug). |
| `resolutionAt` | string | termin rozwiazania (SLA), ISO 8601 z offsetem strefy. |
| `endedAt` | string | data zamkniecia zgloszenia, ISO 8601. |
| `open` | bool | czy zgloszenie jest otwarte. |
| `ticketStatusId` | int | status zgloszenia. TYLKO przy tworzeniu. Id przez `dictionaries()->ticketStatuses()`. |
| `ticketStageId` | int | etap w procesie obslugi. TYLKO przy tworzeniu. Id ze `stages` procesu z `dictionaries()->ticketProcesses()`. |
| `ticketSourceId` | int | zrodlo zgloszenia (np. e-mail, telefon). TYLKO przy tworzeniu. Id przez `dictionaries()->ticketSources()`. |
| `createClientPanel` | bool | zaloz panel klienta dla tego zgloszenia. TYLKO przy tworzeniu. |
| `customField` | array | wartosci pol niestandardowych (klucz => wartosc). Definicje przez `customFields()`. |
| `createdAt` | string | data utworzenia przy imporcie historycznym, ISO 8601. |
| `creatorUserId` | int | autor zgloszenia. TYLKO przy tworzeniu. Id przez `resolveUserId()`. |

### `TicketMessageInput` (wiadomosc w watku)

| pole | typ | po co |
|---|---|---|
| `text` | string | tresc wiadomosci. WYMAGANE. |
| `visibility` | 'public' \| 'internal' | `public` = korespondencja z klientem, widoczna w CRM i w panelu klienta (domyslnie). `internal` = komentarz wewnetrzny, tylko w CRM. Wymaga API >= 2.35.0 (patrz Pulapki). |
| `date` | string | data wiadomosci przy imporcie historycznym, ISO 8601. |
| `creatorUserId` | int | autor-uzytkownik (odpowiedz zespolu). Bez niego i bez nadawcy autorem jest uzytkownik klucza API. Id przez `resolveUserId()`. |
| `subject` | string | temat wiadomosci (np. dla korespondencji e-mail). |
| `fromName` | string | nazwa nadawcy. Podana BEZ `creatorUserId` = wiadomosc OD KLIENTA (podpisana nadawca w CRM i w panelu). |
| `fromEmail` | string | e-mail nadawcy (jak `fromName`). |
| `contactId` | int | osoba kontaktowa, od ktorej pochodzi wiadomosc (jak `fromName`). |
| `replyToMessageId` | int | id wiadomosci, na ktora to jest odpowiedz. |

### Istotne pola odczytu (`Ticket`)

| pole | typ | po co |
|---|---|---|
| `id` | int | id zgloszenia - do watku wiadomosci i dalszych operacji. |
| `ticketStageId` | int | biezacy etap w procesie obslugi. |
| `open` / `archived` | bool | czy otwarte / zarchiwizowane (starsze instancje oddawaly "0"/"1" - `Cast::bool` to normalizuje). |
| `estimatedTime` | int | szacowany czas (ustawiany po stronie CRM, `TicketInput` go nie przyjmuje). |
| `uuId` | string | zewnetrzny identyfikator zgloszenia wg kontraktu (pole `uuId`). |
| `clientPanelUrl` | string | link do panelu klienta, jesli zalozony. |
| `lastResponseAt` | string | data ostatniej odpowiedzi liczona przez CRM (mail z CRM, wiadomosc klienta z panelu). Wiadomosci z API jej NIE zmieniaja - `null` nie znaczy pustego watku. |
| `url` | string | link do zgloszenia w CRM. |

## Mapowanie intencji uzytkownika na dane API

| Uzytkownik mowi | Potrzebujesz | Skad wziac |
|---|---|---|
| "zgloszenie 'Nie dziala logowanie'" | `title` | wprost z polecenia |
| "od kontrahenta Acme" | `contractorId` | `contractors()->list(['name' => 'Acme'])` |
| "opiekun Jan Kowalski" / "przypisz Janowi" | `ownerUserId` | `resolveUserId($client, 'Jan', 'Kowalski')` |
| "status Nowe" | `ticketStatusId` | `findByName($client->dictionaries()->ticketStatuses(), 'Nowe')` (tylko przy tworzeniu) |
| "etap Diagnoza" | `ticketStageId` | ze `stages` procesu z `dictionaries()->ticketProcesses()` (tylko przy tworzeniu) |
| "z e-maila" / "zrodlo telefon" | `ticketSourceId` | `findByName($client->dictionaries()->ticketSources(), 'Telefon')` |
| "dotyczy uslugi X" | `serviceId` | `services()->list([...])` (patrz playbook uslug) |
| "odpisz klientowi: ..." | wiadomosc `public` | `addMessage($ticketId, new TicketMessageInput(text: ..., visibility: 'public'))` |
| "dopisz wewnetrzna notatke: ..." | wiadomosc `internal` | `addMessage($ticketId, new TicketMessageInput(text: ..., visibility: 'internal'))` (API >= 2.35.0) |
| "klient napisal: ..." (wiadomosc od klienta) | wiadomosc `public` z nadawca | `new TicketMessageInput(text: ..., fromName: ..., fromEmail: ...)` BEZ `creatorUserId` |
| "dolacz plik do zgloszenia / do odpowiedzi" | upload | `addAttachment($ticketId, FileUpload::fromPath(...), messageId: $message->id)` (API >= 2.35.0) |

## Scenariusz flagowy: zgloszenie od kontrahenta z odpowiedzia dla klienta

Polecenie uzytkownika: *"Zaloz zgloszenie 'Nie dziala logowanie' dla
kontrahenta Acme, opiekun Jan Kowalski, i odpisz klientowi, ze przyjelismy
zgloszenie."*

Twoj tok postepowania:

1. Wyluskaj tytul, kontrahenta, opiekuna oraz tresc odpowiedzi.
2. Rozwiaz kontrahenta na `contractorId` i opiekuna na `ownerUserId`; jesli
   ktorykolwiek jest zerowy albo niejednoznaczny - PRZERWIJ i dopytaj.
3. Utworz zgloszenie (`title` wymagane).
4. Dodaj wiadomosc `public` do watku nowego zgloszenia - klient ja zobaczy.
5. Zwroc potwierdzenie z id zgloszenia i id wiadomosci.

```php
use TillioCrm\Api\Dto\TicketInput;
use TillioCrm\Api\Dto\TicketMessageInput;

// Krok 1: dane z polecenia (Ty je wyluskujesz z tekstu uzytkownika).
$title = 'Nie dziala logowanie';
$reply = 'Przyjelismy zgloszenie, odezwiemy sie w ciagu 24 h.';

// Krok 2: rozwiaz kontrahenta i opiekuna na id - nie zgaduj.
$contractor = $client->contractors()->list(['name' => 'Acme', 'limit' => 1])->first();
if ($contractor === null) {
    throw new RuntimeException('Nie znaleziono kontrahenta Acme - dopytaj albo zaloz kartoteke.');
}

// resolveUserId() z ai_integration.md: rzuca przy zeru/wielu trafieniach.
$ownerUserId = resolveUserId($client, 'Jan', 'Kowalski');

// Krok 3: utworzenie zgloszenia. Wymagane jest tylko title; reszta to powiazania.
// create() zwraca WriteResult: ->id (id zgloszenia), ->created, ->warnings.
$ticket = $client->tickets()->create(new TicketInput(
    title: $title,
    contractorId: $contractor->id,
    ownerUserId: $ownerUserId,
));

// Krok 4: odpowiedz w watku. 'public' = widoczna dla klienta.
$message = $client->tickets()->addMessage($ticket->id, new TicketMessageInput(
    text: $reply,
    visibility: 'public',
));

// Krok 5: potwierdzenie dla uzytkownika.
echo "Utworzono zgloszenie #{$ticket->id} dla {$contractor->name}, odpowiedz #{$message->id}.\n";
```

Co zwrocic uzytkownikowi: numer zgloszenia (`$ticket->id`), kontrahenta i opiekuna
oraz to, ze odpowiedz jest widoczna dla klienta. `WriteResult` niesie tez
`->warnings` (ciche korekty normalizacji) - jesli niepuste, pokaz je uzytkownikowi.

## Warianty

### Odczyt watku wiadomosci

```php
// Lista wiadomosci zgloszenia (bez stronicowania).
$messages = $client->tickets()->messages($ticketId);   // list<TicketMessage>
foreach ($messages as $m) {
    // $m->visibility to 'public' (korespondencja z klientem) albo 'internal'
    // (komentarz zespolu) - prawdziwa wartosc od API 2.35.0, starsze API zwracalo
    // zawsze 'public'. Odfiltruj, co pokazujesz klientowi.
    echo "[{$m->visibility}] {$m->text}\n";
}
```

### Komentarz wewnetrzny zespolu (API >= 2.35.0)

```php
// Widoczny tylko w CRM, nie trafia do panelu klienta. Autor: creatorUserId
// albo uzytkownik klucza API.
$client->tickets()->addMessage($ticketId, new TicketMessageInput(
    text: 'Klient dzwonil drugi raz, sprawa pilna.',
    visibility: 'internal',
));
```

Na API < 2.35.0 to 422 `ticket.internalMessagesUnavailable`. NIE przelaczaj
wtedy na `public` - tresc dla zespolu trafilaby do klienta. Sprawdz
`$client->health()['version']` i powiedz uzytkownikowi, ze instancja tego nie
obsluguje.

### Wiadomosc od klienta i odpowiedz w panelu klienta (API >= 2.35.0)

```php
// Wiadomosc OD KLIENTA (np. z wlasnego portalu): nadawca zamiast creatorUserId.
// W CRM i w panelu klienta jest podpisana nadawca, nie uzytkownikiem klucza.
$fromClient = $client->tickets()->addMessage($ticketId, new TicketMessageInput(
    text: 'Dosylam zrzut ekranu z bledem.',
    fromName: 'Jan Kowalski',
    fromEmail: 'jan.kowalski@przyklad.example',
));

// Gdy zgloszenie ma panel klienta, a panel wiadomosci nie przyjal, zapis w CRM
// zostaje, a powod wraca w ostrzezeniu.
if (isset($fromClient->warnings['clientPanel'])) {
    // pokaz uzytkownikowi: wiadomosc jest w CRM, klient jej w panelu nie widzi
}
```

API nie wysyla maila - wysylka to osobna operacja (`mail()`).

### Zalaczniki zgloszenia i wiadomosci (API >= 2.35.0)

```php
use TillioCrm\Api\Dto\Attachment;
use TillioCrm\Api\Transport\FileUpload;

// Plik POD wiadomoscia: przy wiadomosci public w zgloszeniu z panelem klienta
// klient widzi go takze w panelu. Limit CRM: 25 MB. Upload multipart, BEZ retry.
$upload = $client->tickets()->addAttachment(
    $ticketId,
    FileUpload::fromPath('/sciezka/zrzut-ekranu.png'),
    messageId: $fromClient->id,
);
$attachment = Attachment::fromArray($upload->data);

// Bez messageId plik laduje wprost na zgloszeniu (tylko w CRM).
$client->tickets()->addAttachment($ticketId, FileUpload::fromPath('/sciezka/umowa.pdf'));

// Wszystkie pliki zgloszenia, takze z maili i z panelu klienta.
foreach ($client->tickets()->attachments($ticketId) as $file) {
    // $file->messageId === null => plik dodany wprost do zgloszenia
    // $file->downloadUrl zyje ok. minuty - pobierz od razu przez $client->download()
}
```

### Etap zgloszenia z procesu obslugi

Etap (`ticketStageId`) nalezy do konkretnego procesu - najpierw znajdz proces,
potem jego etap. Ustawiasz go TYLKO przy tworzeniu:

```php
// Znajdz proces po nazwie i jego etap po nazwie.
$stageId = null;
foreach ($client->dictionaries()->ticketProcesses() as $process) {
    if (mb_strtolower((string) $process->name) === mb_strtolower('Obsluga standardowa')) {
        $stageId = findByName($process->stages, 'Diagnoza');   // stages to list<ProcessStage>
        break;
    }
}
if ($stageId === null) {
    throw new RuntimeException('Nie znaleziono procesu/etapu - dopytaj uzytkownika.');
}

$client->tickets()->create(new TicketInput(
    title: 'Awaria serwera',
    ticketStageId: $stageId,   // tylko przy tworzeniu; pozniej etap zmienia proces
));
```

## Pulapki

- **`title` jest wymagane.** Zgloszenie bez tytulu = 422.
- **Status/etap/zrodlo tylko przy tworzeniu.** `ticketStatusId`, `ticketStageId`,
  `ticketSourceId`, `createClientPanel`, `creatorUserId` PUT odrzuca. Po
  utworzeniu status i etap zmienia proces obslugi zgloszen, nie `update()`.
- **Widocznosc wiadomosci zalezy od wersji API.** Od 2.35.0 `public` jest
  w CRM wiadomoscia publiczna i trafia do panelu klienta, a `internal` zapisuje
  komentarz wewnetrzny. Na API 2.14.0 - 2.34.0 `internal` konczy sie 422
  `ticket.internalMessagesUnavailable`, a `public` zapisywalo sie w CRM jak
  komentarz wewnetrzny i klient go nie widzial. Nigdy nie przelaczaj cicho
  `internal` na `public` - tresc dla zespolu trafilaby do klienta.
- **`public` wychodzi poza CRM.** W zgloszeniu z panelem klienta tresc od razu
  widzi klient - nie wysylaj tak notatek roboczych. Sprawdz `clientPanelUrl`
  i `warnings['clientPanel']` w wyniku.
- **`lastResponseAt` nie znaczy "ostatnia wiadomosc".** Liczy je CRM (mail
  z CRM, wiadomosc klienta z panelu); wiadomosci z API go nie zmieniaja. Kto
  odpisal ostatni, sprawdzaj w `messages()`.
- **Zalacznik zgloszenia: limit 25 MB i brak retry.** `addAttachment()` idzie
  multipartem; po bledzie sieci sprawdz `attachments()` przed ponowieniem.
  `messageId` musi nalezec do tego zgloszenia (inaczej 422).
- **`ticketStageId` to etap w procesie, nie globalny slownik.** Bierz go ze
  `stages` procesu z `dictionaries()->ticketProcesses()`, nie zgaduj liczby.
- **Nie zgaduj `ownerUserId`.** Kilku pracownikow moze miec to samo nazwisko -
  `resolveUserId()` celowo rzuca przy wielu trafieniach. Dopytaj o e-mail.
- **`priority` to enum `0|1|2`** (0 standard, 1 wysoki, 2 najwyzszy; API >= 2.15.0).
  Inna wartosc to 422 `body.invalidValue` przed zapisem; ta sama skala obowiazuje
  w zadaniach i leadach.
- **`open`/`archived` w odczycie bywaly stringami** ("0"/"1") na instancjach
  2.0.0-2.0.3; `Cast::bool` oba warianty normalizuje do bool.
- **`messages()` nie stronicuje** - zwraca caly watek naraz.
- **Odczyt vs zapis**: `Ticket` (odczyt) ma pola, ktorych `TicketInput` nie
  przyjmuje (np. `estimatedTime`, `lastResponseUserId`, `relatedTicketId`) -
  sa ustawiane po stronie CRM.
- **`create()` i `addMessage()` zwracaja `WriteResult`** (`->id` = odpowiednio
  `ticketId`/`messageId`, plus `->created`, `->warnings`, `isDuplicate()`), nie
  samo id. Szczegoly: sekcja "Co zwracaja zapisy" w
  [ai_integration.md](../ai_integration.md).
