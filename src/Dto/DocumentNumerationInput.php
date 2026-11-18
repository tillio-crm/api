<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Schemat numeracji dokumentów generatora do zapisu
 * (`generatedDocuments()->createNumeration()` i `updateNumeration()`, API >= 2.24.0).
 * Przy założeniu wymagane `schema`; w zmianie wysyłane są tylko podane pola.
 *
 *     new DocumentNumerationInput(schema: 'OFR/[NR]/[YYYY]', resetPeriod: 'year', startNumber: 120)
 */
final readonly class DocumentNumerationInput implements Arrayable
{
    /**
     * @param string|null                     $schema      wzór numeru z `[NR]` (kolejny numer), do 255 znaków;
     *                                                     pozostałe znaczniki: `[D]` dzień, `[MM]` miesiąc,
     *                                                     `[YYYY]` i `[YY]` rok. Bez `[NR]` = 422
     * @param 'year'|'month'|'never'|null     $resetPeriod reset licznika: co rok (domyślnie), co miesiąc
     *                                                     albo nigdy
     * @param int|null                        $startNumber pierwszy numer po resecie (domyślnie 1) - np. 120
     *                                                     przy kontynuacji numeracji z poprzedniego systemu
     * @param bool|null                       $active      domyślnie true; tylko aktywny schemat przypniesz
     *                                                     do typu dokumentu
     * @param int|null                        $priority    kolejność na listach (wyższa = wyżej), domyślnie 0
     */
    public function __construct(
        public ?string $schema = null,
        public ?string $resetPeriod = null,
        public ?int $startNumber = null,
        public ?bool $active = null,
        public ?int $priority = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'schema' => $this->schema,
            'resetPeriod' => $this->resetPeriod,
            'startNumber' => $this->startNumber,
            'active' => $this->active,
            'priority' => $this->priority,
        ]);
    }
}
