<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja usługi na szansie do zapisu (API >= 2.34.0): `pipelineItems()->addService()`
 * i `updateService()`. Named arguments, null = nie wysyłaj pola. Nazwy jak w odczycie
 * {@see PipelineItemService}.
 *
 *     new PipelineItemServiceInput(catalogId: 7, payValue: '100.00', billingPeriodId: 2, agreementMonths: 24)
 *
 * `catalogId` jest wymagany przy dodawaniu i nie zmienia się później (inna usługa = usuń
 * pozycję i dodaj nową). Pola pominięte przy dodawaniu CRM bierze z ustawień domyślnych
 * pozycji katalogu (`serviceCatalog()->list()`). Kolumn pozycji nie da się wyczyścić.
 */
final readonly class PipelineItemServiceInput implements Arrayable
{
    /**
     * @param int|null                  $catalogId       pozycja katalogu usług; tylko przy dodawaniu
     * @param string|null               $payValue        cena za okres rozliczeniowy, string dziesiętny
     *                                                   (najwyżej 2 miejsca po przecinku)
     * @param string|null               $payPercent      wartość płatności procentowej 0-100 (przy okresie
     *                                                   „Procentowo”; to nie rabat)
     * @param string|null               $currency        waluta ISO 4217 - reguła CRM: pozycje jednej szansy mają
     *                                                   wspólną walutę, zmiana zmienia ją we wszystkich
     *                                                   nieprzeniesionych pozycjach szansy
     * @param int|null                  $billingPeriodId okres rozliczeniowy (`dictionaries()->serviceBillingPeriods()`)
     * @param int|null                  $agreementMonths czas umowy w pełnych miesiącach, 1-600
     * @param array<string, mixed>|null $customField     pola niestandardowe pozycji: klucze jak w usługach
     *                                                   kontrahenta (`customFields()->list('service')`), pole
     *                                                   przypisane do pozycji katalogu (inaczej 422
     *                                                   `body.customFieldNotAssigned`)
     */
    public function __construct(
        public ?int $catalogId = null,
        public ?string $payValue = null,
        public ?string $payPercent = null,
        public ?string $currency = null,
        public ?int $billingPeriodId = null,
        public ?int $agreementMonths = null,
        public ?array $customField = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'catalogId' => $this->catalogId,
            'payValue' => $this->payValue,
            'payPercent' => $this->payPercent,
            'currency' => $this->currency,
            'billingPeriodId' => $this->billingPeriodId,
            'agreementMonths' => $this->agreementMonths,
            'customField' => $this->customField,
        ]);
    }
}
