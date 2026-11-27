<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Usługa dopięta do szansy sprzedaży (odczyt, API >= 2.27.0) - przychodzi
 * w `PipelineItem::$services` przy `include=services`. Kwoty jako STRINGI
 * dziesiętne.
 *
 * Pozycja przeniesiona do usług kontrahenta (`transferred = true`) zostaje na
 * liście i wskazuje usługę kontrahenta w `serviceId`
 * (`services()->get($serviceId)`); jej pola niestandardowe żyją już przy tamtej
 * usłudze, więc `customField` bywa tu puste.
 *
 * Ilości, rabatu ani stawki VAT pozycji CRM nie prowadzi - stawka domyślna jest
 * w katalogu usług (`serviceCatalog()->list()`, pole `defaultTax`).
 */
final readonly class PipelineItemService
{
    /**
     * @param int                  $id              id pozycji usługi na szansie
     * @param int|null             $catalogId       pozycja katalogu usług (`serviceCatalog()->list()`)
     * @param string|null          $payValue        cena za okres rozliczeniowy (przy opłacie jednorazowej -
     *                                              kwota jednorazowa)
     * @param string|null          $payPercent      wartość płatności procentowej, używana przy okresie
     *                                              rozliczeniowym „Procentowo” - to NIE jest rabat
     * @param int|null             $billingPeriodId okres rozliczeniowy (`dictionaries()->serviceBillingPeriods()`;
     *                                              w standardowej konfiguracji 1 = jednorazowo, 2 = miesięcznie)
     * @param int|null             $agreementMonths czas trwania umowy w pełnych miesiącach (1, gdy pozycja
     *                                              katalogu nie wiąże się z umową)
     * @param bool                 $transferred     pozycja przeniesiona do usług kontrahenta
     * @param int|null             $serviceId       usługa kontrahenta powstała z tej pozycji; null, dopóki
     *                                              pozycja nie jest przeniesiona
     * @param array<string, mixed> $customField     pola niestandardowe wpisane przy tej pozycji (klucze jak
     *                                              w usługach kontrahenta, np. `service_int_1`)
     * @param array<string, mixed> $raw             pełny rekord z API
     */
    public function __construct(
        public int $id,
        public ?int $catalogId,
        public ?string $catalogName,
        public ?string $payValue,
        public ?string $payPercent,
        public ?string $currency,
        public ?int $billingPeriodId,
        public ?int $agreementMonths,
        public bool $transferred,
        public ?int $serviceId,
        public array $customField,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            catalogId: Cast::int($row['catalogId'] ?? null),
            catalogName: Cast::string($row['catalogName'] ?? null),
            payValue: Cast::string($row['payValue'] ?? null),
            payPercent: Cast::string($row['payPercent'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            billingPeriodId: Cast::int($row['billingPeriodId'] ?? null),
            agreementMonths: Cast::int($row['agreementMonths'] ?? null),
            transferred: Cast::bool($row['transferred'] ?? null) ?? false,
            serviceId: Cast::int($row['serviceId'] ?? null),
            customField: Cast::map($row['customField'] ?? null),
            raw: $row,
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
