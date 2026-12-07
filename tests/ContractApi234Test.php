<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\PipelineFunnelInput;
use TillioCrm\Api\Dto\PipelineItemService;
use TillioCrm\Api\Dto\PipelineItemServiceInput;
use TillioCrm\Api\Dto\ProcessStageInput;
use TillioCrm\Api\Dto\ServiceCatalogItemInput;
use TillioCrm\Api\Exception\NotFoundException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.34.0: zapis pozycji usług na szansie, ustawienia domyślne pozycji katalogu
 * usług, liczba dni do zamknięcia w lejku i przypomnienie etapu.
 */
final class ContractApi234Test extends TestCase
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

    public function testAddServiceSendsPositionAndReturnsPositionId(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":104,"catalogId":7,"catalogName":"Standard Konto SIP","payValue":"100.00","payPercent":"0.00","currency":"PLN","billingPeriodId":2,"agreementMonths":24,"transferred":false,"serviceId":null,"customField":{"service_select_1":2}},"info":{"created":true,"ids":{"positionId":104},"warnings":[]}}');

        $result = $this->client()->pipelineItems()->addService(6, new PipelineItemServiceInput(
            catalogId: 7,
            payValue: '100.00',
            billingPeriodId: 2,
            agreementMonths: 24,
            customField: ['service_select_1' => 2],
        ));

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/pipeline/items/6/services', $request->path);
        self::assertSame(['catalogId' => 7, 'payValue' => '100.00', 'billingPeriodId' => 2, 'agreementMonths' => 24, 'customField' => ['service_select_1' => 2]], $request->body);
        self::assertTrue($result->created);
        self::assertSame(104, $result->id);

        $position = PipelineItemService::fromArray($result->data);
        self::assertSame('100.00', $position->payValue);
        self::assertSame(24, $position->agreementMonths);
        self::assertSame(2, $position->customField['service_select_1']);
    }

    public function testUpdateServiceSendsOnlyGivenFields(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":104,"catalogId":7,"payValue":"125.00","currency":"PLN","billingPeriodId":1,"agreementMonths":1,"transferred":false,"serviceId":null,"customField":{}},"info":{"warnings":[]}}');

        $result = $this->client()->pipelineItems()->updateService(6, 104, new PipelineItemServiceInput(payValue: '125.00', billingPeriodId: 1, agreementMonths: 1));

        $request = $this->transport->lastRequest();
        self::assertSame('PUT', $request->method);
        self::assertSame('v2/pipeline/items/6/services/104', $request->path);
        self::assertSame(['payValue' => '125.00', 'billingPeriodId' => 1, 'agreementMonths' => 1], $request->body);
        self::assertSame(104, $result->id);
        self::assertFalse($result->created);
    }

    public function testDeleteServiceCallsDeleteAndMapsMissingPositionToNotFound(): void
    {
        $this->transport->queueJson(204, '');
        $this->client()->pipelineItems()->deleteService(6, 104);

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request->method);
        self::assertSame('v2/pipeline/items/6/services/104', $request->path);

        $this->transport->queueJson(404, '{"_error":{"code":404,"message":"pipelineItemService.notFound","errors":[{"field":"positionId","code":"pipelineItemService.notFound","message":"Szansa 6 nie ma pozycji usługi 104."}]}}');
        $this->expectException(NotFoundException::class);
        $this->client()->pipelineItems()->deleteService(6, 104);
    }

    public function testServiceCatalogWritesAndReadsDefaultSettings(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":249,"name":"Standard Konto SIP"},"info":{"created":true,"ids":{"id":249}}}');

        $this->client()->serviceCatalog()->create(new ServiceCatalogItemInput(
            name: 'Standard Konto SIP',
            groupId: 3,
            defaultPayValue: '100.00',
            isAgreement: true,
            defaultTax: '23',
            billingPeriodId: 2,
            agreementMonths: 24,
            agreementFixedTerm: true,
            payInAdvance: true,
            payDay: 10,
            paymentTermId: 2,
        ));

        self::assertSame([
            'name' => 'Standard Konto SIP',
            'groupId' => 3,
            'defaultPayValue' => '100.00',
            'isAgreement' => true,
            'defaultTax' => '23',
            'billingPeriodId' => 2,
            'agreementMonths' => 24,
            'agreementFixedTerm' => true,
            'payInAdvance' => true,
            'payDay' => 10,
            'paymentTermId' => 2,
        ], $this->transport->lastRequest()->body);

        $this->transport->queueJson(200, '{"data":[{"id":249,"name":"Standard Konto SIP","active":true,"isAgreement":true,"defaultPayValue":"100.00","currency":"PLN","defaultTax":"23.00","billingPeriodId":2,"payPercent":"0.00","agreementMonths":24,"agreementFixedTerm":true,"agreementAutoIndefinite":false,"noticePeriodMonths":1,"payInAdvance":true,"payDay":10,"payDeadlineDays":14,"paymentTermId":2}],"pagination":{"page":1,"limit":100,"total":1,"pages":1}}');
        $item = $this->client()->serviceCatalog()->list()->rows[0];

        self::assertSame(2, $item->billingPeriodId);
        self::assertSame('0.00', $item->payPercent);
        self::assertSame(24, $item->agreementMonths);
        self::assertTrue($item->agreementFixedTerm);
        self::assertFalse($item->agreementAutoIndefinite);
        self::assertSame(1, $item->noticePeriodMonths);
        self::assertTrue($item->payInAdvance);
        self::assertSame(10, $item->payDay);
        self::assertSame(14, $item->payDeadlineDays);
        self::assertSame(2, $item->paymentTermId);
    }

    public function testFunnelCloseDaysAndStageRemindersInReadAndWrite(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":149},"info":{"created":true,"ids":{"id":149,"stageIds":[218]}}}');

        $this->client()->dictionaries()->createPipelineFunnel(new PipelineFunnelInput(
            name: 'Sprzedaż SIP',
            stages: [new ProcessStageInput(name: 'Oferta', reminderDays: 7)],
            defaultCloseDays: 30,
        ));

        self::assertSame([
            'name' => 'Sprzedaż SIP',
            'stages' => [['name' => 'Oferta', 'reminderDays' => 7]],
            'defaultCloseDays' => 30,
        ], $this->transport->lastRequest()->body);

        $this->transport->queueJson(200, '{"data":{"id":218},"info":{"warnings":[]}}');
        $this->client()->dictionaries()->updatePipelineStage(218, new ProcessStageInput(reminderDays: 0));
        self::assertSame(['reminderDays' => 0], $this->transport->lastRequest()->body);

        $this->transport->queueJson(200, '{"data":[{"id":149,"name":"Sprzedaż SIP","isActive":true,"defaultCloseDays":30,"stages":[{"id":218,"name":"Oferta","color":"#cccccc","probability":100,"order":1,"requiredFields":[],"reminderDays":7}]}]}');
        $funnel = $this->client()->dictionaries()->pipelineFunnels()[0];

        self::assertSame(30, $funnel->defaultCloseDays);
        self::assertSame(7, $funnel->stages[0]->reminderDays);
    }
}
