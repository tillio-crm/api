<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja katalogu usług do zapisu. Przy tworzeniu API wymaga `name` i `groupId`.
 * `defaultPayValue` - ta sama nazwa co w odczycie (kanon 2.0.0; wymaga API
 * >= 2.0.4, starsze wydania przyjmowały tu `price`).
 *
 * Ustawienia domyślne (`defaultTax` i kolejne, API >= 2.34.0; starsze API odrzuci
 * je jako nieznane pola) - znaczenia jak w {@see ServiceCatalogItem}. Kwoty jako
 * stringi dziesiętne z najwyżej 2 miejscami po przecinku. Nieistniejący okres
 * rozliczeniowy albo termin płatności = 422 na tym polu.
 *
 *     new ServiceCatalogItemInput(name: 'Standard Konto SIP', groupId: 3, defaultPayValue: '100.00',
 *         isAgreement: true, billingPeriodId: 2, agreementMonths: 24)
 */
final readonly class ServiceCatalogItemInput implements Arrayable
{
    public function __construct(
        public ?string $name = null,
        public ?int $groupId = null,
        public ?string $icon = null,
        public ?string $defaultPayValue = null,
        public ?string $currency = null,
        public ?bool $isAgreement = null,
        public ?bool $active = null,
        public ?string $defaultTax = null,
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

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'name' => $this->name,
            'groupId' => $this->groupId,
            'icon' => $this->icon,
            'defaultPayValue' => $this->defaultPayValue,
            'currency' => $this->currency,
            'isAgreement' => $this->isAgreement,
            'active' => $this->active,
            'defaultTax' => $this->defaultTax,
            'billingPeriodId' => $this->billingPeriodId,
            'payPercent' => $this->payPercent,
            'agreementMonths' => $this->agreementMonths,
            'agreementFixedTerm' => $this->agreementFixedTerm,
            'agreementAutoIndefinite' => $this->agreementAutoIndefinite,
            'noticePeriodMonths' => $this->noticePeriodMonths,
            'payInAdvance' => $this->payInAdvance,
            'payDay' => $this->payDay,
            'payDeadlineDays' => $this->payDeadlineDays,
            'paymentTermId' => $this->paymentTermId,
        ]);
    }
}
