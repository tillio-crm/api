<?php

declare(strict_types=1);

namespace TillioCrm\Api\Exception;

use TillioCrm\Api\ApiError;

/**
 * 409 `document.generationInProgress` (API >= 2.27.0) - dokument z tym samym
 * `externalId` właśnie się generuje: wcześniejsze żądanie (zwykle to, którego
 * odpowiedź zgubiło zerwane połączenie) jeszcze trwa.
 *
 * To NIE jest błąd danych ani odmowa: odczekaj `retryAfterSeconds` (API podaje
 * 10 s; null = nagłówek nie dotarł, np. w trybie proxy) i ponów `create()`
 * z TYM SAMYM `externalId` - dostaniesz gotowy dokument zamiast drugiego.
 * Klient SDK sam tego nie ponawia (4xx), żeby nie zawiesić przebiegu na czas
 * renderu.
 */
final class DocumentGenerationInProgressException extends ApiException
{
    public const string ERROR_CODE = 'document.generationInProgress';

    /**
     * @param list<ApiError>            $errors
     * @param array<string, mixed>|null $body
     */
    public function __construct(
        int $status,
        string $errorCode,
        string $message,
        public readonly ?float $retryAfterSeconds = null,
        array $errors = [],
        ?array $body = null,
        string $rawBody = '',
    ) {
        parent::__construct($status, $errorCode, $message, $errors, $body, $rawBody);
    }
}
