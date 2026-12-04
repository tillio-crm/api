<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\CustomFieldUpdateInput;
use TillioCrm\Api\Dto\CustomFieldUpdateResult;
use TillioCrm\Api\Dto\DictionaryEntryInput;
use TillioCrm\Api\Dto\NoteBatchItem;
use TillioCrm\Api\Dto\NoteInput;
use TillioCrm\Api\Dto\OrderInput;
use TillioCrm\Api\Dto\OrderProductInput;
use TillioCrm\Api\Dto\OrderUpsertItem;
use TillioCrm\Api\Dto\ProductInput;
use TillioCrm\Api\Dto\Stock;
use TillioCrm\Api\Dto\StockUpsertItem;
use TillioCrm\Api\Dto\WriteOptions;
use TillioCrm\Api\Exception\IncompleteDuplicateCheckException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.30.0: zapisy zbiorcze stanów, produktów, zamówień i notatek, słownik
 * jednostek miary, stany z opisem pary, produkty z podgrupami, dostęp do pola
 * niestandardowego w PUT i czyszczenie ceny produktu. Listy wartości w filtrach
 * sprawdza `QueryBuilderTest`.
 */
final class ContractApi230Test extends TestCase
{
    private MockTransport $transport;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
    }

    private function client(): TillioClient
    {
        return new TillioClient([
            'apiKey' => 'Test:klucz',
            'tenantDomain' => 'firma.tillio.app',
            'tenantId' => 'firma-abc123',
            'server' => 'https://api.example.test',
            'rateLimits' => [],
            'transport' => $this->transport,
            'clock' => new FakeClock(),
        ]);
    }

    public function testStockUpsertSendsPairsAndReadsResultPerPair(): void
    {
        $this->transport->queueJson(200, '{"data":{"results":[{"index":0,"status":"updated","warehouseId":1,"productId":235,"quantity":"120"},{"index":1,"status":"failed","errors":[{"field":"productId","code":"product.notFound","message":"Produkt 999 nie istnieje."}]}]},"info":{"summary":{"total":2,"created":0,"updated":1,"failed":1}}}');

        $result = $this->client()->stocks()->upsert([
            new StockUpsertItem(warehouseId: 1, productId: 235, quantity: '120'),
            ['warehouseId' => 1, 'productId' => 999, 'adjustBy' => '-2'],
        ]);

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/stocks/upsert', $request->path);
        self::assertSame(['items' => [
            ['warehouseId' => 1, 'productId' => 235, 'quantity' => '120'],
            ['warehouseId' => 1, 'productId' => 999, 'adjustBy' => '-2'],
        ]], $request->body);
        self::assertSame(1, $result->updatedCount());
        self::assertSame('product.notFound', $result->failed()[0]['errors'][0]['code'] ?? null);
    }

    public function testStockListPassesInStockAndReadsPairDescription(): void
    {
        $this->transport->queueJson(200, '{"data":[{"warehouseId":1,"productId":235,"quantity":"12.000","productName":"Taśma","sku":"TP-48","productExternalId":"op1_10023","warehouseName":"Główny"}],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}');

        $page = $this->client()->stocks()->list(['inStock' => true]);

        self::assertSame(['inStock' => '1'], $this->transport->lastRequest()->query);
        $stock = $page->rows[0];
        self::assertInstanceOf(Stock::class, $stock);
        self::assertSame('Taśma', $stock->productName);
        self::assertSame('TP-48', $stock->sku);
        self::assertSame('op1_10023', $stock->productExternalId);
        self::assertSame('Główny', $stock->warehouseName);
    }

    public function testStockFromOlderApiHasNullDescription(): void
    {
        $stock = Stock::fromArray(['warehouseId' => 1, 'productId' => 2, 'quantity' => '1']);

        self::assertNull($stock->productName);
        self::assertNull($stock->warehouseName);
    }

    public function testProductUpsertSendsItemsWithEnvelopeOptions(): void
    {
        $this->transport->queueJson(200, '{"data":{"results":[{"index":0,"status":"updated","productId":629,"matchedBy":"externalId"}]},"info":{"summary":{"total":1,"created":0,"updated":1,"failed":0}}}');

        $result = $this->client()->products()->upsert(
            [new ProductInput(name: 'Taśma', externalId: 'op1_10023', groupId: 66, price: '12.50')],
            new WriteOptions(duplicateCheck: ['externalId'], requireDuplicateCheck: true),
        );

        $request = $this->transport->lastRequest();
        self::assertSame('v2/products/upsert', $request->path);
        self::assertSame([
            'items' => [['name' => 'Taśma', 'externalId' => 'op1_10023', 'groupId' => 66, 'price' => '12.50']],
            'duplicateCheck' => ['externalId'],
            'requireDuplicateCheck' => true,
        ], $request->body);
        self::assertSame('externalId', $result->forIndex(0)['matchedBy'] ?? null);
    }

    public function testProductUpsertRefusesItemWithoutDuplicateCheckValue(): void
    {
        // Pozycja bez externalId przy duplicateCheck [externalId] zostałaby założona drugi raz.
        $this->expectException(IncompleteDuplicateCheckException::class);

        try {
            $this->client()->products()->upsert(
                [new ProductInput(name: 'A', externalId: 'X1', groupId: 1), new ProductInput(name: 'B', groupId: 1)],
                ['duplicateCheck' => ['externalId']],
            );
        } finally {
            self::assertSame([], $this->transport->requests);
        }
    }

    public function testProductPriceCanBeClearedWithExplicitNull(): void
    {
        $this->transport->queueJson(200, '{"data":{"productId":629},"info":{}}');

        $this->client()->products()->update(629, ['price' => null]);

        self::assertSame(['price' => null], $this->transport->lastRequest()->body);
    }

    public function testProductListPassesIncludeSubgroups(): void
    {
        $this->transport->queueJson(200, '{"data":[],"pagination":{"page":1,"limit":100,"total":0,"pages":0}}');

        $this->client()->products()->list(['groupId' => 66, 'includeSubgroups' => true]);

        self::assertSame(['groupId' => '66', 'includeSubgroups' => '1'], $this->transport->lastRequest()->query);
    }

    public function testOrderUpsertPutsContractorNextToOrderPayload(): void
    {
        $this->transport->queueJson(200, '{"data":{"results":[{"index":0,"status":"created","orderId":523}]},"info":{"summary":{"total":1,"created":1,"updated":0,"failed":0}}}');

        $result = $this->client()->orders()->upsert([
            new OrderUpsertItem(950301, new OrderInput(
                products: [new OrderProductInput(productId: 1963, quantity: '2', price: '12.50')],
                number: 'RO/12/2026',
            )),
        ]);

        $request = $this->transport->lastRequest();
        self::assertSame('v2/orders/upsert', $request->path);
        self::assertSame(['items' => [[
            'contractorId' => 950301,
            'products' => [['productId' => 1963, 'quantity' => '2', 'price' => '12.50']],
            'number' => 'RO/12/2026',
        ]]], $request->body);
        self::assertSame(1, $result->createdCount());
    }

    public function testOrderUpsertChecksCustomFieldKey(): void
    {
        $this->expectException(IncompleteDuplicateCheckException::class);

        $this->client()->orders()->upsert(
            [new OrderUpsertItem(1, new OrderInput(number: 'A/1'))],
            new WriteOptions(duplicateCheck: ['custom:order_str_1']),
        );
    }

    public function testNotesBatchPutsTargetFirst(): void
    {
        $this->transport->queueJson(200, '{"data":{"results":[{"index":0,"status":"created","noteId":19895},{"index":1,"status":"created","noteId":19896}]},"info":{"summary":{"total":2,"created":2,"failed":0}}}');

        $result = $this->client()->notes()->createBatch([
            NoteBatchItem::forContractor(950301, new NoteInput(noteTypeId: 1, title: 'Sync', pipelineItemId: 77)),
            NoteBatchItem::forContact(3921, new NoteInput(noteTypeId: 1, title: 'Rozmowa', contractorId: 950301)),
        ]);

        $request = $this->transport->lastRequest();
        self::assertSame('v2/notes/batch', $request->path);
        self::assertSame(['items' => [
            ['contractorId' => 950301, 'noteTypeId' => 1, 'title' => 'Sync', 'pipelineItemId' => 77],
            ['contactId' => 3921, 'noteTypeId' => 1, 'title' => 'Rozmowa', 'contractorId' => 950301],
        ]], $request->body);
        self::assertSame(2, $result->createdCount());
    }

    public function testNoteBatchItemRefusesStrongerTargetInBody(): void
    {
        // API wzięłoby contractorId za rekord notatki zamiast szansy.
        $this->expectException(\LogicException::class);

        NoteBatchItem::forPipelineItem(77, new NoteInput(noteTypeId: 1, title: 'X', contractorId: 5))->toArray();
    }

    public function testNoteBatchItemRefusesConflictingTargetValue(): void
    {
        $this->expectException(\LogicException::class);

        NoteBatchItem::forContractor(5, ['contractorId' => 6, 'title' => 'X'])->toArray();
    }

    public function testProductMeasuresDictionaryRoutes(): void
    {
        $this->transport->queueJson(200, '{"data":[{"id":1,"name":"szt.","active":true}]}');
        $measures = $this->client()->dictionaries()->productMeasures();
        self::assertSame('v2/product/measures', $this->transport->lastRequest()->path);
        self::assertSame('szt.', $measures[0]->name);

        $this->transport->queueJson(201, '{"data":{"id":401,"name":"opak.","active":true}}');
        $created = $this->client()->dictionaries()->createProductMeasure(new DictionaryEntryInput(name: 'opak.'));
        self::assertSame('POST', $this->transport->lastRequest()->method);
        self::assertSame(['name' => 'opak.'], $this->transport->lastRequest()->body);
        self::assertSame(401, $created->id);

        $this->transport->queueJson(200, '{"data":{"id":401,"name":"opak.","active":false}}');
        $this->client()->dictionaries()->updateProductMeasure(401, new DictionaryEntryInput(active: false));
        self::assertSame('PUT', $this->transport->lastRequest()->method);
        self::assertSame('v2/product/measures/401', $this->transport->lastRequest()->path);
    }

    public function testCustomFieldUpdateSendsEditableBy(): void
    {
        self::assertSame(
            ['editableBy' => ['userIds' => [61190]]],
            (new CustomFieldUpdateInput(editableBy: ['userIds' => [61190]]))->toArray(),
        );
        // `[]` jest wartością jawną (zdejmuje ograniczenie) i musi wyjść w payloadzie.
        self::assertSame(['editableBy' => []], (new CustomFieldUpdateInput(editableBy: []))->toArray());
    }

    public function testSetEditableByReturnsSavedAccess(): void
    {
        $this->transport->queueJson(200, '{"data":{"key":"contractor_str_4","name":"Kod ERP","editableBy":{"userIds":[61190],"departmentIds":[],"groupIds":[]}}}');

        $field = $this->client()->customFields()->setEditableBy('contractor', 'contractor_str_4', ['userIds' => [61190]]);

        $request = $this->transport->lastRequest();
        self::assertSame('PUT', $request->method);
        self::assertSame('v2/contractor/custom-fields/contractor_str_4', $request->path);
        self::assertSame(['editableBy' => ['userIds' => [61190]]], $request->body);
        self::assertTrue($field->hasEditableBy());
        self::assertSame([61190], $field->editableBy['userIds'] ?? null);
    }

    public function testSetEditableByNullLiftsRestriction(): void
    {
        $this->transport->queueJson(200, '{"data":{"key":"contractor_str_4","editableBy":null}}');

        $field = $this->client()->customFields()->setEditableBy('contractor', 'contractor_str_4', null);

        self::assertSame(['editableBy' => []], $this->transport->lastRequest()->body);
        self::assertTrue($field->hasEditableBy());
        self::assertNull($field->editableBy);
    }

    public function testUpdateResultFromOlderApiHasNoEditableBy(): void
    {
        $field = CustomFieldUpdateResult::fromArray(['key' => 'contractor_str_4']);

        self::assertFalse($field->hasEditableBy());
        self::assertNull($field->editableBy);
    }
}
