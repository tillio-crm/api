<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Stan generowania dokumentu w trybie bez czekania (`async: true`, API >= 2.29.0):
 * odpowiedź `generatedDocuments()->createAsync()` i `generationStatus()`.
 *
 *  - `pending` - render trwa, zapytaj ponownie po `retryAfterSeconds`,
 *  - `ready`   - dokument w `document`; sprawdź jego `documentStatusId`
 *                (4 = wygenerowany, 5 = błąd renderu ze szczegółami w `error` dokumentu),
 *  - `failed`  - CRM odrzucił dane, zanim dokument powstał: `errorCode` i `errors`
 *                (te same pozycje, które tryb zwykły zwraca jako 422).
 */
final readonly class DocumentGeneration
{
    public const string STATUS_PENDING = 'pending';
    public const string STATUS_READY = 'ready';
    public const string STATUS_FAILED = 'failed';

    /**
     * @param string                     $status            `pending` | `ready` | `failed`
     * @param string|null                $externalId        znacznik klienta, po którym odbierasz wynik
     * @param string|null                $statusUrl         adres stanu w API
     * @param float|null                 $retryAfterSeconds kiedy zapytać ponownie (tylko `pending`)
     * @param GeneratedDocument|null     $document          dokument (tylko `ready`)
     * @param string|null                $errorCode         kod błędu (tylko `failed`), np. `validation.error`
     * @param list<array<string, mixed>> $errors            lista błędów `{field, code, message}` (tylko `failed`)
     * @param array<string, mixed>       $raw               pełna odpowiedź API
     */
    public function __construct(
        public string $status,
        public ?string $externalId,
        public ?string $statusUrl,
        public ?float $retryAfterSeconds,
        public ?GeneratedDocument $document,
        public ?string $errorCode,
        public array $errors = [],
        public array $raw = [],
    ) {
    }

    /**
     * Stan z koperty `data` odpowiedzi 202 albo z końcówki stanu.
     *
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $document = $row['document'] ?? null;
        $error = is_array($row['error'] ?? null) ? $row['error'] : [];

        return new self(
            status: Cast::requiredString($row['status'] ?? null),
            externalId: Cast::string($row['externalId'] ?? null),
            statusUrl: Cast::string($row['statusUrl'] ?? null),
            retryAfterSeconds: Cast::float($row['retryAfterSeconds'] ?? null),
            document: is_array($document) ? GeneratedDocument::fromArray(Cast::map($document)) : null,
            errorCode: Cast::nonEmptyString($error['code'] ?? null),
            errors: Cast::rows($error['errors'] ?? []),
            raw: $row,
        );
    }

    /**
     * Dokument, który wrócił od razu (201): ten znacznik był już użyty albo instancja
     * nie zna jeszcze trybu `async` i wygenerowała dokument w tym samym żądaniu.
     *
     * @param array<string, mixed> $documentRow
     */
    public static function fromDocument(array $documentRow): self
    {
        $document = GeneratedDocument::fromArray($documentRow);

        return new self(self::STATUS_READY, $document->externalId, null, null, $document, null, [], ['document' => $documentRow]);
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
}
