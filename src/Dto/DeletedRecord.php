<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

use TillioCrm\Api\ApiResponse;

/**
 * Wynik usunięcia rekordu przez API (notatka, zadanie). Dostępne od wersji API 2.36.0.
 *
 * Przed usunięciem API zapisuje kopię rekordu z plikami w koszu API (prywatna przestrzeń
 * plików instancji) i wpis w dzienniku usunięć. `restorableUntil` to termin, do którego
 * kopia jest dostępna (7 dni); notatkę w tym czasie przywraca `notes()->restore()`.
 * `alreadyDeleted = true` oznacza powtórzone żądanie: rekord usunięto przez API wcześniej,
 * a wywołanie nie jest błędem.
 */
final readonly class DeletedRecord
{
    /**
     * @param string|null          $deletedAt       kiedy usunięto (ISO 8601)
     * @param string|null          $restorableUntil do kiedy kopia leży w koszu API (ISO 8601)
     * @param int                  $attachments     liczba plików rekordu objętych usunięciem
     * @param int|null             $subtasks        tylko zadania: ile podzadań usunięto razem z zadaniem
     * @param array<string, mixed> $warnings        `info.warnings`, np. `attachments` (CRM nie usunął części plików)
     * @param array<string, mixed> $raw             pełny rekord z API
     * @param int|null             $notes           tylko rozmowy i SMS-y (API 2.37.0): ile notatek z osi czasu usunięto razem z rekordem
     */
    public function __construct(
        public int $id,
        public bool $deleted,
        public bool $alreadyDeleted,
        public ?string $deletedAt,
        public ?string $restorableUntil,
        public int $attachments,
        public ?int $subtasks = null,
        public array $warnings = [],
        public array $raw = [],
        public ?int $notes = null,
    ) {
    }

    public static function fromResponse(ApiResponse $response): self
    {
        /** @var array<string, mixed> $row */
        $row = $response->data();

        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            deleted: Cast::bool($row['deleted'] ?? null) ?? true,
            alreadyDeleted: Cast::bool($row['alreadyDeleted'] ?? null) ?? false,
            deletedAt: Cast::string($row['deletedAt'] ?? null),
            restorableUntil: Cast::string($row['restorableUntil'] ?? null),
            attachments: Cast::int($row['attachments'] ?? null) ?? 0,
            subtasks: Cast::int($row['subtasks'] ?? null),
            warnings: Cast::map($response->info()['warnings'] ?? null),
            raw: $row,
            notes: Cast::int($row['notes'] ?? null),
        );
    }

    /**
     * Pełny, surowy rekord z API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
