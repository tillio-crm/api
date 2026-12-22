<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Attachment;
use TillioCrm\Api\Dto\CategoryInput;
use TillioCrm\Api\Dto\DeletedRecord;
use TillioCrm\Api\Dto\Note;
use TillioCrm\Api\Dto\NoteBatchItem;
use TillioCrm\Api\Dto\NoteContact;
use TillioCrm\Api\Dto\NoteInput;
use TillioCrm\Api\Dto\NoteTemplate;
use TillioCrm\Api\Dto\NoteTemplateInput;
use TillioCrm\Api\Dto\TemplateCategory;
use TillioCrm\Api\Dto\UpsertResult;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;
use TillioCrm\Api\Transport\FileUpload;

/**
 * Notatki + ich załączniki (upload wyłącznie multipart - w API nie ma wariantu
 * JSON dla plików).
 */
final readonly class Notes extends Resource
{
    /** Najwięcej pozycji w jednej paczce {@see createBatch()} - limit API. */
    public const int BATCH_MAX_ITEMS = 100;

    /**
     * `GET /v2/notes` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `id`, `contractorId`, `contactId`, `leadId`,
     * `serviceId`, `pipelineId`, `noteTypeId` (typy: `dictionaries()->noteTypes()`),
     * `title`, `body`, `pinned`, `creatorUserId`, `createdAfter`/`createdBefore`,
     * `customField[klucz]`, `sort`/`sortDir`, `page`/`limit`.
     *
     * `id`, `leadId`, `serviceId`, `pipelineId`, `body`, `pinned` i `creatorUserId`
     * wymagają API >= 2.12.2 - starsza instancja odrzuci nieznany parametr błędem 400.
     *
     * Filtry id (`id`, `contractorId`, `leadId`, `pipelineId`, `serviceId`,
     * `noteTypeId`, `creatorUserId`) przyjmują od API 2.17.0 listę do 100 wartości -
     * notatki paczki leadów albo szans jednym zapytaniem: `['leadId' => [659, 660]]`.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Note>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/notes', $filters), Note::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Note>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/notes', Note::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/notes/{id}` - pojedyncza notatka.
     */
    public function get(int $id): Note
    {
        return Note::fromArray(self::single($this->client->get('v2/notes/' . $id)));
    }

    /**
     * `POST /v2/contractors/{contractorId}/notes` - nowa notatka u kontrahenta.
     * Wymagane `noteTypeId` i `title`. Pod osobą kontaktową:
     * `contacts()->createNote()`, pod leadem: `leads()->createNote()`, pod szansą
     * bez podawania kontrahenta: `pipelineItems()->createNote()` (API >= 2.17.0).
     *
     * @param NoteInput|array<string, mixed> $input
     */
    public function create(int $contractorId, NoteInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->post(sprintf('v2/contractors/%d/notes', $contractorId), self::payload($input)),
            'noteId',
        );
    }

    /**
     * `POST /v2/notes/batch` - wiele notatek pod wieloma rekordami jednym żądaniem
     * (API >= 2.30.0), np. notatka integracji przy każdym kontrahencie z paczki
     * `contractors()->upsert()` zamiast osobnego `create()` na kontrahenta.
     *
     *     $result = $client->notes()->createBatch([
     *         NoteBatchItem::forContractor(950301, new NoteInput(noteTypeId: 1, title: 'Synchronizacja z Optima')),
     *         NoteBatchItem::forContact(3921, new NoteInput(noteTypeId: 1, title: 'Rozmowa')),
     *     ]);
     *     $result->hasFailures();
     *
     * HTTP jest ZAWSZE 200 przy poprawnej kopercie - wynik per pozycja w {@see UpsertResult}
     * (`created|failed`, w kolejności wejścia, `noteId` przy sukcesie). Nieistniejący
     * rekord to `failed` z błędem na polu wskazania. Najwyżej {@see self::BATCH_MAX_ITEMS}
     * pozycji; większy zbiór dziel `array_chunk()` i scalaj wyniki
     * `merge($next->withIndexOffset($offset))`. Tablica zamiast {@see NoteBatchItem} to
     * surowa pozycja API: treść + dokładnie jedno z `contractorId`, `contactId`, `leadId`,
     * `pipelineItemId`.
     *
     * @param list<NoteBatchItem|array<string, mixed>> $items
     */
    public function createBatch(array $items): UpsertResult
    {
        $rows = [];
        foreach ($items as $item) {
            $rows[] = self::payload($item);
        }

        return UpsertResult::fromResponse($this->client->post('v2/notes/batch', ['items' => $rows]));
    }

    /**
     * `PUT /v2/notes/{id}` - aktualizacja pól podanych w input.
     *
     * @param NoteInput|array<string, mixed> $input
     */
    public function update(int $id, NoteInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/notes/' . $id, self::payload($input)), 'noteId');
    }

    /**
     * `GET /v2/notes/{id}/attachments` - załączniki notatki. `downloadUrl`
     * w rekordach żyje ~1 minutę - pobieraj od razu
     * ({@see \TillioCrm\Api\TillioClient::download()}).
     *
     * @return list<Attachment>
     */
    public function attachments(int $noteId): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/notes/%d/attachments', $noteId)),
            Attachment::fromArray(...),
        );
    }

    /**
     * `POST /v2/notes/{id}/attachments` - upload załącznika (multipart, pole
     * `file`). BEZ RETRY: powtórka po timeoutcie, który doszedł, zostawiłaby
     * w CRM drugi plik.
     *
     *     $client->notes()->addAttachment(7, FileUpload::fromPath('C:/oferta.pdf'));
     */
    public function addAttachment(int $noteId, FileUpload $file): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->postMultipart(sprintf('v2/notes/%d/attachments', $noteId), [], ['file' => $file]),
            'attachmentId',
        );
    }

    /**
     * `POST /v2/note/templates` - nowy szablon notatki (wymagane `noteTypeId`,
     * `name`, `title`). Wymaga API >= 2.4.0.
     *
     * @param NoteTemplateInput|array<string, mixed> $input
     */
    public function createTemplate(NoteTemplateInput|array $input): NoteTemplate
    {
        return NoteTemplate::fromArray(self::single(
            $this->client->post('v2/note/templates', self::payload($input)),
        ));
    }

    /**
     * `GET /v2/note/template/categories` - kategorie szablonów notatek
     * (płaska lista, drzewo po `parentId`). Wymaga API >= 2.4.0.
     *
     * @return list<TemplateCategory>
     */
    public function templateCategories(): array
    {
        return self::mapList($this->client->get('v2/note/template/categories'), TemplateCategory::fromArray(...));
    }

    /**
     * `POST /v2/note/template/categories` - nowa kategoria szablonów
     * (wymagane `name`). Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function createTemplateCategory(CategoryInput|array $input): TemplateCategory
    {
        return TemplateCategory::fromArray(self::single(
            $this->client->post('v2/note/template/categories', self::payload($input)),
        ));
    }

    /**
     * `PUT /v2/note/template/categories/{id}` - edycja nazwy, rodzica
     * i priorytetu kategorii. Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function updateTemplateCategory(int $id, CategoryInput|array $input): TemplateCategory
    {
        return TemplateCategory::fromArray(self::single(
            $this->client->put('v2/note/template/categories/' . $id, self::payload($input)),
        ));
    }

    /**
     * Kontakty przypięte do notatki. Wymaga API >= 2.8.0.
     *
     * @return list<NoteContact>
     */
    public function contacts(int $noteId): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/notes/%d/contacts', $noteId)),
            NoteContact::fromArray(...),
        );
    }

    /**
     * Przypina kontakt do notatki; zwraca pełną listę po zmianie. Ponowne
     * przypięcie istniejącego jest bezpieczne (potwierdza stan). Wymaga API >= 2.8.0.
     *
     * @return list<NoteContact>
     */
    public function addContact(int $noteId, int $contactId): array
    {
        return self::mapList(
            $this->client->post(sprintf('v2/notes/%d/contacts', $noteId), ['contactId' => $contactId]),
            NoteContact::fromArray(...),
        );
    }

    /**
     * Odpina kontakt od notatki. Wymaga API >= 2.8.0.
     */
    public function removeContact(int $noteId, int $contactId): void
    {
        $this->client->delete(sprintf('v2/notes/%d/contacts/%d', $noteId, $contactId));
    }

    /**
     * `DELETE /v2/notes/{id}` - usuwa notatkę razem z załącznikami; od razu znika
     * z CRM i z API. Wymaga API >= 2.36.0.
     *
     * Przed usunięciem API zapisuje kopię w koszu API - przez 7 dni
     * (`DeletedRecord::$restorableUntil`) notatkę przywraca {@see self::restore()}.
     * Powtórzone wywołanie na usuniętej notatce nie rzuca wyjątku: wraca
     * `alreadyDeleted = true`. Notatki, której nigdy nie było = `NotFoundException`.
     * `$warnings['attachments']` = CRM nie usunął części plików notatki.
     */
    public function delete(int $id): DeletedRecord
    {
        return DeletedRecord::fromResponse($this->client->delete('v2/notes/' . $id));
    }

    /**
     * `POST /v2/notes/{id}/restore` - przywraca notatkę usuniętą przez {@see self::delete()},
     * w ciągu 7 dni od usunięcia. `$id` to id USUNIĘTEJ notatki. Wymaga API >= 2.36.0.
     *
     * Notatka jest zakładana od nowa z kopii, więc dostaje NOWE id (`WriteResult::$id`;
     * stare jest w `$data['restoredFromId']`). Wracają treść, daty, autor, kontakty, pola
     * niestandardowe i załączniki; CRM traktuje ją jak nową notatkę (automatyzacje
     * „dodano notatkę" uruchomią się ponownie). Pola, które nie przeszły już walidacji,
     * są pomijane i opisane w `$warnings`.
     *
     * Brak kopii = `NotFoundException` (`trash.notFound`); minął termin = `ApiException`
     * 410 (`trash.expired`); już przywrócona albo notatka nadal istnieje = `ApiException`
     * 409 (`trash.alreadyRestored` z `restoredId` w treści błędu, `trash.recordExists`).
     */
    public function restore(int $id): WriteResult
    {
        return WriteResult::fromResponse($this->client->post(sprintf('v2/notes/%d/restore', $id), []), 'noteId');
    }
}
