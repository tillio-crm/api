# Playbook: Zadania (tasks)

Realizacja poleceń użytkownika dotyczących zadań: tworzenie, przydzielanie
wykonawcom, terminy, powiązania, komentarze i załączniki. Pisane dla asystenta
AI - zakłada wspólne wzorce z [ai_integration.md](../ai_integration.md)
(zwłaszcza `resolveUserId()` i "Złotą zasadę: nie zgaduj id").

## Model danych w skrócie

Zadanie tworzy się przez `TaskInput`. Przy tworzeniu API WYMAGA:

- `title` (string) - tytuł zadania,
- `assignedUserIds` (list<int>) - NIEPUSTA lista id wykonawców.

Reszta jest opcjonalna: `description`, `priority`, `ownerUserId`,
`contractorId`, `contactId`, `pipelineItemId`, `leadId`, `startDate`, `dueDate`,
`taskStatusId`, `taskTagIds` (API >= 2.21.0), `projectId` (API >= 2.24.0),
`customField`. Pełna lista pól:
`src/Dto/TaskInput.php`.

Kluczowa konsekwencja dla Ciebie: użytkownik NIGDY nie poda `assignedUserIds`
wprost - poda nazwiska. Twoim pierwszym krokiem jest zawsze zamiana nazwisk
na id (patrz niżej).

## Mapowanie intencji użytkownika na dane API

| Użytkownik mówi | Potrzebujesz | Skąd wziąć |
|---|---|---|
| "dla Jana Kowalskiego i Anny Nowak" | `assignedUserIds: [id, id]` | `users()->list(['lastName' => ...])`, dopasuj imię |
| "termin do piątku" / "na 2026-09-10" | `dueDate` (ISO 8601) | policz datę, sformatuj `DATE_ATOM` (uwaga na "najbliższy piątek" - patrz Pułapki) |
| "pilne" / "wysoki priorytet" | `priority` (int) | skala jest stała: `0` standard, `1` wysoki, `2` najwyższy (API >= 2.15.0); inna liczba to 422 |
| "u kontrahenta Acme" | `contractorId` | `contractors()->list(['name' => 'Acme'])` |
| "osoba kontaktowa Jan Kowalski" | `contactId` (API >= 2.8.0) | `contacts()->list([...])`, dopasuj osobę |
| "przy szansie Oferta dla Acme" | `pipelineItemId` | `pipelineItems()->list([...])`, dopasuj szansę (playbook pipeline-items) |
| "status W toku" | `taskStatusId` | `dictionaries()->taskStatuses()`, dopasuj nazwę |
| "otaguj jako #bug" | `taskTagIds` (API >= 2.21.0) | `findByName($client->dictionaries()->taskTags(), '#bug')`; w `update()` podaj KOMPLET tagów |
| "zadania z tagiem #bug" | filtr `taskTagId` | `tasks()->list(['taskTagId' => $tagId])` (jeden tag na żądanie) |
| "prowadzący: Piotr" | `ownerUserId` | `resolveUserId()` jak wykonawcy |
| "usuń to zadanie" | `delete(taskId)` | id z `tasks()->list([...])`; potwierdź z użytkownikiem (API >= 2.36.0, patrz Warianty) |

## Scenariusz flagowy: zadanie dla wielu osób z zespołu

Polecenie użytkownika: *"Dodaj zadanie 'Przygotować ofertę dla Acme' dla Jana
Kowalskiego, Anny Nowak, Piotra Wisniewskiego i Marii Zajac, termin na
przyszly piatek."*

Twój tok postępowania:

1. Wyłuskaj z polecenia: tytuł, listę osób, termin.
2. Zamień KAŻDĄ osobę na `userId` (odpytując `users()`), zbierając też te,
   których nie dało się jednoznacznie rozwiązać.
3. Jeśli któraś osoba jest niejednoznaczna albo nieznana - PRZERWIJ i dopytaj,
   nie twórz zadania z niekompletnym zespołem.
4. Policz datę terminu i sformatuj do ISO 8601.
5. Utwórz zadanie i zwróć potwierdzenie z id.

```php
use TillioCrm\Api\Dto\TaskInput;

// Krok 1: dane z polecenia (Ty je wyłuskujesz z tekstu użytkownika).
$title = 'Przygotowac oferte dla Acme';
$people = [
    ['firstName' => 'Jan',   'lastName' => 'Kowalski'],
    ['firstName' => 'Anna',  'lastName' => 'Nowak'],
    ['firstName' => 'Piotr', 'lastName' => 'Wisniewski'],
    ['firstName' => 'Maria', 'lastName' => 'Zajac'],
];

// Krok 2 + 3: rozwiąż każdą osobę na id; zbierz problemy zamiast zgadywać.
$assignedUserIds = [];
$problems = [];
foreach ($people as $p) {
    try {
        // resolveUserId() z ai_integration.md: rzuca przy zeru/wielu trafieniach.
        $assignedUserIds[] = resolveUserId($client, $p['firstName'], $p['lastName']);
    } catch (RuntimeException $e) {
        $problems[] = $p['firstName'] . ' ' . $p['lastName'] . ': ' . $e->getMessage();
    }
}

if ($problems !== []) {
    // NIE twórz zadania z niepelnym zespolem - oddaj liste do wyjasnienia userowi.
    throw new RuntimeException("Nie rozwiazano wszystkich osob:\n" . implode("\n", $problems));
}

// Krok 4: termin. "Przyszly piatek" liczymy jako NASTEPNY piatek.
// UWAGA: 'next friday' w PHP pomija dzisiaj, gdy dzis JEST piatek - patrz
// Pulapki. Godzina 17:00 to zalozenie (koniec dnia roboczego); gdy uzytkownik
// nie poda godziny, mozesz ja przyjac albo dopytac.
$dueDate = (new DateTimeImmutable('next friday'))->setTime(17, 0)->format(DATE_ATOM);

// Krok 5: utworzenie zadania. assignedUserIds jest wymagane i niepuste - mamy je.
// create() zwraca WriteResult: ->id (id zadania), ->created (czy utworzono),
// ->warnings (ciche korekty - warto pokazac userowi).
$result = $client->tasks()->create(new TaskInput(
    title: $title,
    assignedUserIds: $assignedUserIds,
    dueDate: $dueDate,
));

// Potwierdzenie dla użytkownika:
echo "Utworzono zadanie #{$result->id} dla " . count($assignedUserIds) . " osob, termin {$dueDate}.\n";
```

Co zwrócić użytkownikowi: numer zadania (`$result->id`), liczbę i (jeśli pomocne)
nazwiska przydzielonych osób oraz termin. Jeśli krok 3 wykrył problem - zamiast
tworzyć, zapytaj o brakujące/niejednoznaczne osoby (najlepiej prosząc o e-mail).
`WriteResult` niesie też `->warnings` (ciche korekty normalizacji) - jeśli
niepuste, pokaż je użytkownikowi.

## Warianty

### Powiązanie z kontrahentem

Gdy zadanie dotyczy konkretnej firmy ("zadanie u kontrahenta Acme"), rozwiąż
najpierw `contractorId` (patrz playbook kontrahentów), potem podaj go w input:

```php
$contractor = $client->contractors()->list(['name' => 'Acme', 'limit' => 1])->first();
if ($contractor === null) {
    throw new RuntimeException('Nie znaleziono kontrahenta Acme - dopytaj albo zaloz kartoteke.');
}

$client->tasks()->create(new TaskInput(
    title: 'Telefon do klienta',
    assignedUserIds: [$userId],
    contractorId: $contractor->id,
));
```

### Status zadania z nazwy

```php
// Status per wykonawca ze słownika; dopasuj nazwę podaną przez użytkownika.
$statusId = findByName($client->dictionaries()->taskStatuses(), 'W toku');
$client->tasks()->create(new TaskInput(
    title: 'Wdrozenie',
    assignedUserIds: [$userId],
    taskStatusId: $statusId,   // null jesli nazwa nie pasuje - wtedy dopytaj
));
```

### Tagi zadania (API >= 2.21.0)

`taskTagIds` to lista id ze słownika `dictionaries()->taskTags()`. W `create()`
tagi są przypinane razem z zadaniem, w `update()` lista jest KOMPLETNA - zastępuje
dotychczasowe tagi, więc żeby dołożyć tag, odczytaj zadanie i dopisz do jego listy.

```php
$bugTagId = findByName($client->dictionaries()->taskTags(), '#bug');   // null = dopytaj

// Nowe zadanie od razu z tagiem.
$client->tasks()->create(new TaskInput(
    title: 'Poprawic eksport faktur',
    assignedUserIds: [$userId],
    taskTagIds: [$bugTagId],
));

// Dolozenie tagu do istniejacego zadania: komplet = obecne + nowy.
$task = $client->tasks()->get($taskId);
$client->tasks()->update($taskId, new TaskInput(
    taskTagIds: array_values(array_unique([...$task->taskTagIds, $bugTagId])),
));

// Zdjecie wszystkich tagow.
$client->tasks()->update($taskId, new TaskInput(taskTagIds: []));

// Zadania z tagiem.
$page = $client->tasks()->list(['taskTagId' => $bugTagId]);
```

### Komentarz do zadania (zapis od API >= 2.7.0)

Odczyt wątku działa wszędzie; dopisywanie i edycja komentarzy wymaga API >= 2.7.0.
`addComment()`/`updateComment()` zwracają `TaskComment` (nie `WriteResult`).
`body` to HTML, `parentCommentId` robi z komentarza odpowiedź w wątku.

```php
use TillioCrm\Api\Dto\TaskCommentInput;
use TillioCrm\Api\Transport\FileUpload;

// Odczyt watku komentarzy istniejacego zadania:
$comments = $client->tasks()->comments($taskId);   // list<TaskComment>

// Dopisanie komentarza (API >= 2.7.0). body to HTML; zwraca TaskComment (nie
// WriteResult). parentCommentId = odpowiedz w watku pod istniejacym komentarzem.
$comment = $client->tasks()->addComment($taskId, new TaskCommentInput(
    body: '<p>Klient prosi o przesuniecie terminu na piatek.</p>',
));

// Odpowiedz pod tym komentarzem (watek).
$reply = $client->tasks()->addComment($taskId, new TaskCommentInput(
    body: '<p>Przesunieto, poinformowalem zespol.</p>',
    parentCommentId: $comment->id,
));

// Edycja tresci komentarza (API >= 2.7.0).
$client->tasks()->updateComment($taskId, $comment->id, new TaskCommentInput(
    body: '<p>Klient prosi o przesuniecie terminu na przyszly piatek.</p>',
));

// Zalacznik POD komentarzem: podaj commentId trzecim argumentem (API >= 2.7.0).
// Bez commentId zalacznik laduje na zadaniu. Upload multipart, BEZ retry.
$client->tasks()->addAttachment($taskId, FileUpload::fromPath('/sciezka/do/plik.pdf'), $comment->id);
```

### Załącznik do zadania

```php
use TillioCrm\Api\Transport\FileUpload;

// Upload jest multipart i BEZ retry (powtorka po timeoutcie zostawilaby drugi plik).
// Bez commentId zalacznik siedzi na zadaniu; z commentId (API >= 2.7.0) - pod komentarzem.
$client->tasks()->addAttachment($taskId, FileUpload::fromPath('/sciezka/do/plik.pdf'));
```

### Usunięcie zadania (API >= 2.36.0)

```php
// Zadanie znika RAZEM Z PODZADANIAMI, komentarzami i zalacznikami.
// Kopia lezy w koszu API 7 dni; przywracania zadan przez API jeszcze nie ma.
$deleted = $client->tasks()->delete($taskId);   // DeletedRecord
$deleted->subtasks;          // ile podzadan usunieto razem z zadaniem
$deleted->restorableUntil;
$deleted->alreadyDeleted;    // true = usuniete wczesniej przez API (powtorzone wywolanie)
```

### Szablon zadania (API >= 2.4.0)

Jeśli w instancji są szablony zadań, możesz je wypisać i użyć jako punktu
wyjścia (nazwa, domyślni wykonawcy, szacowany czas, termin w dniach):

```php
$categories = $client->tasks()->templateCategories();  // kategorie szablonow
$templates = $client->tasks()->templates();            // szablony (API >= 2.23.0, uprawnienie task.templateAdmin)
$template = $client->tasks()->getTemplate($templates[0]->id);
// $template->title, ->body, ->assignedUserIds, ->tagIds, ->eta, ->dueInDays, ->active
// zakladanie szablonu: Tasks::createTemplate i docs/examples/tasks.md
```

`templates()` zwraca takze szablony nieaktywne (`active: false`) - do
podpowiedzi bierz tylko aktywne. Bez uprawnienia `task.templateAdmin` lista
konczy sie 403, a na instancji < 2.23.0 trasa odczytu nie istnieje (405).

## Pułapki

- **`delete()` zabiera podzadania i nie ma przywracania przez API.** Przed
  usunięciem sprawdź, czy zadanie ma podzadania, i potwierdź z użytkownikiem.
  Kopia leży w koszu API 7 dni - w tym czasie dane odtwarza administrator Tillio,
  SDK nie ma `tasks()->restore()`. Brak uprawnienia do usuwania = 403.
- **`assignedUserIds` jest wymagane i niepuste.** Zadanie bez wykonawcy = 422.
  Zawsze rozwiąż przynajmniej jedną osobę przed `create()`.
- **Nie zgaduj `userId`.** Kilku pracowników może mieć to samo nazwisko -
  `resolveUserId()` celowo rzuca przy wielu trafieniach. Dopytaj o e-mail.
- **Daty w ISO 8601 z offsetem strefy** (`DATE_ATOM`, np.
  `2026-09-10T17:00:00+02:00`). Inny format to 400.
- **`taskStatusId` z nazwy bywa null**, gdy użytkownik poda nazwę spoza słownika
  danej instancji - wtedy dopytaj, nie wstawiaj przypadkowego id.
- **Odczyt vs zapis**: `Task` (odczyt) ma pola, których `TaskInput` nie przyjmuje
  (np. `estimatedTime`, `endDate`) - są ustawiane po stronie CRM.
- **Zadanie w projekcie: `projectId` (API >= 2.24.0).** W `create()` zakłada
  zadanie w projekcie (`projects()`); zadanie dostaje kontrahenta projektu, więc
  `contractorId` razem z `projectId` to 422. W `update()` przepina zadanie
  (z podzadaniami) do innego projektu, a `['projectId' => null]` odpina je.
  Nieistniejący albo zarchiwizowany projekt to 422. Na starszej instancji pole
  jest odrzucane jako nieznane.
- **`pipelineItemId` musi pasować do kontrahenta zadania (API >= 2.13.0).** Szansa
  innego kontrahenta niż `contractorId` to 422 na `pipelineItemId`; bez
  `contractorId` zadanie dostaje kontrahenta szansy. W `update()` sama zmiana
  `contractorId` odpina szansę, a przejście do szansy innego kontrahenta wymaga
  `contractorId` i `pipelineItemId` razem. Odpięcie szansy: tablica
  `['pipelineItemId' => null]` (w `TaskInput` null znaczy "nie wysyłaj", a pusty
  string nie odpina). Zadania szansy odczytasz przez
  `tasks()->list(['pipelineItemId' => $id])` (pole `Task->pipelineItemId`).
- **`priority` to enum `0|1|2`** (0 standard, 1 wysoki, 2 najwyższy; API >= 2.15.0).
  Inna wartość to 422 `body.invalidValue` przed zapisem - ta sama skala obowiązuje
  w zgłoszeniach i leadach.
- **`priority` razem z innymi polami w `update()`** (API >= 2.14.0). CRM zapisuje
  priorytet osobną operacją, więc API robi dwa zapisy i lądują wszystkie pola.
  Gdy drugi zapis się nie uda, dostaniesz 422 `task.partialUpdate` z listą pól
  zapisanych i odrzuconych - to zapis częściowy, nie "nic się nie stało". Na
  instancji < 2.14.0 takie żądanie zapisywało SAM priorytet z odpowiedzią 200.
- **"Najbliższy piątek" a `next friday`.** PHP `new DateTimeImmutable('next friday')`
  daje NASTĘPNY piątek i POMIJA dzisiaj, gdy dziś jest piątek. Jeśli użytkownik
  mówi "najbliższy piątek" (zwykle: najwcześniejszy nadchodzący, także dziś),
  obsłuż dziś-piątek osobno:
  ```php
  $now = new DateTimeImmutable('now');
  $friday = (int) $now->format('N') === 5 ? $now : new DateTimeImmutable('next friday');
  $dueDate = $friday->setTime(17, 0)->format(DATE_ATOM);
  ```
- **Godzina terminu bywa niepodana.** Gdy użytkownik poda tylko dzień, przyjmij
  rozsądną godzinę (np. koniec dnia roboczego) ALBO dopytaj - nie wstawiaj cicho
  losowej wartości bez świadomości, że to założenie.
- **`taskTagIds` w `update()` ZASTĘPUJE tagi (API >= 2.21.0).** Wysłanie samego
  nowego tagu zdejmie pozostałe - dołożenie tagu to `[...$task->taskTagIds, $id]`,
  a `[]` zdejmuje wszystkie. Nieznany tag to 422 na `taskTagIds` i nic się nie
  zapisuje. Na instancji < 2.21.0 pole jest nieznane (422 `body.unknownField`),
  a `Task->taskTagIds` wychodzi puste. Szablon zadania ma osobne pole `tagIds`.
- **`create()` zwraca `WriteResult`** (`->id`, `->created`, `->warnings`,
  `isDuplicate()`), nie samo id. Szczegóły: sekcja "Co zwracają zapisy"
  w [ai_integration.md](../ai_integration.md).
- **Zapis komentarzy wymaga API >= 2.7.0, `contactId` API >= 2.8.0.**
  `addComment()`/`updateComment()` (oraz `commentId` w `addAttachment()`) i pole
  `contactId` na starszej instancji zwrócą `FeatureNotSupportedException` (501) -
  nie ponawiaj, zaktualizuj CRM. Odczyt komentarzy (`comments()`) działa niezależnie.
- **`addComment()` zwraca `TaskComment`, nie `WriteResult`.** Nie szukaj tu
  `->created` ani `isDuplicate()` - masz pełne DTO komentarza (`->id` to id
  komentarza, użyjesz go jako `parentCommentId` albo `commentId` załącznika).
