<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Zlecenie wygenerowania dokumentu
 * (`POST /v2/contractors/{contractorId}/documents`). Wymagane `documentTypeId`
 * (typy: `GeneratedDocuments::types()`; typ z `requiresTemplate` wymaga też
 * `templateId`). Pola formularza (`data`) wg `GeneratedDocuments::typeForm()`.
 *
 * Ten sam DTO służy `regenerate()` - tam API przyjmuje tylko `data`,
 * `fillFromPipeline` i `updatePipeline`; `externalId` dotyczy wyłącznie `create()`.
 */
final readonly class GeneratedDocumentInput implements Arrayable
{
    /**
     * @param array<string, mixed>|null $data             wartości pól formularza typu dokumentu
     * @param bool|null                 $fillFromPipeline uzupełnij dane z powiązanej szansy
     * @param bool|null                 $updatePipeline   zapisz wartość dokumentu w szansie; typ z szablonem
     *                                                    HTML (`requiresTemplate`) to 422
     *                                                    `document.updatePipelineUnsupported` (od API 2.14.0;
     *                                                    wcześniej CRM kasował tam pozycje szansy)
     * @param string|null               $externalId       własny znacznik dokumentu (API >= 2.27.0, 1-32 znaki:
     *                                                    litery, cyfry, `.`, `_`, `:`, `-`; wielkość liter bez
     *                                                    znaczenia) - zarazem KLUCZ IDEMPOTENCJI w obrębie
     *                                                    kontrahenta: ponowienie z tym samym znacznikiem oddaje
     *                                                    już wygenerowany dokument zamiast drugiego. Szczegóły:
     *                                                    `GeneratedDocuments::create()`
     */
    public function __construct(
        public ?int $documentTypeId = null,
        public ?int $templateId = null,
        public ?array $data = null,
        public ?int $salesPipelineId = null,
        public ?bool $fillFromPipeline = null,
        public ?bool $updatePipeline = null,
        public ?string $externalId = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'documentTypeId' => $this->documentTypeId,
            'templateId' => $this->templateId,
            'data' => $this->data,
            'salesPipelineId' => $this->salesPipelineId,
            'fillFromPipeline' => $this->fillFromPipeline,
            'updatePipeline' => $this->updatePipeline,
            'externalId' => $this->externalId,
        ]);
    }
}
