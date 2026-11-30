<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Dokument z generatora (odczyt).
 *
 * `downloadUrl` - podpisany link (TTL ~1 minuta, świeży po `get()`);
 * `publishUrl` - publiczny adres opublikowanego dokumentu (ważny do
 * `publishValidTo`); `error` - szczegóły nieudanego generowania.
 *
 * `externalId` (API >= 2.27.0) - własny znacznik integracji podany przy
 * generowaniu (`GeneratedDocumentInput::$externalId`); po nim dokument znajdziesz
 * filtrem listy i po nim API rozpoznaje powtórkę tego samego żądania.
 */
final readonly class GeneratedDocument
{
    /**
     * @param array<string, mixed>|null $error      szczegóły błędu generowania (null = OK), np.
     *                                              `['error' => 'error.detailed', 'detail' => '...']`.
     *                                              API do 2.26.1 wysyłało je jako tekst z JSON-em -
     *                                              SDK dekoduje oba kształty (tekst spoza JSON trafia
     *                                              do `['message' => ...]`)
     * @param array<string, mixed>      $raw        pełny rekord z API
     * @param string|null               $externalId znacznik klienta z generowania (od API 2.27.0)
     * @param string|null               $docxUrl    adres końcówki wydającej dokument jako .docx (od API 2.29.0);
     *                                              null = brak wersji .docx (typ z szablonem HTML, dokument
     *                                              niewygenerowany). Plik pobierasz przez
     *                                              `generatedDocuments()->downloadDocx($id)`
     */
    public function __construct(
        public int $id,
        public ?int $contractorId,
        public ?int $salesPipelineId,
        public ?int $documentTypeId,
        public ?string $typeName,
        public ?int $templateId,
        public ?int $documentStatusId,
        public ?string $statusName,
        public ?string $number,
        public ?int $creatorUserId,
        public ?string $value,
        public ?string $currency,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $publishUrl,
        public ?string $publishValidTo,
        public ?string $downloadUrl,
        public ?array $error,
        public array $raw = [],
        public ?string $externalId = null,
        public ?string $docxUrl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            contractorId: Cast::int($row['contractorId'] ?? null),
            salesPipelineId: Cast::int($row['salesPipelineId'] ?? null),
            documentTypeId: Cast::int($row['documentTypeId'] ?? null),
            typeName: Cast::string($row['typeName'] ?? null),
            templateId: Cast::int($row['templateId'] ?? null),
            documentStatusId: Cast::int($row['documentStatusId'] ?? null),
            statusName: Cast::string($row['statusName'] ?? null),
            number: Cast::string($row['number'] ?? null),
            creatorUserId: Cast::int($row['creatorUserId'] ?? null),
            value: Cast::string($row['value'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            createdAt: Cast::string($row['createdAt'] ?? null),
            updatedAt: Cast::string($row['updatedAt'] ?? null),
            publishUrl: Cast::string($row['publishUrl'] ?? null),
            publishValidTo: Cast::string($row['publishValidTo'] ?? null),
            downloadUrl: Cast::string($row['downloadUrl'] ?? null),
            error: self::error($row['error'] ?? null),
            raw: $row,
            externalId: Cast::string($row['externalId'] ?? null),
            docxUrl: Cast::nonEmptyString($row['docxUrl'] ?? null),
        );
    }

    /**
     * Pole `error`: obiekt (API >= 2.26.2) albo tekst z JSON-em (starsze API).
     *
     * @return array<string, mixed>|null
     */
    private static function error(mixed $value): ?array
    {
        if (is_array($value)) {
            return Cast::map($value);
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? Cast::map($decoded) : ['message' => $value];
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
