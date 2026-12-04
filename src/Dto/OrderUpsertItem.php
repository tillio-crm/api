<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja paczki `POST /v2/orders/upsert` (`orders()->upsert()`, API >= 2.30.0):
 * kontrahent zamówienia + treść jak przy zakładaniu ({@see OrderInput}).
 *
 *     new OrderUpsertItem(
 *         contractorId: 950301,
 *         order: new OrderInput(
 *             number: 'RO/12/2026',
 *             products: [new OrderProductInput(productId: 1963, quantity: '2', price: '12.50')],
 *         ),
 *     )
 *
 * Zamówienie znalezione po kluczu jest aktualizowane jak w `orders()->update()`:
 * `products` to PEŁNY stan pozycji (pozycje bez `id` są dodawane, dotychczasowe
 * nieobecne w liście usuwane), więc przy synchronizacji z ERP wysyłaj komplet
 * pozycji dokumentu. Nowe zamówienie wymaga niepustego `products`.
 */
final readonly class OrderUpsertItem implements Arrayable
{
    /**
     * @param int                             $contractorId kontrahent zamówienia; zamówienie znalezione
     *                                                      po kluczu u INNEGO kontrahenta to `failed`
     *                                                      (`order.contractorMismatch`)
     * @param OrderInput|array<string, mixed> $order        treść zamówienia
     */
    public function __construct(
        public int $contractorId,
        public OrderInput|array $order,
    ) {
    }

    public function toArray(): array
    {
        $order = $this->order instanceof OrderInput ? $this->order->toArray() : $this->order;

        return ['contractorId' => $this->contractorId] + $order;
    }
}
