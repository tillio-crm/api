# Changelog

Wszystkie istotne zmiany paczki `tillio-crm/api`. Format wpisów: po ludzku,
z perspektywy konsumenta SDK; wpisy grupowane per wydanie (przy 0.1.0 wszystko
jest nowe, od kolejnych wydań sekcje Dodane/Zmienione/Naprawione).
Wersjonowanie: semver (przed 1.0.0 zmiany łamiące = minor).

## [0.19.1] - 2026-12-30

Sama dokumentacja, bez zmian w kodzie.

### Naprawione
- Przewodniki `docs/.ai/` nadążają za API 2.35.0 - 2.37.0: zgłoszenia (wiadomość publiczna
  w panelu klienta, komentarz wewnętrzny, wiadomość od klienta, załączniki; usunięte nieaktualne
  „`internal` nie działa”), notatki (usuwanie i przywracanie), zadania (usuwanie), rozmowy i SMS-y
  (usuwanie z notatkami, tylko rekordy zapisane przez API).
- `docs/.ai/ai_integration.md`: nowy rozdział o `DeletedRecord` i koszu API oraz uzupełniony
  spis przewodników.

## [0.19.0] - 2026-12-23

Dostosowanie do kontraktu API 2.37.0: usuwanie rozmów i SMS-ów. Przybyły dwie trasy (295 z 295).

### Dodane (API 2.37.0)
- Usuwanie rozmowy: `phoneCalls()->delete($id)` usuwa rekord w całości - z modułu Telefonia
  (razem z podsumowaniem i transkrypcją), z kartotek kontrahentów i z osi czasu (notatki „Telefon”).
  Wynik to `DeletedRecord`; nowe pole `DeletedRecord::$notes` mówi, ile notatek usunięto razem
  z rekordem.
- Usuwanie SMS-a: `textMessages()->delete($id)` - tak samo dla wiadomości i notatek „SMS”.
- Obie metody dotyczą rekordów zapisanych przez API; rekord z centrali telefonicznej to
  `ValidationException` z kodem `phoneCall.notDeletable` / `textMessage.notDeletable`. Kopia
  trafia do kosza API na 7 dni, powtórzone wywołanie wraca z `alreadyDeleted = true`.

## [0.18.0] - 2026-12-22

Dostosowanie do kontraktu API 2.36.0: usuwanie notatek i zadań z kopią w koszu API.
Przybyły trzy trasy (293 z 293).

### Dodane (API 2.36.0)
- Usuwanie notatki: `notes()->delete($id)` zwraca `DeletedRecord` (`deletedAt`, `restorableUntil`,
  `attachments`, `alreadyDeleted`, `warnings`). Notatka od razu znika z CRM i z API; powtórzone
  wywołanie na usuniętej notatce nie rzuca wyjątku (`alreadyDeleted = true`).
- Przywracanie notatki: `notes()->restore($id)` w ciągu 7 dni od usunięcia odtwarza ją z kopii
  w koszu API (treść, daty, autor, kontakty, pola niestandardowe, załączniki) pod NOWYM id
  (`WriteResult::$id`). Po terminie `ApiException` 410 `trash.expired`, drugie przywrócenie 409
  `trash.alreadyRestored`.
- Usuwanie zadania: `tasks()->delete($id)` usuwa zadanie razem z podzadaniami, komentarzami
  i załącznikami (`DeletedRecord::$subtasks`). Kopia trafia do kosza API na 7 dni; przywracania
  zadań przez API jeszcze nie ma.

## [0.17.0] - 2026-12-22

Dostosowanie do kontraktu API 2.35.0: zgłoszenia. Przybyły dwie trasy (290 z 290).

### Dodane (API 2.35.0)
- Załączniki zgłoszeń: `tickets()->addAttachment($ticketId, FileUpload $file, ?int $messageId = null)`
  i `tickets()->attachments($ticketId)`. Z `messageId` plik ląduje pod wiadomością wątku; gdy ta
  wiadomość jest w panelu klienta, klient widzi go także w panelu. Limit CRM: 25 MB.
  `Attachment::$messageId` wskazuje wiadomość (null = plik wprost na zgłoszeniu).
- Komentarz wewnętrzny zgłoszenia: `new TicketMessageInput(text: '...', visibility: 'internal')`
  zapisuje wiadomość widoczną tylko w CRM (na starszym API to nadal 422).

### Zmienione (API 2.35.0)
- `tickets()->addMessage()` z `visibility: 'public'` zapisuje wiadomość publiczną w CRM i wysyła
  ją do panelu klienta zgłoszenia; ostrzeżenie `WriteResult::$warnings['clientPanel']` oznacza, że
  panel jej nie przyjął. Na API do 2.34.0 taka wiadomość była w CRM komentarzem wewnętrznym.
- `TicketMessage::$visibility` niesie prawdziwą widoczność (`public` albo `internal`); API do 2.34.0
  zwracało zawsze `public`. Kod, który zakładał samo `public`, powinien obsłużyć obie wartości.
- Opis `Ticket::$lastResponseAt` i `$lastResponseUserId`: wartości liczy CRM i wiadomości z API
  ich nie zmieniają.

## [0.16.0] - 2026-12-07

### Dodane (API 2.32.0)
- Zmiana typu kontrahenta: `contractors()->update($id, new ContractorInput(contractorTypeId: 3))`.
  Ten sam NIP i typ co inny kontrahent = `ValidationException` z kodem
  `contractor.taxIdTypeNotUnique` (gdy w CRM włączona unikalność NIP-u). `upsert()` typu
  nie zmienia.

### Dodane (API 2.33.0)
- Większe paczki po stronie API: `products()->upsert()` do 500 pozycji, `stocks()->upsert()` do 1000.
  Stałe `Products::UPSERT_MAX_ITEMS` (100) i `Stocks::UPSERT_MAX_ITEMS` (500) zostają na wartościach
  bezpiecznych od API 2.30.0.

### Dodane (API 2.34.0)
- Pozycje usług na szansie: `pipelineItems()->addService($pipelineItemId, $input)`,
  `updateService($pipelineItemId, $positionId, $input)` i `deleteService($pipelineItemId, $positionId)`
  z nowym DTO `PipelineItemServiceInput` (`catalogId`, `payValue`, `payPercent`, `currency`,
  `billingPeriodId`, `agreementMonths`, `customField`). Wynik zapisu to `WriteResult` z id pozycji,
  a `PipelineItemService::fromArray($result->data)` daje pozycję po zapisie. Trzy nowe trasy (288 z 288).
- Ustawienia domyślne pozycji katalogu usług w odczycie (`ServiceCatalogItem`) i zapisie
  (`ServiceCatalogItemInput`): `billingPeriodId`, `payPercent`, `agreementMonths`, `agreementFixedTerm`,
  `agreementAutoIndefinite`, `noticePeriodMonths`, `payInAdvance`, `payDay`, `payDeadlineDays`,
  `paymentTermId`; `defaultTax` także w zapisie.
- Lejki: `PipelineFunnel::$defaultCloseDays` i `PipelineFunnelInput::$defaultCloseDays` (domyślna liczba
  dni do zamknięcia szansy), `ProcessStage::$reminderDays` i `ProcessStageInput::$reminderDays`
  (przypomnienie po tylu dniach szansy w etapie).

## [0.15.0] - 2026-12-04

Dostosowanie do kontraktu API 2.30.0 i 2.31.0: zapisy zbiorcze dla integracji z ERP (produkty,
zamówienia, stany, notatki), wyszukiwanie paczką wartości, jednostki miary, dostęp do
pola niestandardowego i pola niestandardowe produktu. Przybyło siedem tras (285 z 285).

### Dodane (API 2.31.0)
- Pola niestandardowe produktu: `ProductInput::$customField` (klucz => wartość, klucze
  z `customFields()->list('product')`) w `products()->create()`, `update()` i `upsert()`.
  Definicje zakłada `customFields()->create()` z `entity: 'product'` i `assignedTo` = id grup
  produktów. Wymaga wersji CRM z polami produktów; starsza odpowiada 501
  `feature.notSupportedByCrmVersion`.

### Dodane
- Zapis zbiorczy produktów (API >= 2.30.0): `products()->upsert($items, $options)` -
  do 100 produktów; znaleziony po kluczu z `duplicateCheck` (domyślnie `externalId`,
  `sku`, `ean`) jest aktualizowany, nieznaleziony zakładany. Strażnik
  `IncompleteDuplicateCheckException` działa jak przy kontrahentach.
- Zapis zbiorczy zamówień z pozycjami (API >= 2.30.0): `orders()->upsert($items, $options)`
  z nowym DTO `OrderUpsertItem` (kontrahent + `OrderInput`), do 50 zamówień; klucz
  `duplicateCheck` domyślnie `['number']`, także `foreignNumber` i `custom:<klucz>`.
- Zapis zbiorczy stanów magazynowych (API >= 2.30.0): `stocks()->upsert($items)` z nowym
  DTO `StockUpsertItem` (magazyn, produkt, `quantity` albo `adjustBy`), do 500 par.
- Paczka notatek pod wieloma rekordami (API >= 2.30.0): `notes()->createBatch($items)`
  z nowym DTO `NoteBatchItem` (`forContractor()`, `forContact()`, `forLead()`,
  `forPipelineItem()`), do 100 notatek.
- Stałe limitów paczek: `Products::UPSERT_MAX_ITEMS`, `Orders::UPSERT_MAX_ITEMS`,
  `Stocks::UPSERT_MAX_ITEMS`, `Notes::BATCH_MAX_ITEMS`.
- Jednostki miary (API >= 2.30.0): `dictionaries()->productMeasures()`,
  `createProductMeasure()`, `updateProductMeasure()`.
- Stany z opisem pary (API >= 2.30.0): `Stock::$productName`, `$sku`,
  `$productExternalId`, `$warehouseName` oraz filtr `inStock` w `stocks()->list()`.
- `includeSubgroups` w `products()->list()` (API >= 2.30.0): produkty z grupy
  i wszystkich jej podgrup.
- Dostęp do pola niestandardowego (API >= 2.30.0): `customFields()->setEditableBy()`,
  `CustomFieldUpdateInput::$editableBy`, `CustomFieldUpdateResult::$editableBy`
  i `hasEditableBy()`.
- Wyszukiwanie paczką wartości (API >= 2.30.0): lista tekstów w filtrze dokładnym
  (`['taxId' => ['5260250995', '1234567890']]`, `sku`, `externalId`...) i lista
  w `customField` wychodzą zapisem tablicowym `taxId[0]=...&taxId[1]=...`; rekord
  pasuje, gdy ma którąkolwiek z wartości.

### Zmienione
- Lista ze stringami w filtrze (także id podane jako tekst, np. `['leadId' => ['659']]`)
  wychodzi zapisem tablicowym zamiast po przecinku. Dotąd lista NIP-ów czy SKU
  sklejała się w jeden tekst `a,b` i API nie znajdowało niczego, bez błędu. Instancja
  starsza niż 2.30.0 odrzuci zapis tablicowy błędem 400 - tam id podawaj jako liczby
  (`int`), te nadal wychodzą po przecinku jak od 0.5.0.
- Pusta lista w `customField` rzuca `InvalidFilterException` zamiast cicho znikać
  z zapytania (zapytanie bez filtra zwracało wszystkie rekordy).

### Dokumentacja
- `products()->update()`: wyczyszczenie ceny tablicą `['price' => null]` (API >= 2.30.0).
- `CustomFieldInput`: pole założone bez użytkownika klucza w `editableBy` naprawisz od
  API 2.30.0 przez `setEditableBy()`.
- README: tabela „Funkcje a wersja API” z wierszem 2.30.0, opis paczek i filtrów-list.

## [0.14.0] - 2026-12-03

Praca w imieniu użytkownika działa także w trybie proxy: platforma tillio-apps od
wersji 1.5.6 przekazuje nagłówki `X-Read-As-User-Id` i `X-Write-As-User-Id` do API.
Bez zmian kontraktu API (nadal 2.29.x, 278 tras).

### Zmienione
- `asUser()`, `readAs()`, `writeAs()` oraz klucze `readAsUserId` i `writeAsUserId`
  działają w trybie proxy (`accessToken`). Dotąd SDK rzucało tam `ConfigurationException`.

### Dodane
- `ProxyException::reason()` - powód odmowy nadany przez platformę (`_error.reason`,
  tillio-apps >= 1.5.6): `header_invalid` (zła wartość nagłówka użytkownika),
  `connector_missing`, `crm_admin_route`; `null`, gdy platforma go nie podała.

## [0.13.0] - 2026-11-30

Dostosowanie do kontraktu API 2.28.0 - 2.29.0: praca w imieniu użytkownika Tillio,
dokument z generatora jako .docx i generowanie dokumentu bez czekania. Przybyły dwie
trasy (278 z 278). Minor - nowe metody, pola i klucze konfiguracji; bez zmian łamiących.

### Dodane
- Praca w imieniu użytkownika (API >= 2.28.0): `TillioClient::asUser($id)` zwraca kopię
  klienta, która czyta tylko to, co dana osoba widzi w Tillio, i zapisuje jako ona.
  Warianty `readAs()`, `writeAs()` oraz `asUser($readAs, $writeAs)`; odczyt
  bieżących ustawień przez `readAsUserId()` i `writeAsUserId()`. Kopie współdzielą limiter
  żądań z klientem bazowym. Klucze konfiguracji `readAsUserId` i `writeAsUserId`
  i `Config::with()`. Tylko tryb bezpośredni: w trybie proxy `asUser()` rzuca
  `ConfigurationException`, bo platforma nie przekazuje tych nagłówków do API.
- `ApiResponse::readAsApplied()` - czy API przefiltrowało odpowiedź pod użytkownika.
- Dokument jako edytowalny .docx (API >= 2.29.0): `generatedDocuments()->docx($id)`
  (stan pliku tymczasowego), `waitForDocx()` (czeka na render) i `downloadDocx()`
  (zwraca treść pliku). Nowe DTO `DocumentDocx`, pole `GeneratedDocument::$docxUrl`.
- Generowanie dokumentu bez czekania (API >= 2.29.0): `generatedDocuments()->createAsync()`
  odpowiada od razu, wynik przez `generationStatus()` albo `waitForGeneration()`.
  Nowe DTO `DocumentGeneration` (`pending`, `ready` z dokumentem, `failed` z listą błędów).
- README: sekcja „Praca w imieniu użytkownika”.

### Zmienione
- `TillioClient::__construct()` przyjmuje także obiekt `Config` (używane wewnętrznie
  przez `asUser()`); wywołania z tablicą działają bez zmian.

## [0.12.1] - 2026-11-28

Porządki w dokumentacji, bez zmian w kodzie SDK.

### Zmienione
- README: nowa sekcja „Skąd wziąć dane połączenia” (Ustawienia > Moduły > API),
  wymagania skrócone do trzech punktów, a lista funkcji per wersja API przeniesiona
  do czytelnej tabeli „Funkcje a wersja API” z opisem, co dzieje się na starszej
  instancji i jak sprawdzić wersję przed wywołaniem.
- README: w sekcji „Wsparcie” adres pomoc@tillio.pl i co dołączyć do zgłoszenia.
- SDK sprawdzone testami e2e na żywym API 2.27.0 (trzy instancje, odczyt i zapis)
  oraz na produkcji (odczyt).

## [0.12.0] - 2026-11-27

Dostosowanie do kontraktu API 2.26.1 - 2.27.0: usługi i produkty szansy, ochrona
przed duplikatem przy generowaniu dokumentu, stronicowana lista dokumentów
kontrahenta i odświeżenie kontrahenta z GUS. Tras nie przybyło (276 z 276).
Minor - nowe metody, pola i wyjątek; bez zmian łamiących w sygnaturach.

### Dodane
- Usługi i produkty dopięte do szansy (API >= 2.27.0): `include=services,products`
  w `pipelineItems()->list()`, `iterate()` i `get($id, include: ['services', 'products'])`.
  `PipelineItem` dostaje `$services` (`list<PipelineItemService>`) i `$products`
  (`list<PipelineItemProduct>`) - `null`, gdy nie poproszono. Usługa: pozycja katalogu,
  cena, płatność procentowa (to nie rabat), waluta, okres rozliczeniowy, czas trwania
  umowy, pola niestandardowe wpisane przy szansie; produkt: produkt z katalogu, SKU,
  jednostka, ilość, cena, waluta. Pozycje już przeniesione do usług kontrahenta albo do
  zamówienia też są na liście (`transferred`, `serviceId`, `orderId`).
- `GeneratedDocumentInput::$externalId` i `GeneratedDocument::$externalId` (API >= 2.27.0):
  własny znacznik dokumentu, zarazem klucz idempotencji. Ponowienie `create()` z tym samym
  znacznikiem (np. po zerwanym połączeniu przez proxy) oddaje już wygenerowany dokument
  zamiast drugiego; przykład joba odpornego na 409 i 502 w PHPDoc `create()`
  i w `docs/.ai/generated-documents`.
- `WriteResult::$replayed` - odpowiedź jest powtórką wcześniejszego zapisu z tym samym
  kluczem idempotencji (nagłówek `Idempotent-Replayed`; w trybie proxy nagłówek nie
  dociera, wtedy zawsze `false`).
- `DocumentGenerationInProgressException` (409 `document.generationInProgress`) z
  `retryAfterSeconds` - generowanie z tym samym `externalId` jeszcze trwa; odczekaj
  i ponów z tym samym znacznikiem. Klient nie ponawia tego sam.
- `generatedDocuments()->listPage()` (strona z metadanymi `Page`) i `iterate()`
  (wszystkie strony, stabilnie po id rosnąco) - lista dokumentów kontrahenta jest od
  API 2.27.0 stronicowana; filtry `externalId`, `documentTypeId`, `salesPipelineId`,
  `documentStatusId`, `creatorUserId`, `id`, `createdAfter`/`createdBefore`, `sort`/`sortDir`.
- `contractors()->update($id, $input, $options)` przyjmuje `WriteOptions` z `taxIdLookup`
  i `failOnInvalidTaxId` (API >= 2.27.0): `validateAndUpdate` odświeża kartotekę z GUS -
  nazwę, pełną nazwę, REGON, formę prawną i adres Podstawowy; NIP z kartoteki, gdy nie ma
  go w input. Dotychczasowe wywołania bez trzeciego argumentu działają bez zmian.

### Zmienione
- `generatedDocuments()->list()` zwraca nadal `list<GeneratedDocument>`, ale od API 2.27.0
  to JEDNA STRONA (bez `limit` - 100 najnowszych), a nie wszystkie dokumenty. Gdy
  potrzebujesz kompletu, przejdź na `iterate($contractorId)`; nieznany parametr listy
  to teraz 400.
- Opisy w PHPDoc i `docs/.ai`: adres typu unikalnego w `contractors()->update()` i w
  upsercie zastępuje istniejący adres tego typu (wcześniej dokładał drugi Podstawowy),
  `deleteAddress()` jedynego adresu Podstawowego = 422 `address.primaryRequired`,
  duplikat schematu numeracji = 422 `body.duplicateValue` (API >= 2.26.1).

### Naprawione
- `GeneratedDocument::$error` wypełnia się także na API sprzed 2.26.2, które wysyłało
  szczegóły błędu generowania jako tekst z JSON-em - SDK dekoduje oba kształty (wcześniej
  na starszym API było tu zawsze `null`).

## [0.11.0] - 2026-11-18

Dostosowanie do kontraktu API 2.24.0 - 2.26.0: 26 nowych tras (276 z 276) - cele,
pulpity, automatyzacje z zapisem warunków i akcji, rodzaje wydarzeń kalendarza,
zapis numeracji dokumentów i przełączanie modułów - oraz nowe pola istniejących
encji. Minor - nowe zasoby, metody i pola; bez zmian łamiących.

### Dodane
- `goals()` (API >= 2.24.0, moduł Cele): `templates()`, `list()`, `iterate()`,
  `get()`, `create()` i `update()` z DTO `Goal`, `GoalOwner`, `GoalTarget`,
  `GoalTemplate`, `GoalInput`, `GoalOwnerInput`, `GoalTargetInput`. Wartości
  okresów i realizacja jako string z dwoma miejscami po przecinku.
- `dashboards()` (API >= 2.25.0, moduł Pulpit): `list()`, `iterate()`, `get()`,
  `create()`, `update()`, `duplicate()`, `addWidgets()`, `setWidgets()`,
  `updateWidget()`, `widgetTemplates()`, `widgetFields()` z DTO `Dashboard`,
  `DashboardWidget`, `DashboardWidgetFilter` (odczyt i zapis), `DashboardWidgetTemplate`,
  `DashboardInput`, `DashboardWidgetInput` oraz `FilterField` (pole z typem).
- `automations()`: `list()`, `iterate()`, `get()`, `setActive()` i `update()` z samym
  `isActive` (API >= 2.24.0), `create()`, pełne `update()` z warunkami i akcjami
  oraz `fields()` (API >= 2.26.0). DTO `Automation`, `AutomationCondition`,
  `AutomationAction` (odczyt i zapis), `AutomationInput`, `AutomationFieldSet`.
- `TillioClient::updateModule(string $id, bool $active)` - włączenie albo wyłączenie
  modułu objętego licencją (API >= 2.24.0; moduł spoza licencji = 409
  `module.notLicensed`).
- `dictionaries()->calendarEventTypes()`, `createCalendarEventType()`
  i `updateCalendarEventType()` - rodzaje wydarzeń kalendarza (`eventTypeId`
  wydarzenia), `DictionaryEntry::$icon` (API >= 2.24.0).
- `generatedDocuments()->createNumeration()` i `updateNumeration()` z nowym
  `DocumentNumerationInput` - własne schematy numeracji, np. kontynuacja numeracji
  z poprzedniego systemu (API >= 2.24.0).
- `SystemUser::$leaderOf` i `UserUpdateInput::$leaderOf` z nowym DTO `LeaderOf` -
  zespół lidera (cała firma albo użytkownicy i działy), w zapisie KOMPLETNY stan
  docelowy (API >= 2.24.0; starsza instancja: null).
- `TaskInput::$projectId` - zadanie w projekcie przy zakładaniu, przepięcie
  i odpięcie (`['projectId' => null]`) w zmianie (API >= 2.24.0).
- `ProcessStage::$requiredFields` i `ProcessStageInput::$requiredFields` - pola
  szansy i pola niestandardowe wymagane przed wejściem na etap lejka
  (API >= 2.24.0; `[]` zdejmuje wymagania).
- `LeadProcessInput::$templateStatuses` - `false` zakłada proces leadowy wyłącznie
  ze statusów z `stages` (API >= 2.24.0).
- Filtry list: `hasActiveOpportunities` w `contractors()->list()` i `email`
  w `leads()->list()` (API >= 2.24.0; starsza instancja odpowie 400).
- `whoami()` opisuje `license` (limit aktywnych kont i ważność dostępu,
  API >= 2.24.0) - odpowiedź jest tablicą, więc pole działało bez zmian w kodzie.
- Pola kontraktu, których DTO dotąd nie mapowały (były tylko w `raw`; wyszły
  w testach na żywym API): `acl` w `Contractor`, `DictionaryEntry` (typy notatek),
  `LeadProcess`, `PipelineFunnel` i `TicketProcess` (obiekt `{userIds, departmentIds,
  groupIds}`), `acl` jako znacznik prywatności w `Contact`, `Lead` i `PipelineItem`
  (int), `CustomFieldDefinition::$editableBy` i `Attachment::$storagePath`. Nowe
  argumenty stoją na końcu konstruktorów.

### Naprawione
- `DashboardWidgetFilter::toArray()` wysyła `locked: true` dla filtra zablokowanego
  w panelu. Bez tej flagi lista filtrów odesłana z odczytu w `updateWidget()`
  dublowała filtr zablokowany (API dopisywało go jako zwykły filtr klienta).

### Zmienione
- `goals()->create()`, `automations()->create()`, `dashboards()->duplicate()`
  i `dashboards()->addWidgets()` są nieponawialne na poziomie transportu: nie mają
  `duplicateCheck`, a powtórka po timeoutcie tworzyłaby drugi cel, drugą
  automatyzację (każda akcja dwa razy) albo drugą kopię.
- Dokumentacja: nowe playbooki `docs/.ai/goals/`, `dashboards/`, `automations/`;
  użytkownicy, zadania, słowniki, kalendarze, generator dokumentów, kontrahenci,
  leady i endpointy systemowe opisują kontrakt 2.26.0, w tym `order` słowników jako
  pozycję z panelu i domyślne `probability` etapu rosnące z pozycją (API >= 2.24.0).

## [0.10.0] - 2026-11-12

Dostosowanie do kontraktu API 2.21.2 - 2.23.0: 7 nowych tras (250 z 250),
odczyt i edycja użytkownika, zapis powodów wygranej i przegranej, pola z hurtowni
CRM. Minor - nowe metody i pola; jedna zmiana zachowania API, którą trzeba
obsłużyć w kodzie (hasło startowe, patrz Zmienione).

### Dodane
- `users()->get(int $id)` i `users()->update(int $id, UserUpdateInput)` - odczyt
  i zmiana konta: imię, nazwisko, stanowisko, dział, status, e-mail kontaktowy
  i role (`roleIds` to KOMPLETNA lista docelowa). API >= 2.23.0.
- `SystemUser::$departmentId` i `$roleIds` w odczycie, filtr `departmentId`
  w `users()->list()` (API >= 2.23.0; starsza instancja: null i `[]`).
- `UserInput::$roleIds` (nazwa docelowa ról przy zakładaniu konta) i
  `UserInput::$returnPassword` (API >= 2.23.0).
- `dictionaries()->pipelineFunnelStages(int $funnelId)` - etapy jednego lejka
  w kolejności, bez pobierania wszystkich lejków (API >= 2.23.0).
- `dictionaries()->createPipelineStatusChangeReason()` i
  `updatePipelineStatusChangeReason()` z nowym `StatusChangeReasonInput` - zapis
  powodów wygranej i przegranej szansy (API >= 2.23.0).
- `tasks()->templates()` i `tasks()->getTemplate(int $id)` - odczyt szablonów
  zadań, także nieaktywnych (API >= 2.23.0, uprawnienie `task.templateAdmin`).
- Pola z hurtowni CRM (daty ostatniej i pierwszej interakcji, zadań, notatek
  i liczniki powiązanych rekordów) w `Contractor`, `Contact`, `Lead`,
  `PipelineItem` i `Project` (API >= 2.23.0; CRM wylicza je w tle, null = brak
  danych albo starsza instancja).
- `PipelineItem::$lastActivityAt` - ostatnia aktywność na szansie (API >= 2.22.0).
- `DictionaryEntry::$isSystem` - wpis systemowy CRM; systemowego statusu
  kontrahenta nie przemianujesz ani nie wyłączysz (422 `dictionary.systemReadonly`).
- `PipelineFunnel::$requireChangeReason` i `$automaticAmountUpdate` w odczycie lejków.
- `isActive` w `PipelineFunnelInput`, `TicketProcessInput` i `LeadProcessInput` -
  ta sama nazwa co w odczycie (API >= 2.23.0).
- `CustomFieldUpdateInput::$name` (nowa etykieta pola) i `CustomFieldOptionInput::$value`
  (zmiana nazwy istniejącej opcji, wartości w rekordach zostają); `name`
  w `CustomFieldUpdateResult` (API >= 2.23.0).
- `CalendarEvent::$warnings` w wyniku `calendars()->createEvent()`: gdy zaproszenia
  nie wyszły (`calendar.notificationsNotSent`), wydarzenie jest zapisane - nie
  ponawiaj (API >= 2.22.0, wcześniej ten przypadek kończył się 500).

### Zmienione
- **Hasło startowe (API >= 2.23.0):** `users()->create()` zwraca
  `CreatedUser::$temporaryPassword` TYLKO przy `returnPassword: true`; bez tej
  flagi pole jest null, a CRM nie wysyła maila powitalnego. Kod, który przekazuje
  hasło nowemu użytkownikowi, musi dodać `returnPassword: true`.
- `UserInput::$roleId`, `PipelineFunnelInput::$active`, `TicketProcessInput::$active`
  i `LeadProcessInput::$active` są przestarzałe (działają do API 3.0.0). Na instancji
  < 2.23.0 używaj ich nadal - starsze API nie zna `roleIds` ani `isActive`.
  Podanie obu nazw naraz to 422 `body.conflictingFields`.
- `ProductInput`: od API 2.23.0 `groupId` jest wymagane przy tworzeniu produktu
  (jak w formularzu CRM); bez grupy 422.
- Dokumentacja słowników, pól niestandardowych, kalendarzy, użytkowników, zadań
  i produktów opisuje kontrakt 2.23.0.

## [0.9.0] - 2026-11-09

Dostosowanie do kontraktu API 2.21.0: tagi zadań. Minor - nowe pola DTO.

### Dodane
- `Task::$taskTagIds` - tagi zadania w odczycie (`tasks()->list()`, `iterate()`,
  `get()`), id ze słownika `dictionaries()->taskTags()`. Na instancji < 2.21.0
  pole wychodzi puste. Nowy argument stoi na końcu konstruktora, więc kod
  tworzący `Task` pozycyjnie działa bez zmian.
- `TaskInput::$taskTagIds` - tagi w `tasks()->create()` (przypinane razem
  z zadaniem) i `tasks()->update()` (KOMPLETNA lista docelowa, `[]` zdejmuje
  wszystkie). Nieznany tag to 422 i nic się nie zapisuje (API >= 2.21.0).
- Filtr listy `taskTagId` w `tasks()->list()` i `iterate()` (jeden tag na żądanie,
  API >= 2.21.0 - starsza instancja odpowie 400).

## [0.8.0] - 2026-11-06

Dostosowanie do kontraktu API 2.20.0: pola niestandardowe zamówień oraz kolor
i kolejność statusów zamówień. Minor - nowe pole DTO.

### Dodane
- `OrderInput::$customField` - pola niestandardowe zamówienia w `orders()->create()`
  i `orders()->update()`; definicje przez `customFields()->list('order')` i
  `customFields()->create()` z `entity: 'order'` (API >= 2.20.0; na starszym CRM
  niepusta mapa kończy się `FeatureNotSupportedException`).
- Statusy zamówień: `color` i `order` w `dictionaries()->createOrderStatus()`
  i `updateOrderStatus()` (`DictionaryEntryInput` już je miał), `color` w odczycie
  `orderStatuses()` - API >= 2.20.0, starszy CRM = 501 dla tych dwóch pól.

### Zmienione
- Dokumentacja zamówień nie twierdzi już, że zamówienia nie mają pól
  niestandardowych - filtr `customField` w `orders()->list()` działa jak w innych encjach.

## [0.7.0] - 2026-11-05

Dostosowanie do kontraktu API 2.19.0: zmiana waluty zamówienia razem z pełnym
stanem pozycji. Minor - nowe pole DTO i poprawiona dokumentacja zamówień.

### Dodane

- `OrderProductInput::$id` - id istniejącej pozycji przy `orders()->update()`:
  pozycja z `id` jest aktualizowana, bez `id` dodawana, a pozycja nieobecna
  w liście usuwana (`products` w PUT to PEŁNY stan pozycji).

### Zmienione

- Dokumentacja zamówień (`docs/.ai/orders/README.md`, `docs/examples/orders.md`,
  PHPDoc `OrderInput` i `Orders::update()`) opisuje realny kontrakt
  `PUT /v2/orders/{id}`: `products` w `update()` wymienia pozycje w całości,
  a nie, jak twierdziła dotąd, „zmienia tylko metadane”. Zmiana waluty:
  `currency` inna niż obecna WYŁĄCZNIE razem z `products` z cenami już w nowej
  walucie (API >= 2.19.0); sama `currency` nadal 422 `body.fieldNotUpdatable`.

## [0.6.0] - 2026-10-27

Dostosowanie do kontraktu API 2.18.0: sentyment i transkrypcja rozmowy
telefonicznej, tekst i sposób otwarcia linku w polach niestandardowych typu URL.
Minor - nowe pola i metody; DTO odczytu dostały nowe argumenty konstruktora
(patrz Zmienione).

### Dodane

- `PhoneCallInput::$sentiment` (API >= 2.18.0): sentyment z analizy AI -
  `negative`, `neutral`, `positive` (stałe `PhoneCallInput::SENTIMENT_*`).
  Skalę 1-3 z Tillio AI przelicza `PhoneCallInput::sentimentFromLevel()`.
  CRM pokazuje sentyment przy notatce „Telefon”, także gdy przyszedł w `update()`
  po zapisaniu rozmowy.
- `PhoneCallInput::$transcription` i nowe DTO `PhoneCallTranscriptSegment`
  (`speaker`: `agent`/`client`, `startSec`, `text`, opcjonalnie `endSec`) -
  transkrypcja rozmowy (API >= 2.18.0). W `update()` zastępuje poprzednią
  w całości. Limity API: 5000 wypowiedzi, 10 000 znaków na wypowiedź,
  500 000 łącznie. Przy rozmowie z `recordingCallId` CRM pokazuje transkrypcję
  i podsumowanie w menu notatki „Telefon”.
- `PhoneCall::$sentiment` i `PhoneCall::$transcription` w odczycie. Transkrypcja
  przychodzi tylko z `get()` i z wyniku `create()`/`update()` - rekordy listy
  mają `null`. Filtr listy `sentiment`.
- `customFields()->updateLink($entity, $key, anchor:, target:)` - tekst
  i sposób otwarcia linku pola typu URL po założeniu (API >= 2.18.0). Zwraca
  `CustomFieldUpdateResult` z zapisanym `config`.
- Stałe `CustomFieldInput::LINK_NEW_TAB` (`_blank`), `LINK_SAME_TAB` (`_self`),
  `LINK_IFRAME` (`iframe`) do `config.target`; API >= 2.18.0 odrzuca inną
  wartość błędem 422 (wcześniej CRM po cichu zapisywał nową kartę).
- `CustomFieldUpdateInput::$config` (link pola URL w `update()`),
  `CustomFieldUpdateResult::$config` z `linkAnchor()` / `linkTarget()`
  i `CustomFieldDefinition::isLink()`, `linkAnchor()`, `linkTarget()` -
  idempotentne sprawdzenie, czy istniejące pole ma właściwy link.

### Zmienione

- Konstruktory DTO odczytu `PhoneCall` (nowe `sentiment`, `transcription`)
  i `CustomFieldUpdateResult` (nowe `config`) mają dodatkowe argumenty przed
  `raw`. Dotyczy wyłącznie kodu, który tworzy te obiekty ręcznie (np. w testach) -
  `fromArray()` działa bez zmian.
- Dokumentacja pól niestandardowych: od API 2.18.0 wartości pól URL, e-mail,
  telefon i domena są sprawdzane przed zapisem rekordu - zła wartość to
  `ValidationException` na `customField[<key>]`, rekord nie zapisuje się
  częściowo.

## [0.5.0] - 2026-09-29

Dostosowanie do kontraktu API 2.17.0: paczka znanych rekordów jednym
zapytaniem (lista id w filtrze), szansa sprzedaży z kontrahentem, lejkiem
i linkiem do karty, notatka pod szansą bez podawania kontrahenta, dopisywanie
opcji do pól wyboru i przypisanie pola do wszystkich procesów albo lejków
jednym słowem. Minor - nowe metody i pola, bez zmian łamiących.

### Dodane

- Filtry-listy na wszystkich listach (API >= 2.17.0): każdy filtr dokładny po
  liczbie całkowitej (`id`, `contractorId`, `leadId`, `pipelineId`,
  `ownerUserId` i pozostałe `*Id`) przyjmuje tablicę - `list(['id' => [12, 15, 18]])`
  wychodzi jako `?id=12,15,18`. Tak sprawdzisz paczkę do 100 znanych rekordów
  jednym zapytaniem zamiast `get()` na każdy, a id nieobecne w odpowiedzi
  oznacza rekord usunięty w CRM (leady i szanse CRM kasuje bez śladu - innego
  sposobu na wykrycie usunięcia nie ma). Pustą listę, więcej niż 100 wartości
  (`QueryBuilder::MAX_LIST_VALUES`) i element, który nie jest liczbą całkowitą
  ani tekstem bez przecinka, SDK odrzuca `InvalidFilterException`, zanim
  żądanie wyjdzie - pusta lista bez filtra zwróciłaby wszystkie rekordy.
  Duplikaty w liście wypadają. Tablicę przyjmuje też `include`.
- `pipelineItems()->createNote($pipelineItemId, NoteInput)` -
  `POST /v2/pipeline/items/{pipelineItemId}/notes` (API >= 2.17.0): notatka pod
  szansą bez podawania kontrahenta, API bierze go z szansy. Wynik jak przy
  notatce kontrahenta z `pipelineItemId` (w odczycie `Note::$pipelineId`);
  `pipelineItemId` w `NoteInput` to tu 422, szansa usunięta albo nieistniejąca -
  `NotFoundException`.
- `PipelineItem`: `pipelineFunnelId` (lejek, wynika z etapu; także filtr listy),
  `url` (link "otwórz w CRM" do karty szansy) i `contractor` - pełny kontrahent
  (`Contractor`, z polami niestandardowymi, bez adresów) przy
  `include=contractor`: `list(['include' => 'contractor'])`, `iterate()`
  i nowy argument `get($id, include: ['contractor'])`. Kontrahenci całej strony
  przychodzą jednym zapytaniem. Bez `include` pole jest `null`, a klucza nie ma
  w `$raw`.
- `Lead::$url` - link "otwórz w CRM" do karty leada (API >= 2.17.0).
- `customFields()->appendOptions($entity, $key, $options)` - dopisanie opcji do
  pola SELECT albo MULTISELECT dowolnej encji (API >= 2.17.0). Nazwy już obecne
  API pomija, istniejące opcje zostają bez zmian, więc pełną listę oczekiwanych
  opcji można wysyłać przy każdej synchronizacji. Zwraca nowe DTO
  `CustomFieldUpdateResult` (`key`, `assignedTo`, `options` jako lista
  `CustomFieldOption` z `value`, `name`, `color`) z pomocnikiem
  `optionValue($nazwa)` - id opcji do zapisu w `customField` i filtrów.
- `CustomFieldOptionInput` (nazwa i kolor opcji) oraz `CustomFieldUpdateInput`
  (`assignedTo`, `allowUnassign`, `options`) - typowane wejście zmiany pola.

### Zmienione

- `customFields()->update()` przyjmuje `CustomFieldUpdateInput` obok tablicy
  i przepuszcza `options` (dopisanie opcji razem ze zmianą przypisań). Od API
  2.17.0 `assignedTo` nie jest wymagane, gdy są `options`; input bez obu to 422
  `body.required`, a `assignedTo` przy encji bez podtypów - 422. Metoda nadal
  zwraca `WriteResult`; typowany widok odpowiedzi daje
  `CustomFieldUpdateResult::fromArray($result->data)`.
- `assignedTo` przyjmuje `'all'` - wszystkie podtypy (procesy leadów, lejki,
  typy notatek...) istniejące w chwili zapisu - w `CustomFieldInput` (zakładanie
  pola) i w `update()` (API >= 2.17.0). Podtypu założonego później CRM sam nie
  dopnie: powtórz `update()` z `'all'`, lista tylko urośnie.
- `CustomFieldInput::$options` przyjmuje obok nazw `CustomFieldOptionInput`
  z kolorem - kontrakt `POST /v2/custom-fields` dopuszcza obiekty
  `{name, color}`, a DTO dotąd przepuszczało tylko stringi.
- Pusty `customField` (`[]`) w zapisie encji bez pól niestandardowych nie jest
  już odrzucany przez API 2.17.0. SDK wysyłał go zawsze bez zmian (pomija tylko
  `null`), więc po stronie SDK nic nie trzeba obchodzić.
- Mapa tras zweryfikowana 1:1 z kontraktem API **2.17.0** (242 -> **243 trasy**:
  notatka pod szansą sprzedaży).

## [0.4.0] - 2026-09-18

Wydanie z dostosowaniem do kontraktów API 2.15.0 i 2.16.0: przejścia statusów
leada i szansy dedykowanymi trasami, lookup po adresie e-mail, kategorie i tagi
leadów, kontakty przy szansie, a po stronie użytkowników służbowe dane kontaktowe
i osobna trasa aktywności. Minor, bo doszły nowe metody i pola, a `UserInput`
zmienia nazwy dwóch pól - szczegóły w Zmienione.

### Dodane

- `users()->activity()`, `users()->iterateActivity()` i `users()->getActivity($id)` -
  `GET /v2/users/activity` i `GET /v2/users/{id}/activity` (API >= 2.16.0):
  ostatnie logowanie, ostatnia czynność i licznik logowań konta, policzone ze
  wszystkich jego sesji. Nowe DTO `UserActivity` (`lastLoginAt`, `lastActivityAt`,
  `loginCount`, `hasEverLoggedIn()`); konto bez logowań ma daty `null` i `0`.
  Agregaty są na osobnej trasie, żeby `users()->list()` został lekki, więc tych
  pól nie ma w `SystemUser`. `iterateActivity()` wymusza `sort=userId` - ta lista
  nie ma pola `id`. "Kto nie logował się od miesiąca": `sort=lastActivityAt`,
  `sortDir=asc` (konta bez logowań idą pierwsze).
- `SystemUser`: `jobTitle`, `contactPhone`, `contactEmail` i `gender` w odczycie
  (API >= 2.16.0) - służbowe dane kontaktowe. `email` to nadal LOGIN i nie musi
  być tym samym adresem co `contactEmail`. Prywatny telefon i e-mail, hasła,
  tokeny i ustawienia 2FA dalej nie wychodzą przez API.
- `UserInput::$contactEmail` - służbowy adres e-mail do kontaktu, inny niż login
  (API >= 2.16.0). Adres niepoprawny nie blokuje założenia konta, wraca
  w `CreatedUser::$warnings`.
- Filtry `users()->list()`: `jobTitle` (zawiera), `contactPhone` (zawiera),
  `contactEmail` (dokładnie) i `gender` (`male|female|unspecified`), API >= 2.16.0.
- `leads()->changeStatus($id, $leadStatusId, $reasonId, $note)` -
  `POST /v2/leads/{id}/status` (API >= 2.15.0). Status leada to w CRM proces
  z historią, więc ma własną trasę: PUT dalej odbija `leadStatusId` błędem 422
  `body.fieldNotUpdatable`. Powód zmiany i notatkę (do 255 znaków) przyjmują
  WYŁĄCZNIE statusy kończące (`qualified`/`disqualified`); powód
  z `noteRequired` bez notatki to 422. Odpowiedź niesie leada po zmianie
  w `WriteResult::$data`.
- `pipelineItems()->changeStage($id, $pipelineStageId)` -
  `POST /v2/pipeline/items/{id}/stage` (API >= 2.15.0). CRM prowadzi historię
  etapów, dobiera prawdopodobieństwo z nowego etapu i przy zmianie lejka
  przepina przypisania pól niestandardowych. Etap wymagający pól, których
  szansa nie ma, to 422 `body.requiredFieldsMissing` z ich listą; brak dostępu
  do lejka etapu docelowego - 403.
- `pipelineItems()->changeStatus($id, $pipelineStatusId, $reasonId, $note)` -
  `POST /v2/pipeline/items/{id}/status` (API >= 2.15.0): 1 = aktywna (ponowne
  otwarcie), 2 = stracona, 3 = wygrana. Powód i notatkę przyjmują tylko 2 i 3,
  a powód musi należeć do statusu i do lejka szansy albo być wspólny.
- `lookup()->email($adres)` - `GET /v2/lookup/email` (API >= 2.15.0): kontakty
  i kontrahenci z tym adresem, dopasowanie dokładne (bez względu na wielkość
  liter), pełne rekordy jak w `lookup()->phone()`. Adres przyjmowany też
  w formie `Jan Kowalski <jan@acme.pl>`; nowe DTO `EmailLookupResult`.
- Cztery słowniki (tylko odczyt, API >= 2.15.0): `dictionaries()->leadCategories()`,
  `leadTags()`, `leadStatusChangeReasons(?int $leadStatusId)` oraz
  `pipelineStatusChangeReasons(?int $pipelineStatusId, ?int $pipelineFunnelId)`.
  Powody zmiany statusu mają własne DTO `StatusChangeReason` (`noteRequired`,
  `leadStatusId`, `pipelineStatusId`, `pipelineFunnelId`, `isDefault`); zakłada
  się je w panelu CRM, API przyjmuje wyłącznie ich id.
- `LeadInput`: `categoryId`, `region`, `district` i `leadTagIds` w zapisie
  (API >= 2.15.0). `leadTagIds` w `create()` DOKŁADA tagi do trafionego leada,
  w `update()` jest kompletną listą docelową (`[]` zdejmuje wszystkie);
  zdjęcie kategorii wymaga jawnego nulla, czyli tablicy
  (`update($id, ['categoryId' => null])`). `contractorSourceId` jest od 2.15.0
  edytowalny także w `update()`.
- `Lead::$leadTagIds` w odczycie oraz filtry listy `leadTagId` i `district`.
- `PipelineItemInput::$contactIds` i `PipelineItem::$contactIds` - kontakty
  przypięte do szansy (API >= 2.15.0, najwyżej 50). Wyłącznie osoby jej
  kontrahenta - obca to 422; w `update()` kompletna lista docelowa, `[]` odpina
  wszystkie. Nowy filtr listy `contactId`.
- `ContactInput::$contractorIds` - zastąpienie całej listy kartotek kontaktu
  (pierwsza = główna, API >= 2.10.0). Pole było w kontrakcie POST i PUT, a nie
  miało odpowiednika w DTO; pusta lista to 422 po stronie API.
- `DictionaryEntryInput`: `isFinal`, `icon`, `description`, `isUnique`,
  `passTasks` i `acl` - pola, które kontrakt przewiduje dla statusów zadań
  i zgłoszeń, typów notatek, priorytetów i typów płatności kontrahenta, typów
  adresów oraz statusów projektów, a których DTO dotąd nie wysyłało.
- `acl` w `LeadProcessInput`, `PipelineFunnelInput` i `TicketProcessInput` oraz
  `pinProtected` w `TicketProcessInput` - ograniczenie widoczności procesu
  albo lejka, dotąd nieobecne w DTO mimo obecności w kontrakcie.

### Zmienione

- **ZMIANA ŁAMIĄCA - `UserInput`: `position` -> `jobTitle`, `phone` ->
  `contactPhone`.** Kontrakt 2.16.0 przemianował te pola w `POST /v2/users`
  i pod starymi nazwami już ich nie zna. Kod zakładający konta trzeba
  przemianować; odczyt zyskuje te same nazwy (`SystemUser::$jobTitle`,
  `$contactPhone`), więc zapis i odczyt mówią wreszcie tym samym słownikiem.
- Mapa tras zweryfikowana 1:1 z kontraktem API **2.16.0** (240 -> **242 trasy**:
  aktywność wszystkich użytkowników i pojedynczego konta).
- Mapa tras zweryfikowana 1:1 z kontraktem API **2.15.0** (232 -> **240 tras**:
  zmiana statusu leada, etapu i statusu szansy, lookup po adresie e-mail
  i cztery nowe słowniki; 2.14.1 po drodze tras nie zmieniała).
- `priority` leada, zgłoszenia i zadania to enum `0|1|2` (0 standard, 1 wysoki,
  2 najwyższy; domyślnie 0). Inna wartość kończy się 422 `body.invalidValue`
  przed zapisem - SDK nie filtruje jej lokalnie, tylko podaje błąd z nazwą pola.
  Dokumentacja nie mówi już "kontrakt nie definiuje skali".
- Notatka kontrahenta przyjmuje `serviceId` i `pipelineItemId` wprost
  z kontraktu, a usługa albo szansa INNEGO kontrahenta to teraz 422 na tym polu
  (wcześniej CRM po cichu zerował powiązanie i notatka powstawała bez niego).
  W odczycie powiązanie z szansą nadal nazywa się `pipelineId`.
- Dokumentacja normalizacji wejścia (nowa sekcja "Normalizacja wejścia"
  w `docs/.ai/ai_integration.md`): telefon sprowadzany do E.164 przez
  libphonenumber, a numer niepoprawny dla swojego kraju - za krótki, za długi,
  z doklejonym numerem wewnętrznym - NIE zapisuje się i wraca w `warnings`
  (w `lookup()->phone()` to 422). NIP bez prefiksu kraju traktowany jak polski
  (10 cyfr, `PL` pomijane), z prefiksem z obsługiwanej listy sprawdzany co do
  formatu kraju; e-mail, domena i URL walidowane; treści HTML czyszczone do
  bezpiecznego podzbioru jak w edytorze CRM, a pusta po wycięciu treść to pole
  pominięte z ostrzeżeniem. Wyszukiwanie duplikatu jest odporne na format
  (telefon z plusem i bez, domena z `www.`, NIP z `PL`), więc SDK niczego nie
  normalizuje przed wysyłką.
- Numery telefonów w fikstach testowych i przykładach są poprawne wg
  libphonenumber - `+48000000000` i `+48000000001` nie przeszłyby już zapisu.
- PHPDoc `selfcheck()`: sekcja `core` raportu ma od API 2.14.1 pola
  `callbacksChecked` i `mismatchedCallbacks` - pola modeli CRM, których zapis
  wskazuje inną metodę niż ta, na której polega API (zapis przeszedłby bez błędu
  i bez danych). Niepusta lista to `status: failed` i HTTP 500; SDK oddaje raport
  jak przy każdym wykrytym dryfie.
- PHPDoc `TaskInput::$pipelineItemId`: odpięcie szansy w `tasks()->update()` to
  jawny null w tablicy (`['pipelineItemId' => null]`), pusty string nie odpina.
  Od API 2.14.1 specyfikacja oznacza to pole w PUT jako `nullable`.

## [0.3.1] - 2026-09-16

Wydanie poprawkowe: uruchamialne przykłady trafiają do paczki z Composera.

### Dodane

- Przykłady z `examples/` uruchomisz po instalacji Composerem: konfigurację
  trzymasz we własnym projekcie i wskazujesz ją w zmiennej środowiskowej
  `TILLIO_EXAMPLES_CONFIG`, a `bootstrap.php` znajduje autoloader zarówno
  w klonie repozytorium, jak i w `vendor/`.

### Naprawione

- Katalog `examples/` jest teraz w paczce z Composera
  (`vendor/tillio-crm/api/examples/`). Wcześniej był z niej wykluczony, choć
  README i dokumentacja dla agentów AI do niego odsyłają.
- Liczba plików z przykładami w README zgadza się ze stanem katalogu
  `docs/examples/` (24 pliki).

## [0.3.0] - 2026-09-15

Wydanie z dostosowaniem do kontraktów API 2.13.0 i 2.14.0: leady bez dubli
(create-or-attach i batch upsert), adresy e-mail leada w zapisie, notatka pod
leadem, szansa sprzedaży w odczycie zadania oraz dokumentacja zaostrzonych reguł
z 2.14.0. Minor, bo doszły nowe metody i pola; uwaga na zmianę zachowania
`leads()->create()` po stronie API - szczegóły w Zmienione.

### Dodane

- `leads()->create()` przyjmuje `WriteOptions` jako drugi argument
  (`duplicateCheck`, `allowDuplicates`, `requireDuplicateCheck`). Od API 2.13.0
  API przed zapisem szuka istniejącego leada (domyślnie po e-mailu i telefonie,
  do wyboru też `taxId`, `domain`, `companyName`, `custom:<klucz>`) i zamiast
  dubla podpina dane do znalezionego: uzupełnia puste pola, dokłada adresy
  e-mail, wpisuje telefon w wolny numer, nadpisuje tylko `customField`.
  Odpowiedź 200 z `created === false`, `matchedBy()` i id istniejącego leada;
  przy leadzie już skonwertowanym `duplicate->raw['contractorId']` wskazuje
  kontrahenta. Lokalny strażnik `duplicateCheck` sprawdza warunek `email`
  w liście `emails`, bo lead nie ma pola `email`.
- `leads()->upsert()` - `POST /v2/leads/upsert`, paczka do 100 leadów, statusy
  `created|attached|failed` w `UpsertResult` (API >= 2.13.0).
- `leads()->createNote()` - `POST /v2/leads/{leadId}/notes`, notatka pod
  leadem (API >= 2.13.0). Body jak `NoteInput` kontrahenta, bez `contactIds`,
  `serviceId` i `pipelineItemId`.
- `LeadInput::$emails` - adresy e-mail leada w zapisie, pierwszy = główny
  (API >= 2.13.0). W `create()` lista do założenia (przy podpięciu adresy są
  dokładane), w `update()` kompletna lista docelowa - `[]` usuwa wszystkie.
- `Task::$pipelineItemId` i filtr `pipelineItemId` w `tasks()->list()` -
  szansa sprzedaży powiązana z zadaniem (API >= 2.13.0).

### Zmienione

- Mapa tras zweryfikowana 1:1 z kontraktem API **2.14.0** (232 trasy - w 2.13.0
  doszły `POST /v2/leads/upsert` i `POST /v2/leads/{leadId}/notes`, 2.14.0 tras
  nie zmienia).
- PHPDoc i dokumentacja pod zaostrzony kontrakt API 2.14.0. Sygnatury SDK bez
  zmian; to zachowania po stronie API, które integracja musi znać:
  - `TicketMessageInput::$visibility`: `internal` zawsze daje 422
    `ticket.internalMessagesUnavailable`. Starsza instancja z komentarzami
    zgłoszeń zapisywała taką wiadomość jako zwykłą, widoczną dla klienta.
  - `generatedDocuments()->create()`/`regenerate()`: typ ze `store=false` to 422
    `document.typeNotStored`, a `updatePipeline` przy szablonie HTML to 422
    `document.updatePipelineUnsupported` (CRM kasował tam pozycje szansy).
  - `OrderInput::$currency` tylko przy tworzeniu - w `orders()->update()` to 422
    i nic z żądania się nie zapisuje.
  - `stocks()->update()`: nieudany zapis CRM to 422 `stock.saveFailed` zamiast
    200 z poprzednią ilością; `adjustBy` nie jest atomowe, korekty tej samej pary
    produkt/magazyn trzeba wysyłać po kolei.
  - `ServiceInput`: daty umowy w częściowym `update()` porównywane z zapisanymi
    (422 przy końcu przed początkiem); zmiana samych dat nie odświeża `updatedAt`.
  - `tasks()->update()` z `priority` i innymi polami zapisuje wszystkie (dotąd
    sam priorytet), a częściowy zapis to 422 `task.partialUpdate`.
  - `mail()->send()`: załączniki razem z załącznikami szablonu najwyżej 50 MB
    (422 `body.attachmentsTooLarge`); body JSON do 2 MB i 20 000 struktur (413).
  - `createTicketProcess()`/`createPipelineFunnel()`/`createLeadProcess()` z etapami
    zapisują wszystko albo nic (`process.partialCreate` przy odmowie CRM).
  - `WriteOptions::$failOnInvalidTaxId`: odmowa albo limit GUS to ostrzeżenie
    `taxIdLookup`, nie 422.
  - Daty w filtrach sprawdzane ściśle (pusty `updatedAfter` i nieistniejący dzień
    to 400 `query.invalidDate` zamiast cichego "teraz"), także w `calendars()->events()`;
    `CustomFieldFilter::NotSet` nie łapie już zera w polach liczbowych;
    `wiki()->entries()` z `search` wreszcie zwraca wyniki; `selfcheck()` ma
    informacyjną sekcję `acl`.
- **Zmiana zachowania po stronie API:** od 2.13.0 `leads()->create()` bez opcji
  nie zakłada drugiego leada z tym samym e-mailem albo telefonem, tylko zwraca
  istniejący (HTTP 200, `created === false`). Integracja, która liczy nowe
  leady, musi patrzeć na `$result->created`, a nie na samo `$result->id`.
  Dawne zachowanie daje `new WriteOptions(allowDuplicates: true)`.
- `DuplicateMatch::$id` bierze id z klucza encji operacji (`leadId`,
  `contractorId`...), a pierwszą wartość liczbową tylko awaryjnie - duplikat
  skonwertowanego leada niesie obok `leadId` także `contractorId`.
- PHPDoc `TaskInput::$pipelineItemId`: od API 2.13.0 szansa musi należeć do
  kontrahenta zadania (inaczej 422), a bez `contractorId` zadanie dostaje
  kontrahenta szansy. Wcześniej CRM po cichu nadpisywał kontrahenta albo
  odpinał szansę.
- Udokumentowane nowe filtry list z API 2.12.2 (SDK przekazuje filtry bez własnej
  białej listy, więc działały od razu - PHPDoc deklaruje "komplet wg kontraktu"
  i musiał nadążyć): `notes()->list()` o `id`, `leadId`, `serviceId`, `pipelineId`,
  `body`, `pinned`, `creatorUserId`; `projects()->list()` o `id`, `description`,
  `ownerUserId`, `creatorUserId`; `services()->list()` o `id`, `catalogId`,
  `catalogName`, `billingPeriodId`, `paymentTermId`, `invoiceTypeId`, `salesUserId`,
  `ownerUserId`, `place`, `note`; `serviceCatalog()->list()` o `id`, `currency`,
  `groupName`. Wymagają API >= 2.12.2 - starsza instancja odrzuca nieznany
  parametr błędem 400.

### Naprawione

- PHPDoc i przykłady `assignedTo` pól niestandardowych opisywały id
  użytkowników. To id PODTYPÓW rekordów, w których pole działa (typy notatek,
  procesy zgłoszeń, pozycje katalogu usług, procesy leadowe, lejki sprzedaży),
  i dotyczy tylko encji `note`, `ticket`, `service`, `lead`, `pipeline` - przykład
  `update('contractor', ..., ['assignedTo' => [7, 12]])` był błędny podwójnie.
  Od API 2.14.0 nieistniejący podtyp to 422, więc kod zbudowany na starym opisie
  przestaje przechodzić. Dopisane też reguły `allowUnassign` (wyłącznie bool)
  i kształtu `editableBy`.

## [0.2.0] - 2026-09-07

Wydanie z poprawką adresu domyślnego serwera (0.1.0 nie łączyło się z domyślną
konfiguracją) i dostosowaniem do kontraktu API 2.12.1. Minor, nie patch, bo
`lookup()->phone()` zmienia typy zwracanych rekordów - szczegóły w Zmienione.

### Dodane

- `Note::$url` i `Contact::$url` - gotowy link "otwórz w CRM" do notatki na osi
  czasu kartoteki i do karty osoby (API >= 2.12.0). Przydatne w powiadomieniach
  dla ludzi, zamiast sklejania adresu samodzielnie. Notatka bez kontrahenta
  i kontakt bez powiązanej firmy nie mają gdzie się otworzyć i zwracają `null`;
  na instancjach starszych niż 2.12.0 pola nie ma i też wychodzi `null`.

### Zmienione

- Mapa tras odpowiada kontraktowi API **2.12.1** (dalej 230 tras - w 2.12 nie
  doszła ani nie zniknęła żadna trasa).
- PHPDoc `PhoneCallInput::$duration`: przy statusie `answered` czas trwania
  podawaj zawsze. Od API 2.12.0 jego brak nie jest już błędem 422, ale rozmowa
  wypada z raportu VoIP, bo ten liczy odebrane po czasie rozmowy.
- PHPDoc `Contact::$lastName` i `Lead::$lastName`: udokumentowana walidacja CRM
  (2-65 znaków, litery i typowe znaki nazwisk, cyfra tylko jako pierwszy znak).
  Od API 2.12.0 obowiązuje tak samo przy tworzeniu i aktualizacji - wcześniej
  POST przepuszczał wartości, których PUT już nie przyjmował.
- **Zmiana łamiąca:** `lookup()->phone()` zwraca w `contacts` i `contractors`
  pełne `Contact` i `Contractor` zamiast okrojonych `PhoneLookupContact`
  i `PhoneLookupContractor` (obie klasy usunięte). Od API 2.12.0 endpoint oddaje
  rekordy tego samego kształtu, co `GET /v2/contacts/{id}` i `GET /v2/contractors/{id}`,
  więc identyfikacja dzwoniącego ma od razu e-mail, stanowisko, opiekuna i pola
  niestandardowe, bez drugiego żądania o kartotekę. Nazwy pól używanych dotąd
  (`id`, `firstName`, `lastName`, `phone`, `contractorId`, `contractorIds`)
  są w nowych DTO takie same; zmienia się typ. Flagę `active`, której nie ma
  w kontrakcie kontaktu, czytasz z `$contact->raw['active']`.

### Naprawione

- Domyślny adres API w trybie bezpośrednim wskazuje właściwy serwer SaaS:
  `https://s2.public.api.tillio.app`. Poprzedni adres uniemożliwiał poprawne
  połączenie z domyślną konfiguracją. Zaktualizowano przykłady konfiguracji.

### Bezpieczeństwo

- `download()` przyjmuje wyłącznie adresy HTTP(S) z hostem i bez poświadczeń
  w URL-u; adres jest sprawdzany przed wysyłką. Wcześniej pełny adres szedł
  wprost do cURL, więc `file://` w adresie oddawał zawartość lokalnego pliku,
  a inne schematy pozwalały odpytać usługi wewnętrzne - ryzyko realne wtedy,
  gdy aplikacja przekazuje do `download()` adres pochodzący od użytkownika.
  Niezależnie od tego transport ogranicza cURL do HTTP(S) dla każdego żądania.

## [0.1.0] - 2026-09-06

Pierwsze wydanie. Wymaga Tillio API v2 w wersji **co najmniej 2.0.4**
(funkcje z nowszych wydań API mają wymaganą wersję w PHPDoc metody).

- Pokrycie 100% tras API v2 (230 tras wg kontraktu 2.11.0), pilnowane testem
  kontraktowym mapy metod SDK; pełne porównanie ze specyfikacją OpenAPI
  instancji przez `TILLIO_OPENAPI_FILE`.
- Telefonia (API >= 2.10.0): połączenia telefoniczne (`phoneCalls()`) i SMS
  (`textMessages()`) w tabelach CRM - odczyt, zapis i aktualizacja z przypięciem
  do kontrahenta i notatką; `lookup()->phone()` znajduje kontakty i kontrahentów
  po numerze (kto dzwoni). Konfiguracja integracji Tillio Calls
  (`integrations()`) od API >= 2.11.0.
- Kontakty w relacjach (API >= 2.8.0): przypinanie osób kontaktowych do notatek
  (`notes()->contacts()`/`addContact()`/`removeContact()`, pole `contactIds`),
  `contactId` na zadaniu i wydarzeniu kalendarza; notatka pod kontaktem
  (`contacts()->createNote()`, API >= 2.10.0).
- Komentarze zadań przez API (>= 2.7.0): `tasks()->addComment()`/`updateComment()`,
  załącznik pod komentarzem (`commentId` w `addAttachment()`); załączniki
  szablonów maili (`mail()->templateAttachments()`/`addTemplateAttachment()`/
  `deleteTemplateAttachment()`).
- Komplet filtrów list wg kontraktu (wszystkie zasoby) i nowy wyjątek
  `FeatureNotSupportedException` (501) - funkcja poza wersją CRM instalacji,
  deterministyczny, bez retry.
- Klucz konfiguracji `instanceName` (nagłówek `X-Instance-Name`) dla serwerów
  hostujących wiele instancji CRM pod jednym adresem API; pomijany na produkcji
  z jedną instancją per domena.
- Kalendarze (API >= 2.2.0) i ich wydarzenia (API >= 2.3.0): lista kalendarzy
  z dostępami użytkowników i flagą kalendarza głównego, odczyt wydarzeń
  w zakresie dat, zakładanie wydarzeń z uczestnikami i powiązaniem
  z kontrahentem/zadaniem/zgłoszeniem. Instalacja bez modułu kalendarza
  dostaje deterministyczny `ServiceUnavailableException` zamiast retry.
- Szablony przez API (>= 2.4.0): tworzenie szablonów maili, notatek i zadań
  wraz z kategoriami (odczyt, tworzenie, edycja); pełny cykl typów dokumentów
  generatora - szkic, upload pliku źródłowego z wykryciem zmiennych,
  definicja formularza, aktywacja; kategorie i schematy numeracji dokumentów.
- Pliki pól niestandardowych typu FILE (>= 2.6.0): odczyt, wgranie (multipart)
  i usunięcie pliku z pola przez `customFields()->getFieldFile()` /
  `uploadFieldFile()` / `deleteFieldFile()`, z DTO `CustomFieldFile`
  (wartości pól FILE nie przechodzą przez `customField` w PUT rekordu).
- Dokumentacja dla asystentów AI w `docs/.ai/`: przewodnik ze wspólnymi
  wzorcami (rozwiązywanie osób i słowników na id, podłączenie, wydajne zapytania,
  pola niestandardowe, pliki) plus playbook na każdą domenę - tak, by agent
  zamienił polecenie w języku naturalnym na wywołania SDK bez zgadywania.
- Dwa tryby połączenia w jednym kliencie: bezpośredni (klucz API tenanta)
  i przez proxy platformy (aplikacje marketplace, token z auto-odświeżaniem);
  zasoby nie wiedzą, którym trybem działają.
- Typowane DTO dla każdej encji: odczyt jako `readonly` z pełnym surowym
  rekordem w `raw` (nowe pola API nie giną), zapis przez input-DTO z named
  arguments (null = nie wysyłaj pola) albo tablicę (jawne nulle).
- Wbudowana ochrona przed pułapkami kontraktu: lokalna walidacja
  `duplicateCheck` (koniec z cichymi duplikatami), wymuszone `sort=id` przy
  pełnych przebiegach (koniec z gubionymi rekordami), pusta wartość filtra
  pola niestandardowego tylko przez jawny `CustomFieldFilter::NotSet`.
- Retry z backoffem i limiter okienkowy: ponawiane 429 i 5xx, nigdy operacje
  nieidempotentne (zakładanie użytkowników z jednorazowym hasłem startowym,
  uploady plików, mail z załącznikami).
- Typowana hierarchia wyjątków z kompletem błędów walidacji
  (`{field, code, message}`) i rozróżnieniem odmowy proxy platformy od odmowy
  samego API.
- Upload plików multipart (DMS, załączniki notatek/zadań, załączniki maili)
  i pobieranie przez podpisane linki `downloadUrl`.
- Selfcheck z raportem (HTTP 500 z raportem dryfu to wynik, nie awaria),
  `health()`, `whoami()`, `openapi()`, `modules()`.

[Unreleased]: https://github.com/tillio-crm/api/compare/0.19.1...HEAD
[0.19.1]: https://github.com/tillio-crm/api/compare/0.19.0...0.19.1
[0.19.0]: https://github.com/tillio-crm/api/compare/0.18.0...0.19.0
[0.18.0]: https://github.com/tillio-crm/api/compare/0.17.0...0.18.0
[0.17.0]: https://github.com/tillio-crm/api/compare/0.16.0...0.17.0
[0.16.0]: https://github.com/tillio-crm/api/compare/0.15.0...0.16.0
[0.15.0]: https://github.com/tillio-crm/api/compare/0.14.0...0.15.0
[0.14.0]: https://github.com/tillio-crm/api/compare/0.13.0...0.14.0
[0.13.0]: https://github.com/tillio-crm/api/compare/0.12.1...0.13.0
[0.12.1]: https://github.com/tillio-crm/api/compare/0.12.0...0.12.1
[0.12.0]: https://github.com/tillio-crm/api/compare/0.11.0...0.12.0
[0.11.0]: https://github.com/tillio-crm/api/compare/0.10.0...0.11.0
[0.10.0]: https://github.com/tillio-crm/api/compare/0.9.0...0.10.0
[0.9.0]: https://github.com/tillio-crm/api/compare/0.8.0...0.9.0
[0.8.0]: https://github.com/tillio-crm/api/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/tillio-crm/api/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/tillio-crm/api/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/tillio-crm/api/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/tillio-crm/api/compare/0.3.1...0.4.0
[0.3.1]: https://github.com/tillio-crm/api/compare/0.3.0...0.3.1
[0.3.0]: https://github.com/tillio-crm/api/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/tillio-crm/api/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/tillio-crm/api/releases/tag/0.1.0
