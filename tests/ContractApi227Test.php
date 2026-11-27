<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\GeneratedDocument;
use TillioCrm\Api\Dto\GeneratedDocumentInput;
use TillioCrm\Api\Dto\PipelineItem;
use TillioCrm\Api\Dto\WriteOptions;
use TillioCrm\Api\Exception\DocumentGenerationInProgressException;
use TillioCrm\Api\Exception\ServiceUnavailableException;
use TillioCrm\Api\Exception\ValidationException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.26.1 - 2.27.0: usługi i produkty szansy (`include`), znacznik
 * `externalId` i idempotencja generowania dokumentu, stronicowana lista dokumentów
 * kontrahenta, odświeżenie kontrahenta z GUS w `update()` oraz pole `error`
 * dokumentu jako obiekt (2.26.2).
 */
final class ContractApi227Test extends TestCase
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
            'rateLimits' => [],
            'transport' => $this->transport,
            'clock' => new FakeClock(),
        ]);
    }

    private const string ITEM_WITH_POSITIONS = '{"id":200,"name":"Szansa","contractorId":12,'
        . '"services":[{"id":77,"catalogId":5,"catalogName":"Pozycjonowanie - abonament","payValue":"3000.00",'
        . '"payPercent":"0.00","currency":"PLN","billingPeriodId":2,"agreementMonths":12,"transferred":false,'
        . '"serviceId":null,"customField":{"service_int_1":7}},'
        . '{"id":78,"catalogId":6,"catalogName":"Aktywacja","payValue":"99.00","payPercent":"0.00","currency":"PLN",'
        . '"billingPeriodId":1,"agreementMonths":1,"transferred":true,"serviceId":818,"customField":{}}],'
        . '"products":[{"id":31,"productId":239,"name":"kanapa duża","sku":"kanapa_duza","measureId":1,"measure":"szt.",'
        . '"quantity":"1.00","price":"200.00","currency":"PLN","transferred":true,"orderId":383}]}';

    public function testPipelineItemServicesAndProductsOnGet(): void
    {
        $this->transport->queueJson(200, '{"data":' . self::ITEM_WITH_POSITIONS . '}');

        $item = $this->client()->pipelineItems()->get(200, include: ['services', 'products']);

        self::assertSame('v2/pipeline/items/200', $this->transport->lastRequest()->path);
        self::assertSame(['include' => 'services,products'], $this->transport->lastRequest()->query);
        self::assertNotNull($item->services);
        self::assertCount(2, $item->services);
        $service = $item->services[0];
        self::assertSame(77, $service->id);
        self::assertSame(5, $service->catalogId);
        self::assertSame('Pozycjonowanie - abonament', $service->catalogName);
        self::assertSame('3000.00', $service->payValue);
        self::assertSame(2, $service->billingPeriodId);
        self::assertSame(12, $service->agreementMonths);
        self::assertFalse($service->transferred);
        self::assertNull($service->serviceId);
        self::assertSame(['service_int_1' => 7], $service->customField);
        self::assertTrue($item->services[1]->transferred);
        self::assertSame(818, $item->services[1]->serviceId);

        self::assertNotNull($item->products);
        $product = $item->products[0];
        self::assertSame(239, $product->productId);
        self::assertSame('kanapa_duza', $product->sku);
        self::assertSame('szt.', $product->measure);
        self::assertSame('1.00', $product->quantity);
        self::assertSame('200.00', $product->price);
        self::assertTrue($product->transferred);
        self::assertSame(383, $product->orderId);
    }

    public function testPipelineItemPositionsAreNullWithoutInclude(): void
    {
        $item = PipelineItem::fromArray(['id' => 1, 'name' => 'Bez include']);
        self::assertNull($item->services);
        self::assertNull($item->products);

        $empty = PipelineItem::fromArray(['id' => 2, 'services' => [], 'products' => []]);
        self::assertSame([], $empty->services);
        self::assertSame([], $empty->products);
    }

    public function testPipelineItemListPassesIncludeCsv(): void
    {
        $this->transport->queueJson(200, '{"data":[' . self::ITEM_WITH_POSITIONS . '],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}');

        $page = $this->client()->pipelineItems()->list(['contractorId' => 12, 'include' => 'services,products']);

        self::assertSame(['contractorId' => '12', 'include' => 'services,products'], $this->transport->lastRequest()->query);
        $first = $page->first();
        self::assertInstanceOf(PipelineItem::class, $first);
        self::assertCount(1, $first->products ?? []);
    }

    public function testDocumentCreateSendsExternalIdAndDetectsReplay(): void
    {
        $doc = '{"id":340,"contractorId":949527,"documentTypeId":469,"documentStatusId":4,"externalId":"seria-12:v1:umowa"}';
        $this->transport
            ->queueJson(201, '{"data":' . $doc . '}')
            ->queueJson(201, '{"data":' . $doc . '}', ['idempotent-replayed' => 'true']);

        $input = new GeneratedDocumentInput(documentTypeId: 469, salesPipelineId: 425, externalId: 'seria-12:v1:umowa');
        $first = $this->client()->generatedDocuments()->create(949527, $input);
        self::assertSame('v2/contractors/949527/documents', $this->transport->lastRequest()->path);
        self::assertSame('seria-12:v1:umowa', $this->transport->lastRequest()->body['externalId'] ?? null);
        self::assertSame(340, $first->id);
        self::assertFalse($first->replayed);

        $again = $this->client()->generatedDocuments()->create(949527, $input);
        self::assertSame(340, $again->id);
        self::assertTrue($again->replayed);
    }

    public function testDocumentGenerationInProgressIsTypedAndNotRetried(): void
    {
        $this->transport->queueJson(
            409,
            '{"_error":{"code":409,"message":"document.generationInProgress","errors":[{"field":"externalId","code":"document.generationInProgress","message":"trwa"}]}}',
            ['retry-after' => '10'],
        );

        try {
            $this->client()->generatedDocuments()->create(1, new GeneratedDocumentInput(documentTypeId: 2, externalId: 'x'));
            self::fail('Oczekiwano DocumentGenerationInProgressException');
        } catch (DocumentGenerationInProgressException $e) {
            self::assertSame(409, $e->status);
            self::assertSame(10.0, $e->retryAfterSeconds);
        }
        self::assertCount(1, $this->transport->requests);
    }

    public function testDocumentIdempotencyErrorsMapToExistingTypes(): void
    {
        $this->transport
            ->queueJson(422, '{"_error":{"code":422,"message":"validation.error","errors":[{"field":"externalId","code":"idempotency.keyReused","message":"inne parametry"}]}}')
            ->queueJson(503, '{"_error":{"code":503,"message":"document.idempotencyUnavailable","errors":[]}}', ['retry-after' => '30']);

        try {
            $this->client()->generatedDocuments()->create(1, new GeneratedDocumentInput(documentTypeId: 2, externalId: 'x'));
            self::fail('Oczekiwano ValidationException');
        } catch (ValidationException $e) {
            self::assertTrue($e->hasErrorCode('idempotency.keyReused'));
        }

        $this->expectException(ServiceUnavailableException::class);
        $this->client()->generatedDocuments()->create(1, new GeneratedDocumentInput(documentTypeId: 2, externalId: 'x'));
    }

    public function testDocumentListPageAndIterate(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":343,"externalId":null},{"id":342,"externalId":"t58-c"}],"pagination":{"page":1,"limit":2,"total":8,"pages":4}}')
            ->queueJson(200, '{"data":[{"id":1},{"id":2}],"pagination":{"page":1,"limit":2,"total":3,"pages":2}}')
            ->queueJson(200, '{"data":[{"id":3}],"pagination":{"page":2,"limit":2,"total":3,"pages":2}}')
            ->queueJson(200, '{"data":[{"id":342,"externalId":"t58-c"}],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}');

        $page = $this->client()->generatedDocuments()->listPage(949527, ['documentTypeId' => 469, 'limit' => 2]);
        self::assertSame('v2/contractors/949527/documents', $this->transport->lastRequest()->path);
        self::assertSame(8, $page->total);
        self::assertSame(4, $page->pages);
        self::assertSame('t58-c', $page->rows[1]->externalId);

        $ids = [];
        foreach ($this->client()->generatedDocuments()->iterate(949527, pageSize: 2) as $doc) {
            $ids[] = $doc->id;
        }
        self::assertSame([1, 2, 3], $ids);
        self::assertSame(['page' => '2', 'limit' => '2', 'sortDir' => 'asc', 'sort' => 'id'], $this->transport->lastRequest()->query);

        $list = $this->client()->generatedDocuments()->list(949527, ['externalId' => 't58-c']);
        self::assertSame(['externalId' => 't58-c'], $this->transport->lastRequest()->query);
        self::assertSame(342, $list[0]->id);
    }

    public function testGeneratedDocumentErrorAsObjectAndLegacyText(): void
    {
        $object = GeneratedDocument::fromArray(['id' => 1, 'error' => ['error' => 'error.detailed', 'detail' => 'brak pola']]);
        self::assertSame(['error' => 'error.detailed', 'detail' => 'brak pola'], $object->error);

        $legacyJson = GeneratedDocument::fromArray(['id' => 2, 'error' => '{"error":"error.detailed","detail":"x"}']);
        self::assertSame(['error' => 'error.detailed', 'detail' => 'x'], $legacyJson->error);

        $legacyText = GeneratedDocument::fromArray(['id' => 3, 'error' => 'render padł']);
        self::assertSame(['message' => 'render padł'], $legacyText->error);

        self::assertNull(GeneratedDocument::fromArray(['id' => 4, 'error' => null])->error);
        self::assertNull(GeneratedDocument::fromArray(['id' => 5])->externalId);
    }

    public function testContractorUpdateWithTaxIdLookup(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":949533,"name":"TILLIO SP. Z O.O."},"info":{"ids":{"contractorId":949533},'
            . '"warnings":{"registryAddressShared":{"code":"contractor.companyShared","message":"adres u wszystkich"}}}}');

        $result = $this->client()->contractors()->update(949533, [], new WriteOptions(taxIdLookup: 'validateAndUpdate'));

        self::assertSame('PUT', $this->transport->lastRequest()->method);
        self::assertSame('v2/contractors/949533', $this->transport->lastRequest()->path);
        self::assertSame(['taxIdLookup' => 'validateAndUpdate'], $this->transport->lastRequest()->body);
        self::assertSame(949533, $result->id);
        self::assertArrayHasKey('registryAddressShared', $result->warnings);
    }

    public function testContractorUpdateWithoutOptionsSendsOnlyInput(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":7},"info":{"ids":{"contractorId":7}}}');

        $this->client()->contractors()->update(7, ['note' => 'x']);

        self::assertSame(['note' => 'x'], $this->transport->lastRequest()->body);
    }
}
