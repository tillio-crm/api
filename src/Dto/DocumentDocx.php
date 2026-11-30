<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Stan pliku .docx dokumentu z generatora (`GET /v2/documents/{id}/docx`, API >= 2.29.0).
 *
 * W Tillio zapisany zostaje wyłącznie PDF; .docx powstaje na żądanie jako plik
 * tymczasowy. API nie trzyma połączenia na czas renderu, więc odpowiedź to stan:
 *  - `pending` - render trwa, zapytaj ponownie po `retryAfterSeconds`,
 *  - `ready`   - `downloadUrl` wypełniony (podpisany link ważny 1 minutę, świeży przy
 *                każdym zapytaniu); plik żyje do `expiresAt` (godzina od wyrenderowania),
 *  - `failed`  - render się nie udał, kod w `error`; API ponowi próbę przy zapytaniu po minucie.
 */
final readonly class DocumentDocx
{
    public const string STATUS_PENDING = 'pending';
    public const string STATUS_READY = 'ready';
    public const string STATUS_FAILED = 'failed';

    /**
     * @param string               $status            `pending` | `ready` | `failed`
     * @param string|null          $fileName          nazwa pliku przy pobraniu
     * @param string|null          $downloadUrl       link do pliku (tylko `ready`), ważny 1 minutę
     * @param string|null          $expiresAt         do kiedy plik tymczasowy jest dostępny (tylko `ready`)
     * @param float|null           $retryAfterSeconds kiedy zapytać ponownie (tylko `pending`)
     * @param string|null          $error             kod błędu renderu (tylko `failed`)
     * @param array<string, mixed> $raw               pełna odpowiedź API
     */
    public function __construct(
        public string $status,
        public ?string $fileName,
        public ?string $downloadUrl,
        public ?string $expiresAt,
        public ?float $retryAfterSeconds,
        public ?string $error,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            status: Cast::requiredString($row['status'] ?? null),
            fileName: Cast::string($row['fileName'] ?? null),
            downloadUrl: Cast::nonEmptyString($row['downloadUrl'] ?? null),
            expiresAt: Cast::string($row['expiresAt'] ?? null),
            retryAfterSeconds: Cast::float($row['retryAfterSeconds'] ?? null),
            error: Cast::nonEmptyString($row['error'] ?? null),
            raw: $row,
        );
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
