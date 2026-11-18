# Pola niestandardowe (custom fields)

Pola niestandardowe to dodatkowe pola definiowane per encja (kontrahent, kontakt,
lead, ...) ponad standardowy zestaw. Ten dokument mówi, jak czytać i zapisywać
ICH WARTOŚCI na rekordach oraz jak zarządzać ich DEFINICJAMI. Filtrowanie po
polach niestandardowych opisuje [../queries/README.md](../queries/README.md),
a pliki pól typu FILE - [../files/README.md](../files/README.md).

## Dwie warstwy: definicje i wartości

- **Definicja** - opisuje pole (nazwa, typ, przypisania). Zarządza nią zasób
  `customFields()`. Klucz pola (`key`) GENERUJE CRM z etykiety - nie da się go
  narzucić; odczytaj go po założeniu i zapisz po swojej stronie.
- **Wartość** - konkretna dana na rekordzie, w kluczu `customField[<key>]`
  (odczyt i zapis kontrahenta, leada, ...). NIE zarządza nią `customFields()` -
  wartości ustawia się w input-DTO danej encji przez pole `customField`.

## Odczyt wartości na rekordzie

Każdy odczyt rekordu niesie `customField` (mapa `key => wartość`). Typ wartości
zależy od typu pola:

```php
$contractor = $client->contractors()->get(42);
$erpId = $contractor->customField['erp_id'] ?? null;   // np. string
```

Kształt wartości wg typu pola (kolumna `type` w definicji):

| Typ pola | Wartość w `customField[key]` |
|---|---|
| `STR`, `TEXT`, `VARCHAR`, `INT`, `DECIMAL`, `DATETIME` | skalar (string/liczba; kwoty jako string dziesiętny) |
| `SELECT` | wybrana opcja (string) |
| `MULTISELECT`, `USERS` | lista wartości |
| `CONTRACTOR`, `PRODUCT`, `PROJECT` | id powiązanego rekordu (pola wielowartościowe: lista id) |
| `SALESPIPELINE` | id powiązanej szansy sprzedaży (pole wielowartościowe: lista id), API >= 2.8.0 |
| `FILE` | obiekt `{fileName, mimeType, sizeBytes, storagePath, fileUrl}` albo `null` |

## Zapis wartości na rekordzie

Wartości pól ustawia się przez `customField` w input-DTO encji (mapa `key => wartość`):

```php
use TillioCrm\Api\Dto\ContractorInput;

$client->contractors()->update(42, new ContractorInput(
    customField: ['erp_id' => 'OPT-8123', 'segment' => 'premium'],
));
```

Pola WIELOWARTOŚCIOWE (`MULTISELECT`, wielowartościowe `PRODUCT`,
`SALESPIPELINE`) przyjmują przy zapisie LISTĘ wartości - nawet dla jednej
wartości podaj listę (API >= 2.9.0):

```php
$client->contractors()->update(42, new ContractorInput(
    customField: [
        'branze'   => ['IT', 'produkcja'],   // MULTISELECT: lista opcji
        'produkty' => ['12', '15'],          // wiele id produktow
        'szanse'   => ['3'],                 // jedna wartosc, ale nadal LISTA
    ],
));
```

WYJĄTEK: pola typu **FILE**. Ich wartości NIE przechodzą przez `customField`
w PUT (core je odrzuca) - plik wgrywa się osobną metodą, patrz niżej.

## Definicje: odczyt, zakładanie, przypisania

```php
use TillioCrm\Api\Dto\CustomFieldInput;

// Lista definicji encji - stad bierzesz `key` do adresowania wartosci.
$defs = $client->customFields()->list('contractor');
foreach ($defs as $def) {
    // $def->key, $def->name, $def->type (STR/SELECT/FILE/...), $def->required
}

// Zalozenie pola (wymaga klucza API administratora). Klucz nadaje CRM - odczytaj z wyniku.
$result = $client->customFields()->create(new CustomFieldInput(
    entity: 'contractor',
    name: 'ERP ID',
    type: 'STR',
    editableBy: ['userIds' => [7]],   // ACL: kto edytuje; PODAJ ZAWSZE (patrz Pulapki)
));
$key = $result->data['key'];   // np. "contractor_str_3" - zapisz po swojej stronie

// Zmiana PRZYPISANIA pola do PODTYPOW rekordow. Tylko encje z przypisaniami:
// note (typy notatek), ticket (procesy zgloszen), service (pozycje katalogu uslug),
// lead (procesy leadowe), pipeline (lejki). assignedTo to KOMPLETNA lista docelowa.
$client->customFields()->update('pipeline', 'pipeline_str_3', ['assignedTo' => [3, 4, 5]]);

// Pole dla WSZYSTKICH lejkow istniejacych w chwili zapisu (API >= 2.17.0) - bez
// zbierania id. Nowego lejka CRM sam nie dopnie: powtorz to wywolanie po jego
// dodaniu, lista tylko urosnie (nic nie jest odpinane).
$client->customFields()->update('pipeline', 'pipeline_str_3', ['assignedTo' => 'all']);
```

Zakładaj pola IDEMPOTENTNIE: etykieta (`name`) jest unikalna w encji, więc
najpierw `list()`, twórz tylko brakujące. `assignedTo: 'all'` działa też przy
zakładaniu (`CustomFieldInput`, API >= 2.17.0).

## Opcje pól wyboru: dopisywanie (API >= 2.17.0)

Pole SELECT albo MULTISELECT dowolnej encji dostaje nowe opcje przez
`appendOptions()`. API TYLKO dopisuje: nazwy już obecne pomija, istniejące opcje
zostawia bez zmian (id, kolor, kolejność). Możesz więc przy każdej synchronizacji
wysyłać pełną listę oczekiwanych opcji - powtórka niczego nie zmienia.

```php
use TillioCrm\Api\Dto\CustomFieldOptionInput;

// Kanaly pozyskania leadow utrzymywane przez integracje - lista pelna, nie roznica.
$field = $client->customFields()->appendOptions('lead', 'leads_select_3', [
    'Facebook Lead Ads',
    new CustomFieldOptionInput('Polecenie', '#00aa00'),   // opcja z kolorem
]);

// Wynik to KOMPLET opcji pola po zapisie. W rekordach i filtrach uzywasz ID opcji
// (value), nie nazwy - optionValue() tlumaczy nazwe na id.
$polecenie = $field->optionValue('Polecenie');
$client->leads()->update($leadId, new TillioCrm\Api\Dto\LeadInput(
    customField: ['leads_select_3' => $polecenie],
));
```

Opcje i przypisania można zmienić jednym żądaniem:
`update($entity, $key, new CustomFieldUpdateInput(assignedTo: 'all', options: [...]))`
(typowany widok wyniku: `CustomFieldUpdateResult::fromArray($result->data)`).

## Pole URL: tekst linku i sposób otwarcia (API >= 2.18.0)

Pole typu `URL` jest w CRM klikalnym linkiem. `config.anchor` to tekst linku zamiast
adresu (do 100 znaków; pusty = CRM pokazuje sam adres), `config.target` - sposób
otwarcia: `CustomFieldInput::LINK_NEW_TAB` (`_blank`, domyślnie), `LINK_SAME_TAB`
(`_self`) albo `LINK_IFRAME` (`iframe`, ramka w CRM - strona docelowa musi pozwalać
na osadzanie). Opcji „modal" CRM nie ma; wartość spoza listy to 422.

```php
use TillioCrm\Api\Dto\CustomFieldInput;

// Zalozenie pola z linkiem otwieranym w nowej karcie.
$client->customFields()->create(new CustomFieldInput(
    entity: 'contractor',
    name: 'Tillio Calls URL',
    type: 'URL',
    config: ['anchor' => 'Otworz w Tillio Calls', 'target' => CustomFieldInput::LINK_NEW_TAB],
    editableBy: ['userIds' => [7]],
));

// Pole juz istnieje (np. zalozone samym type: URL) - idempotentna poprawka linku.
foreach ($client->customFields()->list('contractor') as $def) {
    if ($def->name === 'Tillio Calls URL' && $def->isLink() && $def->linkAnchor() === '') {
        $client->customFields()->updateLink('contractor', (string) $def->key, anchor: 'Otworz w Tillio Calls');
    }
}

// Wartosc pola: PELNY adres z https:// - bez schematu API odpowie 422 na customField[<key>].
$client->contractors()->update(42, new TillioCrm\Api\Dto\ContractorInput(
    customField: [$key => 'https://calls.tillio.app/c/123'],
));
```

W odczycie definicji `type` pola URL to `VARCHAR` (ten sam typ kolumny mają e-mail,
telefon i domena) - rodzaj pola rozpoznaje `isLink()` po `config.validation`.

## Pliki w polu typu FILE (API >= 2.6.0)

Pole FILE ma osobne metody - wartości nie idą przez `customField`:

```php
use TillioCrm\Api\Transport\FileUpload;

// Wgranie (multipart, zastepuje poprzedni plik, limit 25 MB, bez retry).
$file = $client->customFields()->uploadFieldFile('contractor', 42, 'contractor_file_2', FileUpload::fromPath('/sciezka/umowa.pdf'));

// Odczyt metadanych + swiezy downloadUrl (null = pole bez pliku).
$file = $client->customFields()->getFieldFile('contractor', 42, 'contractor_file_2');
if ($file !== null && $file->downloadUrl !== null) {
    $bytes = $client->download($file->downloadUrl);
}

// Usuniecie pliku z pola.
$client->customFields()->deleteFieldFile('contractor', 42, 'contractor_file_2');
```

Encje z polami FILE: `contractor`, `contact`, `note`, `lead`, `ticket`,
`service`, `project`, `pipeline`, `order` (od API 2.20.0; zadania NIE mają tej końcówki). Pełny opis:
[../files/README.md](../files/README.md).

## Custom field jako klucz deduplikacji

W upsertach i tworzeniu z `duplicateCheck` można szukać duplikatu po polu
niestandardowym, prefiksując klucz `custom:`:

```php
use TillioCrm\Api\Dto\WriteOptions;

$client->contractors()->create($input, new WriteOptions(duplicateCheck: ['custom:erp_id']));
```

STRAŻNIK: jeśli `duplicateCheck` wskazuje `custom:erp_id`, to `customField['erp_id']`
MUSI mieć wartość w tym samym payloadzie - inaczej SDK rzuca
`IncompleteDuplicateCheckException` przed wysłaniem (API pominęłoby warunek
i mogłoby założyć duplikat).

## Pułapki

- **`key` generuje CRM.** Nie zgadujesz go - odczytujesz z `list()` albo z wyniku
  `create()`. Etykieta (`name`) jest unikalna, klucz jest pochodną.
- **`assignedTo` to id PODTYPÓW, nie użytkowników.** Dotyczy wyłącznie encji
  `note`, `ticket`, `service`, `lead`, `pipeline` i dla nich jest wymagane już
  przy zakładaniu. Dostęp osób do pola ustawia `editableBy`. Od API 2.14.0
  nieistniejący podtyp to 422 i pole nie powstaje.
- **Zwężenie `assignedTo` kasuje dane.** Usunięcie podtypu z listy kasuje
  wartości pola w rekordach tego podtypu - dlatego wymaga `allowUnassign: true`.
  Tylko bool: napis `"false"` był dotąd brany za zgodę; od API 2.14.0 to 422.
- **`'all'` to podtypy z chwili zapisu, nie "także przyszłe".** CRM przypisuje pole
  zawsze do konkretnych id; nowy lejek albo proces trzeba dopiąć, powtarzając
  `update(..., ['assignedTo' => 'all'])`. `assignedTo` przy encji bez podtypów
  (np. `contractor`) to 422 na tym polu.
- **Opcji nie usuwasz ani nie wyłączasz przez API.** `appendOptions()` tylko
  dopisuje. Zmiana NAZWY istniejącej opcji jest od API 2.23.0: w `update()` opcja
  z `value` (`new CustomFieldOptionInput(name: 'Nowa nazwa', value: 2)`, `value` =
  id opcji z `list()`) - wartości w rekordach zostają. `options` przy polu innego
  typu niż SELECT/MULTISELECT i pusta lista opcji w `update()` to 422.
- **Etykietę pola zmienisz od API 2.23.0** - `update()` z `name` (unikalna w encji,
  do 128 znaków). Klucz pola i wartości w rekordach się nie zmieniają.
- **Liczba z miejscami po przecinku to `type: 'DECIMAL'`** (API >= 2.23.0; bez
  `config.precision` 2 miejsca). Na starszej instancji to samo daje `INT`
  z `config.precision > 0`. Pole SELECT/MULTISELECT od API 2.23.0 można założyć
  bez opcji i dopisać je później.
- **`editableBy` tylko w kształcie `{userIds, departmentIds, groupIds}`.** Inny
  kształt (`userId`, płaska lista id) od API 2.14.0 to 422 - wcześniej powstawało
  pole widoczne dla wszystkich.
- **`editableBy` przy zakładaniu podawaj ZAWSZE.** Pole założone bez ACL przyjmuje
  odczyt, ale KAŻDY zapis wartości kończy się 422 - i definicji nie da się
  poprawić (trzeba założyć nowe pole).
- **`SELECT`/`MULTISELECT` wymagają `options`** w definicji; wyszukiwanie
  duplikatów po polu wyboru nie zadziała (tylko INT/STR/VARCHAR).
- **Pola wielowartościowe piszesz LISTĄ, nawet dla jednej wartości** (API >= 2.9.0).
  `MULTISELECT`, wielowartościowe `PRODUCT` i `SALESPIPELINE` przyjmują
  `['12', '15']`, a nie goły skalar - pojedynczą wartość też opakuj w listę.
  Na instancji < 2.9.0 lista wartości odpadnie z `FeatureNotSupportedException`
  (501) - nie ponawiaj, zaktualizuj CRM.
- **Typ `SALESPIPELINE` wymaga API >= 2.8.0.** Założenie definicji tego typu na
  starszej instancji nie przejdzie - sprawdź `$client->health()['version']`.
- **Pole FILE nie przez `customField`.** Zapis/odczyt pliku to osobne metody
  `*FieldFile()`, nie `customField` w PUT rekordu.
- **`custom:<key>` w `duplicateCheck` wymaga wartości** w `customField[<key>]`
  tego samego żądania (strażnik lokalny).
- **Wartości URL, e-mail, telefonu i domeny API sprawdza przed zapisem** (API >= 2.18.0):
  URL tylko z `http://`/`https://`, telefon same cyfry (opcjonalnie `+`, min. 9 znaków),
  domena bez schematu. Zła wartość = 422 na `customField[<key>]`, rekord się nie zapisuje.
  Starsze instancje odrzucały ją ogólnym błędem bez nazwy pola, a przy zadaniu tylko
  ostrzeżeniem po zapisie.
- **Filtr po wartości pustej** = `CustomFieldFilter::NotSet`, nie pusty string
  (patrz [../queries/README.md](../queries/README.md)).
