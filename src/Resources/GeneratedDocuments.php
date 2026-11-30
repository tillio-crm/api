<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\CategoryInput;
use TillioCrm\Api\Dto\DocumentCategory;
use TillioCrm\Api\Dto\DocumentDocx;
use TillioCrm\Api\Dto\DocumentGeneration;
use TillioCrm\Api\Dto\DocumentNumeration;
use TillioCrm\Api\Dto\DocumentNumerationInput;
use TillioCrm\Api\Dto\DocumentType;
use TillioCrm\Api\Dto\DocumentTypeInput;
use TillioCrm\Api\Dto\GeneratedDocument;
use TillioCrm\Api\Dto\GeneratedDocumentInput;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;
use TillioCrm\Api\Transport\FileUpload;

/**
 * Generator dokumentów (oferty, umowy z szablonów) z publikacją online.
 * PDF pobiera się przez `downloadUrl` z {@see GeneratedDocument} - świeży
 * po `get()`, TTL ~1 minuta.
 *
 * Od API 2.4.0 typy dokumentów zakłada się w pełnym cyklu przez API:
 * `createType()` (szkic) -> `uploadTypeSource()` (plik źródłowy, wykrycie
 * zmiennych `{{...}}`) -> `updateTypeForm()` (formularz mapujący zmienne na
 * pola) -> `activateType()`. Szkic (`draft`) schodzi automatycznie, gdy
 * formularz pokryje wszystkie zmienne pliku źródłowego.
 */
final readonly class GeneratedDocuments extends Resource
{
    /**
     * `GET /v2/document/types` - typy dokumentów z szablonami
     * (typ z `requiresTemplate` wymaga `templateId` przy generowaniu).
     *
     * `$includeInactive = true` (API >= 2.4.0) pokazuje też szkice i typy
     * nieaktywne; parametr nie jest wtedy wysyłany na starszych wartościach,
     * więc domyślne wywołanie działa też na API 2.0.4.
     *
     * @return list<DocumentType>
     */
    public function types(bool $includeInactive = false): array
    {
        return self::mapList(
            $this->client->get('v2/document/types', $includeInactive ? ['includeInactive' => true] : []),
            DocumentType::fromArray(...),
        );
    }

    /**
     * `GET /v2/document/categories` - kategorie typów dokumentów (płaskie
     * drzewo po `parentId`; kategorie `system` są tylko do odczytu).
     * Wymaga API >= 2.4.0.
     *
     * @return list<DocumentCategory>
     */
    public function categories(): array
    {
        return self::mapList($this->client->get('v2/document/categories'), DocumentCategory::fromArray(...));
    }

    /**
     * `POST /v2/document/categories` - nowa kategoria (wymagane `name`).
     * Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function createCategory(CategoryInput|array $input): DocumentCategory
    {
        return DocumentCategory::fromArray(self::single(
            $this->client->post('v2/document/categories', self::payload($input)),
        ));
    }

    /**
     * `PUT /v2/document/categories/{id}` - edycja nazwy, rodzica i priorytetu
     * (kategorii `system` nie da się edytować). Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function updateCategory(int $id, CategoryInput|array $input): DocumentCategory
    {
        return DocumentCategory::fromArray(self::single(
            $this->client->put('v2/document/categories/' . $id, self::payload($input)),
        ));
    }

    /**
     * `GET /v2/document/numerations` - schematy numeracji dokumentów
     * (do wyboru `numerationId` przy zakładaniu typu). Wymaga API >= 2.4.0.
     *
     * @return list<DocumentNumeration>
     */
    public function numerations(): array
    {
        return self::mapList($this->client->get('v2/document/numerations'), DocumentNumeration::fromArray(...));
    }

    /**
     * `POST /v2/document/numerations` - nowy schemat numeracji (API >= 2.24.0).
     * Wymagane `schema` z `[NR]`; id trafia potem do `numerationId` typu dokumentu.
     * Wymaga uprawnień administratora szablonów dokumentów. Usuwania przez API nie ma.
     * Schemat, który już istnieje, to 422 `body.duplicateValue` na polu `schema`
     * z id istniejącej numeracji w komunikacie (od API 2.26.1; wcześniej ogólny błąd zapisu).
     *
     * @param DocumentNumerationInput|array<string, mixed> $input
     */
    public function createNumeration(DocumentNumerationInput|array $input): DocumentNumeration
    {
        return DocumentNumeration::fromArray(self::single(
            $this->client->post('v2/document/numerations', self::payload($input)),
        ));
    }

    /**
     * `PUT /v2/document/numerations/{id}` - zmiana schematu numeracji (API >= 2.24.0).
     * Działa na KOLEJNE dokumenty - numery już wystawione się nie zmieniają.
     * Brak schematu = 404 `documentNumeration.notFound`; schemat zajęty przez inną
     * numerację = 422 `body.duplicateValue` (od API 2.26.1).
     *
     * @param DocumentNumerationInput|array<string, mixed> $input
     */
    public function updateNumeration(int $id, DocumentNumerationInput|array $input): DocumentNumeration
    {
        return DocumentNumeration::fromArray(self::single(
            $this->client->put('v2/document/numerations/' . $id, self::payload($input)),
        ));
    }

    /**
     * `POST /v2/document/types` - nowy typ dokumentu jako SZKIC (wymagane
     * `name`). Dalszy cykl: {@see uploadTypeSource()}, {@see updateTypeForm()},
     * {@see activateType()}. Wymaga API >= 2.4.0.
     *
     * @param DocumentTypeInput|array<string, mixed> $input
     */
    public function createType(DocumentTypeInput|array $input): DocumentType
    {
        return DocumentType::fromArray(self::single(
            $this->client->post('v2/document/types', self::payload($input)),
        ));
    }

    /**
     * `POST /v2/document/types/{id}/source` - upload pliku źródłowego typu
     * (multipart, pole `file`; szablon Google Docs). API wykrywa w pliku
     * zmienne `{{...}}` i zwraca je w wyniku. BEZ RETRY jak każdy upload.
     *
     * Wymaga API >= 2.4.0.
     *
     * @return array<string, mixed> `{id, variables, draft, templateVersion, sourceMime}`
     */
    public function uploadTypeSource(int $typeId, FileUpload $file): array
    {
        return self::single($this->client->postMultipart(
            sprintf('v2/document/types/%d/source', $typeId),
            [],
            ['file' => $file],
        ));
    }

    /**
     * `PUT /v2/document/types/{id}/form` - definicja formularza typu: grupy
     * pól mapujące zmienne pliku źródłowego (wymagane `formFields`; opcjonalny
     * `formHtml` generuje panel CRM - API może pominąć). Gdy formularz pokryje
     * wszystkie zmienne, `draft` schodzi automatycznie. Wymaga API >= 2.4.0.
     *
     * @param array{formFields: list<array<string, mixed>>, formHtml?: string|null} $input
     *
     * @return array<string, mixed> `{id, draft, templateVersion, variables, missingVariables}`
     */
    public function updateTypeForm(int $typeId, array $input): array
    {
        return self::single($this->client->put(sprintf('v2/document/types/%d/form', $typeId), $input));
    }

    /**
     * `POST /v2/document/types/{id}/activate` - aktywacja typu (tylko typ,
     * który wyszedł ze szkicu, generuje dokumenty). Wymaga API >= 2.4.0.
     */
    public function activateType(int $typeId): DocumentType
    {
        return DocumentType::fromArray(self::single(
            $this->client->post(sprintf('v2/document/types/%d/activate', $typeId), []),
        ));
    }

    /**
     * `GET /v2/document/types/{id}/form` - definicja formularza typu dokumentu:
     * pola do wypełnienia w `data` przy generowaniu. Kształt zależy od typu,
     * dlatego surowa mapa.
     *
     * `contractorId` jest WYMAGANE - API wstępnie wypełnia formularz danymi kartoteki.
     * Typ z `requiresTemplate` przyjmuje też `templateId`.
     *
     * @return array<string, mixed>
     */
    public function typeForm(int $typeId, int $contractorId, ?int $templateId = null): array
    {
        return self::single($this->client->get(
            sprintf('v2/document/types/%d/form', $typeId),
            ['contractorId' => $contractorId, 'templateId' => $templateId],
        ));
    }

    /**
     * `GET /v2/contractors/{contractorId}/documents` - dokumenty kontrahenta
     * jako lista (jedna strona).
     *
     *     // Mój dokument po zerwanym połączeniu - po znaczniku z generowania.
     *     $docs = $client->generatedDocuments()->list(949533, ['externalId' => 'seria-12:v1:umowa']);
     *
     * Od API 2.27.0 lista jest STRONICOWANA: bez `page`/`limit` dostajesz pierwszą
     * stronę - 100 najnowszych dokumentów (`limit` do 1000). Wcześniej API oddawało
     * wszystkie. Metadane strony daje {@see listPage()}, pełny przebieg {@see iterate()}.
     *
     * Filtry (komplet wg kontraktu): `externalId`, `documentTypeId`, `salesPipelineId`
     * (dokumenty podpięte pod szansę), `documentStatusId`, `creatorUserId`, `id`
     * (filtry po id przyjmują listę), `createdAfter`/`createdBefore`, `sort`
     * (`id`|`createdAt`) i `sortDir` (domyślnie `desc` - najnowsze pierwsze),
     * `page`/`limit`. Wszystko poza `salesPipelineId` wymaga API >= 2.27.0 - starsza
     * instancja nowe parametry ignoruje. Od 2.27.0 nieznany parametr = 400.
     *
     * @param array<string, mixed> $filters
     *
     * @return list<GeneratedDocument>
     */
    public function list(int $contractorId, array $filters = []): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/contractors/%d/documents', $contractorId), $filters),
            GeneratedDocument::fromArray(...),
        );
    }

    /**
     * Strona listy dokumentów kontrahenta z metadanymi stronicowania (API >= 2.27.0).
     * Filtry jak w {@see list()}.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<GeneratedDocument>
     */
    public function listPage(int $contractorId, array $filters = []): Page
    {
        return self::mapPage(
            $this->client->get(sprintf('v2/contractors/%d/documents', $contractorId), $filters),
            GeneratedDocument::fromArray(...),
        );
    }

    /**
     * Wszystkie dokumenty kontrahenta - generator po kolejnych stronach (API >= 2.27.0).
     * Filtry jak w {@see list()}. Kolejność stabilna: `sort=id`, rosnąco (dokument
     * wygenerowany w trakcie przebiegu ląduje na końcu, nic się nie przesuwa),
     * chyba że podasz własne `sort` albo `sortDir`.
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, GeneratedDocument>
     */
    public function iterate(int $contractorId, array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped(
            sprintf('v2/contractors/%d/documents', $contractorId),
            GeneratedDocument::fromArray(...),
            $filters + ['sortDir' => 'asc'],
            $pageSize,
        );
    }

    /**
     * `GET /v2/documents/{id}` - pojedynczy dokument ze ŚWIEŻYM `downloadUrl`.
     */
    public function get(int $id): GeneratedDocument
    {
        return GeneratedDocument::fromArray(self::single($this->client->get('v2/documents/' . $id)));
    }

    /**
     * `POST /v2/contractors/{contractorId}/documents` - wygenerowanie dokumentu.
     * Wymagane `documentTypeId`; pola `data` wg {@see typeForm()}.
     *
     * Od API 2.14.0: typ ze `store=false` to 422 `document.typeNotStored` (CRM
     * wysyłałby plik do przeglądarki zamiast odpowiedzi), a `updatePipeline`
     * przy typie z szablonem HTML to 422 `document.updatePipelineUnsupported`.
     *
     * OCHRONA PRZED DUPLIKATEM - `externalId` (API >= 2.27.0). Generowanie jest
     * synchroniczne i trwa kilkanaście sekund; połączenie (zwłaszcza przez proxy
     * z limitem 30 s) potrafi się zerwać, zanim przyjdzie odpowiedź, choć dokument
     * w CRM powstał. Z `externalId` ponowienie jest BEZPIECZNE:
     *  - dokument z tym znacznikiem już jest = 201 z TYM SAMYM dokumentem
     *    (`WriteResult::$replayed` = true, poza trybem proxy),
     *  - generowanie z tym znacznikiem jeszcze trwa =
     *    {@see \TillioCrm\Api\Exception\DocumentGenerationInProgressException}
     *    (409, `retryAfterSeconds`) - odczekaj i ponów z tym samym znacznikiem,
     *  - ten sam znacznik z innym typem, szablonem albo szansą = 422
     *    `idempotency.keyReused` (ValidationException),
     *  - API bez działającej ochrony (Redis) = 503 `document.idempotencyUnavailable`
     *    (ServiceUnavailableException) - stan chwilowy, ponów później z tym samym znacznikiem.
     * Powtórka po NIEUDANYM generowaniu (status 5) oddaje ten rekord błędu - świadome
     * ponowienie wymaga NOWEGO znacznika. Bez `externalId` działa jak dotąd.
     *
     *     // Job: ponawiaj z tym samym znacznikiem, aż dostaniesz dokument.
     *     $input = new GeneratedDocumentInput(documentTypeId: 469, salesPipelineId: 425, externalId: 'seria-12:v1:umowa');
     *     for ($attempt = 1; ; $attempt++) {
     *         try {
     *             $result = $client->generatedDocuments()->create(949533, $input);
     *             break; // $result->id - nowy albo wcześniej wygenerowany dokument
     *         } catch (DocumentGenerationInProgressException $e) {
     *             sleep((int) ($e->retryAfterSeconds ?? 10));
     *         } catch (ServerException|TransportException $e) {
     *             // np. 502 z proxy po zerwanym połączeniu - dokument mógł powstać
     *             if ($attempt >= 10) { throw $e; }
     *             sleep(10);
     *         }
     *     }
     *
     * Domyślna polityka retry klienta się nie zmienia: 5xx i błędy transportu są
     * ponawiane automatycznie także dla tego POST - z `externalId` to bezpieczne,
     * bez niego ponowienie może wygenerować drugi dokument.
     *
     * @param GeneratedDocumentInput|array<string, mixed> $input
     */
    public function create(int $contractorId, GeneratedDocumentInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->post(sprintf('v2/contractors/%d/documents', $contractorId), self::payload($input)),
            'documentId',
        );
    }

    /**
     * `POST /v2/documents/{id}/regenerate` - ponowne wygenerowanie (np. po
     * poprawce danych); `data` nadpisuje pola formularza. Te same odmowy co
     * w {@see create()}: `store=false` i `updatePipeline` na dokumencie
     * z szablonu HTML to 422 (od API 2.14.0).
     *
     * @param GeneratedDocumentInput|array<string, mixed> $input
     */
    public function regenerate(int $id, GeneratedDocumentInput|array $input = []): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->post(sprintf('v2/documents/%d/regenerate', $id), self::payload($input)),
            'documentId',
        );
    }

    /**
     * `POST /v2/contractors/{contractorId}/documents` z `async: true` - generowanie
     * BEZ CZEKANIA (API >= 2.29.0). API sprawdza dane, odpowiada od razu, a dokument
     * powstaje w tle; wynik odbierasz przez {@see generationStatus()} albo wygodniej
     * {@see waitForGeneration()}. Dla dokumentów, których render trwa dłużej, niż
     * wytrzymuje połączenie (proxy platformy zrywa po kilkudziesięciu sekundach).
     *
     * Wymaga `externalId` w wejściu - to po nim odbierasz wynik. Błędy widoczne od
     * razu (typ, szablon, format pól) wracają jak w {@see create()} jako
     * ValidationException; błędy danych formularza wykrywane przez CRM trafiają do
     * stanu `failed`. Gdy dokument z tym znacznikiem już istnieje, wraca on od razu
     * (stan `ready`). Powtórzone wywołanie w trakcie renderu zwraca `pending` i nie
     * uruchamia drugiego generowania.
     *
     *     $input = new GeneratedDocumentInput(documentTypeId: 517, data: [...], externalId: 'umowa-42:v1');
     *     $documents = $client->generatedDocuments();
     *     $documents->createAsync(949533, $input);
     *     $result = $documents->waitForGeneration(949533, 'umowa-42:v1');
     *     if ($result->isReady()) { $pdf = $client->download($result->document->downloadUrl); }
     *
     * @param GeneratedDocumentInput|array<string, mixed> $input
     */
    public function createAsync(int $contractorId, GeneratedDocumentInput|array $input): DocumentGeneration
    {
        $response = $this->client->post(
            sprintf('v2/contractors/%d/documents', $contractorId),
            ['async' => true] + self::payload($input),
        );
        $data = self::single($response);

        // 201 = dokument wrócił od razu (powtórka znacznika albo API sprzed 2.29.0).
        return isset($data['status']) && !isset($data['id'])
            ? DocumentGeneration::fromArray($data)
            : DocumentGeneration::fromDocument($data);
    }

    /**
     * `GET /v2/contractors/{contractorId}/documents/generation/{externalId}` - stan
     * generowania rozpoczętego przez {@see createAsync()} (API >= 2.29.0).
     *
     * {@see \TillioCrm\Api\Exception\NotFoundException} (`document.generationNotFound`):
     * nie ma dokumentu z tym znacznikiem i nic się nie generuje - zły znacznik albo
     * render przerwany po stronie serwera (wtedy zleć generowanie ponownie).
     */
    public function generationStatus(int $contractorId, string $externalId): DocumentGeneration
    {
        return DocumentGeneration::fromArray(self::single($this->client->get(
            sprintf('v2/contractors/%d/documents/generation/%s', $contractorId, rawurlencode($externalId)),
        )));
    }

    /**
     * Odpytuje {@see generationStatus()} aż do `ready` albo `failed`.
     *
     * @param float $timeoutSeconds ile najdłużej czekać; po tym czasie wraca ostatni stan (`pending`)
     */
    public function waitForGeneration(int $contractorId, string $externalId, float $timeoutSeconds = 180.0): DocumentGeneration
    {
        $clock = $this->client->clock();
        $deadline = $clock->now() + $timeoutSeconds;
        while (true) {
            $state = $this->generationStatus($contractorId, $externalId);
            if (!$state->isPending() || $clock->now() >= $deadline) {
                return $state;
            }
            $clock->sleep(self::pollDelay($state->retryAfterSeconds, $deadline - $clock->now()));
        }
    }

    /**
     * `GET /v2/documents/{id}/docx` - dokument jako edytowalny plik Word (API >= 2.29.0).
     *
     * W Tillio zapisany zostaje wyłącznie PDF; .docx powstaje na żądanie z danych
     * dokumentu jako plik tymczasowy (godzina). Pierwsze wywołanie rozpoczyna render
     * i zwraca `pending`, kolejne - `pending`, a potem `ready` z linkiem. Najprościej
     * użyć {@see waitForDocx()} albo {@see downloadDocx()}.
     *
     * Działa dla dokumentu z wypełnionym `GeneratedDocument::$docxUrl` (wygenerowany,
     * z typu opartego na pliku źródłowym Google Docs); w pozostałych przypadkach API
     * odpowiada 409 `document.docxNotAvailable`.
     */
    public function docx(int $id): DocumentDocx
    {
        return DocumentDocx::fromArray(self::single($this->client->get(sprintf('v2/documents/%d/docx', $id))));
    }

    /**
     * Odpytuje {@see docx()} aż do `ready` albo `failed`.
     *
     * @param float $timeoutSeconds ile najdłużej czekać; po tym czasie wraca ostatni stan (`pending`)
     */
    public function waitForDocx(int $id, float $timeoutSeconds = 180.0): DocumentDocx
    {
        $clock = $this->client->clock();
        $deadline = $clock->now() + $timeoutSeconds;
        while (true) {
            $state = $this->docx($id);
            if (!$state->isPending() || $clock->now() >= $deadline) {
                return $state;
            }
            $clock->sleep(self::pollDelay($state->retryAfterSeconds, $deadline - $clock->now()));
        }
    }

    /**
     * Treść pliku .docx dokumentu: czeka na render ({@see waitForDocx()}) i pobiera plik
     * z linku. Null, gdy pliku nie udało się przygotować w zadanym czasie albo render
     * się nie powiódł - stan sprawdzisz przez {@see docx()}.
     *
     *     $bytes = $client->generatedDocuments()->downloadDocx(363);
     *     if ($bytes !== null) { file_put_contents('umowa.docx', $bytes); }
     */
    public function downloadDocx(int $id, float $timeoutSeconds = 180.0): ?string
    {
        $state = $this->waitForDocx($id, $timeoutSeconds);

        return $state->isReady() && $state->downloadUrl !== null ? $this->client->download($state->downloadUrl) : null;
    }

    /** Przerwa między zapytaniami o stan: podpowiedź API, nie krócej niż sekunda i nie dłużej niż do terminu. */
    private static function pollDelay(?float $retryAfterSeconds, float $remaining): float
    {
        return max(0.0, min(max(1.0, $retryAfterSeconds ?? 5.0), $remaining));
    }
}
