<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Attachment;
use TillioCrm\Api\Dto\CategoryInput;
use TillioCrm\Api\Dto\DeletedRecord;
use TillioCrm\Api\Dto\Task;
use TillioCrm\Api\Dto\TaskComment;
use TillioCrm\Api\Dto\TaskCommentInput;
use TillioCrm\Api\Dto\TaskInput;
use TillioCrm\Api\Dto\TaskTemplate;
use TillioCrm\Api\Dto\TaskTemplateInput;
use TillioCrm\Api\Dto\TemplateCategory;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;
use TillioCrm\Api\Transport\FileUpload;

/**
 * Zadania + komentarze + załączniki (upload wyłącznie multipart).
 */
final readonly class Tasks extends Resource
{
    /**
     * `GET /v2/tasks` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `contractorId`, `contactId`, `projectId`,
     * `assignedUserId`, `taskTagId` (jeden tag na żądanie, id z
     * `dictionaries()->taskTags()`), `done`, `archived`, `title`, `id`, `description`,
     * `taskTypeId`, `priority`, `leadId`, `pipelineItemId`, `ownerUserId`,
     * `creatorUserId`, `updatedAfter`/`updatedBefore`, `createdAfter`/`createdBefore`,
     * `customField[klucz]`, `sort`/`sortDir`, `page`/`limit`.
     *
     * `pipelineItemId` wymaga API >= 2.13.0, `taskTagId` - API >= 2.21.0; starsza
     * instancja odrzuci nieznany parametr błędem 400.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Task>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/tasks', $filters), Task::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Task>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/tasks', Task::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/tasks/{id}` - pojedyncze zadanie.
     */
    public function get(int $id): Task
    {
        return Task::fromArray(self::single($this->client->get('v2/tasks/' . $id)));
    }

    /**
     * `POST /v2/tasks` - nowe zadanie. Wymagane `title` i niepusta lista
     * `assignedUserIds`. `taskTagIds` (API >= 2.21.0) przypina tagi razem
     * z utworzeniem; nieznany tag = 422 i zadanie nie powstaje.
     *
     * @param TaskInput|array<string, mixed> $input
     */
    public function create(TaskInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->post('v2/tasks', self::payload($input)), 'taskId');
    }

    /**
     * `PUT /v2/tasks/{id}` - aktualizacja pól podanych w input.
     *
     * `priority` CRM zapisuje osobną operacją: od API 2.14.0 żądanie z priorytetem
     * i innymi polami zapisuje wszystkie, a gdy drugi zapis nie przejdzie - 422
     * `task.partialUpdate` z listą pól zapisanych i odrzuconych. Do 2.13.0 takie
     * żądanie zapisywało SAM priorytet i odpowiadało 200.
     *
     * `taskTagIds` (API >= 2.21.0) to KOMPLETNA lista docelowa - zastępuje
     * dotychczasowe tagi, `[]` zdejmuje wszystkie. Żeby dołożyć tag, wyślij
     * `[...$task->taskTagIds, $nowyTagId]`. Rozjazd po zapisie (CRM przyjął
     * zadanie, ale nie tagi) = `WriteResult::$warnings['taskTagIds']`.
     *
     * @param TaskInput|array<string, mixed> $input
     */
    public function update(int $id, TaskInput|array $input): WriteResult
    {
        return WriteResult::fromResponse($this->client->put('v2/tasks/' . $id, self::payload($input)), 'taskId');
    }

    /**
     * `GET /v2/tasks/{id}/comments` - komentarze zadania (wątki przez
     * `parentCommentId`).
     *
     * @return list<TaskComment>
     */
    public function comments(int $taskId): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/tasks/%d/comments', $taskId)),
            TaskComment::fromArray(...),
        );
    }

    /**
     * `POST /v2/tasks/{id}/comments` - dopisuje komentarz do zadania
     * (HTML; parentCommentId = odpowiedź). Wymaga API >= 2.7.0.
     *
     * @param TaskCommentInput|array<string, mixed> $input
     */
    public function addComment(int $taskId, TaskCommentInput|array $input): TaskComment
    {
        return TaskComment::fromArray(self::single(
            $this->client->post(sprintf('v2/tasks/%d/comments', $taskId), self::payload($input)),
        ));
    }

    /**
     * `DELETE /v2/tasks/{id}` - usuwa zadanie RAZEM Z PODZADANIAMI, komentarzami
     * i załącznikami (`DeletedRecord::$subtasks` mówi, ile podzadań poszło razem z nim).
     * Wymaga API >= 2.36.0.
     *
     * Przed usunięciem API zapisuje kopię w koszu API na 7 dni
     * (`$restorableUntil`); trasy przywracania zadań API jeszcze nie ma - dane
     * z kopii odtwarza w tym czasie administrator Tillio. Powtórzone wywołanie na
     * usuniętym zadaniu wraca z `alreadyDeleted = true`, bez wyjątku.
     */
    public function delete(int $id): DeletedRecord
    {
        return DeletedRecord::fromResponse($this->client->delete('v2/tasks/' . $id));
    }

    /**
     * `PUT /v2/tasks/{taskId}/comments/{commentId}` - edytuje komentarz zadania.
     * Wymaga API >= 2.7.0.
     *
     * @param TaskCommentInput|array<string, mixed> $input
     */
    public function updateComment(int $taskId, int $commentId, TaskCommentInput|array $input): TaskComment
    {
        return TaskComment::fromArray(self::single(
            $this->client->put(sprintf('v2/tasks/%d/comments/%d', $taskId, $commentId), self::payload($input)),
        ));
    }

    /**
     * `GET /v2/tasks/{id}/attachments` - załączniki zadania (`commentId` wskazuje
     * załącznik dodany w komentarzu). `downloadUrl` żyje ~1 minutę.
     *
     * @return list<Attachment>
     */
    public function attachments(int $taskId): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/tasks/%d/attachments', $taskId)),
            Attachment::fromArray(...),
        );
    }

    /**
     * `POST /v2/tasks/{id}/attachments` - upload załącznika (multipart, pole
     * `file`). BEZ RETRY: powtórka po timeoutcie, który doszedł, zostawiłaby
     * w CRM drugi plik. Od API 2.7.0 można podać `commentId` - załącznik ląduje
     * pod komentarzem zamiast na zadaniu.
     */
    public function addAttachment(int $taskId, FileUpload $file, ?int $commentId = null): WriteResult
    {
        $fields = [];
        if ($commentId !== null) {
            $fields['commentId'] = $commentId;
        }

        return WriteResult::fromResponse(
            $this->client->postMultipart(sprintf('v2/tasks/%d/attachments', $taskId), $fields, ['file' => $file]),
            'attachmentId',
        );
    }

    /**
     * `GET /v2/task/templates` - wszystkie szablony zadań, także nieaktywne
     * (`active: false`), w tym samym kształcie co odpowiedź `createTemplate()`.
     * Kolejność: `priority` malejąco, potem nazwa. Wymaga uprawnienia
     * `task.templateAdmin` (bez niego 403) i API >= 2.23.0 (starsza instancja: 405).
     *
     * @return list<TaskTemplate>
     */
    public function templates(): array
    {
        return self::mapList($this->client->get('v2/task/templates'), TaskTemplate::fromArray(...));
    }

    /**
     * `GET /v2/task/templates/{id}` - jeden szablon zadania (API >= 2.23.0,
     * uprawnienie `task.templateAdmin`).
     */
    public function getTemplate(int $id): TaskTemplate
    {
        return TaskTemplate::fromArray(self::single($this->client->get('v2/task/templates/' . $id)));
    }

    /**
     * `POST /v2/task/templates` - nowy szablon zadania (wymagane `name`).
     * Wymaga API >= 2.4.0.
     *
     * @param TaskTemplateInput|array<string, mixed> $input
     */
    public function createTemplate(TaskTemplateInput|array $input): TaskTemplate
    {
        return TaskTemplate::fromArray(self::single(
            $this->client->post('v2/task/templates', self::payload($input)),
        ));
    }

    /**
     * `GET /v2/task/template/categories` - kategorie szablonów zadań
     * (płaska lista, drzewo po `parentId`). Wymaga API >= 2.4.0.
     *
     * @return list<TemplateCategory>
     */
    public function templateCategories(): array
    {
        return self::mapList($this->client->get('v2/task/template/categories'), TemplateCategory::fromArray(...));
    }

    /**
     * `POST /v2/task/template/categories` - nowa kategoria szablonów
     * (wymagane `name`). Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function createTemplateCategory(CategoryInput|array $input): TemplateCategory
    {
        return TemplateCategory::fromArray(self::single(
            $this->client->post('v2/task/template/categories', self::payload($input)),
        ));
    }

    /**
     * `PUT /v2/task/template/categories/{id}` - edycja nazwy, rodzica
     * i priorytetu kategorii. Wymaga API >= 2.4.0.
     *
     * @param CategoryInput|array<string, mixed> $input
     */
    public function updateTemplateCategory(int $id, CategoryInput|array $input): TemplateCategory
    {
        return TemplateCategory::fromArray(self::single(
            $this->client->put('v2/task/template/categories/' . $id, self::payload($input)),
        ));
    }
}
