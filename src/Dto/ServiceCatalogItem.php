<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja katalogu usług (odczyt) - szablon, z którego zakłada się usługi
 * u kontrahentów i pozycje usług na szansach. Kwoty jako stringi dziesiętne.
 *
 * Ustawienia domyślne (API >= 2.34.0; na starszym API null): CRM przenosi je na
 * pozycję szansy (`pipelineItems()->addService()`: okres, czas umowy, procent)
 * i na usługę kontrahenta (umowa, płatność, termin).
 */
final readonly class ServiceCatalogItem
{
    /**
     * @param array<string, mixed> $raw                     pełny rekord z API
     * @param int|null             $billingPeriodId         domyślny okres rozliczeniowy
     *                                                      (`dictionaries()->serviceBillingPeriods()`)
     * @param string|null          $payPercent              domyślna wartość płatności procentowej (0-100)
     * @param int|null             $agreementMonths         domyślny czas umowy w miesiącach
     * @param bool|null            $agreementFixedTerm      umowa na czas określony (false = nieokreślony)
     * @param bool|null            $agreementAutoIndefinite po okresie umowa przechodzi na czas nieokreślony
     * @param int|null             $noticePeriodMonths      okres wypowiedzenia w miesiącach
     * @param bool|null            $payInAdvance            płatność z góry (liczy się `payDay`) albo z dołu
     *                                                      (liczy się `payDeadlineDays`)
     * @param int|null             $payDay                  dzień miesiąca płatności przy płatności z góry
     * @param int|null             $payDeadlineDays         termin płatności w dniach przy płatności z dołu
     * @param int|null             $paymentTermId           termin płatności (`dictionaries()->servicePaymentTerms()`)
     */
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $icon,
        public ?bool $active,
        public ?bool $isAgreement,
        public ?string $defaultPayValue,
        public ?string $currency,
        public ?string $defaultTax,
        public ?int $priority,
        public ?int $groupId,
        public ?string $groupName,
        public ?string $groupColor,
        public array $raw = [],
        public ?int $billingPeriodId = null,
        public ?string $payPercent = null,
        public ?int $agreementMonths = null,
        public ?bool $agreementFixedTerm = null,
        public ?bool $agreementAutoIndefinite = null,
        public ?int $noticePeriodMonths = null,
        public ?bool $payInAdvance = null,
        public ?int $payDay = null,
        public ?int $payDeadlineDays = null,
        public ?int $paymentTermId = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: Cast::requiredInt($row['id'] ?? null),
            name: Cast::string($row['name'] ?? null),
            icon: Cast::string($row['icon'] ?? null),
            active: Cast::bool($row['active'] ?? null),
            isAgreement: Cast::bool($row['isAgreement'] ?? null),
            defaultPayValue: Cast::string($row['defaultPayValue'] ?? null),
            currency: Cast::string($row['currency'] ?? null),
            defaultTax: Cast::string($row['defaultTax'] ?? null),
            priority: Cast::int($row['priority'] ?? null),
            groupId: Cast::int($row['groupId'] ?? null),
            groupName: Cast::string($row['groupName'] ?? null),
            groupColor: Cast::string($row['groupColor'] ?? null),
            raw: $row,
            billingPeriodId: Cast::int($row['billingPeriodId'] ?? null),
            payPercent: Cast::string($row['payPercent'] ?? null),
            agreementMonths: Cast::int($row['agreementMonths'] ?? null),
            agreementFixedTerm: Cast::bool($row['agreementFixedTerm'] ?? null),
            agreementAutoIndefinite: Cast::bool($row['agreementAutoIndefinite'] ?? null),
            noticePeriodMonths: Cast::int($row['noticePeriodMonths'] ?? null),
            payInAdvance: Cast::bool($row['payInAdvance'] ?? null),
            payDay: Cast::int($row['payDay'] ?? null),
            payDeadlineDays: Cast::int($row['payDeadlineDays'] ?? null),
            paymentTermId: Cast::int($row['paymentTermId'] ?? null),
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
