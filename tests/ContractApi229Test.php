<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Config;
use TillioCrm\Api\Dto\DocumentDocx;
use TillioCrm\Api\Dto\DocumentGeneration;
use TillioCrm\Api\Dto\GeneratedDocument;
use TillioCrm\Api\Dto\GeneratedDocumentInput;
use TillioCrm\Api\Exception\AccessDeniedException;
use TillioCrm\Api\Exception\ConfigurationException;
use TillioCrm\Api\Exception\ValidationException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;
use TillioCrm\Api\Transport\CurlTransport;
use TillioCrm\Api\Transport\TransportRequest;

/**
 * Kontrakt API 2.28.0 - 2.29.0: praca w imieniu użytkownika (`X-Read-As-User-Id`,
 * `X-Write-As-User-Id`), dokument z generatora jako .docx (plik tymczasowy, stany
 * `pending`/`ready`/`failed`) i generowanie dokumentu bez czekania (`async`).
 */
final class ContractApi229Test extends TestCase
{
    private MockTransport $transport;
    private FakeClock $clock;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
        $this->clock = new FakeClock();
    }

    /** @return array<string, mixed> */
    private function config(): array
    {
        return [
            'apiKey' => 'Test:klucz',
            'tenantDomain' => 'firma.tillio.app',
            'tenantId' => 'firma-abc123',
            'server' => 'https://api.example.test',
            'rateLimits' => [],
            'transport' => $this->transport,
            'clock' => $this->clock,
        ];
    }

    private function client(): TillioClient
    {
        return new TillioClient($this->config());
    }

    /** @return list<string> */
    private static function preparedHeaders(Config $config): array
    {
        /** @var list<string> $headers */
        $headers = (new CurlTransport($config))->prepare(new TransportRequest('GET', 'v2/contractors'))['headers'];

        return $headers;
    }

    public function testActingUserHeadersAreSentInDirectMode(): void
    {
        $headers = self::preparedHeaders(new Config(['readAsUserId' => 24, 'writeAsUserId' => 7] + $this->config()));

        self::assertContains('X-Read-As-User-Id: 24', $headers);
        self::assertContains('X-Write-As-User-Id: 7', $headers);
        self::assertContains('X-Api-Key: Test:klucz', $headers);
    }

    public function testActingUserHeadersAreSentInProxyMode(): void
    {
        // Proxy platformy przekazuje oba nagłówki do API od tillio-apps 1.5.6.
        $headers = self::preparedHeaders(new Config(['accessToken' => 'token-apki', 'readAsUserId' => 24, 'writeAsUserId' => 7]));

        self::assertContains('Authorization: Bearer token-apki', $headers);
        self::assertContains('X-Read-As-User-Id: 24', $headers);
        self::assertContains('X-Write-As-User-Id: 7', $headers);
    }

    public function testAsUserWorksInProxyMode(): void
    {
        $proxy = new TillioClient(['accessToken' => 'token-apki', 'rateLimits' => [], 'transport' => $this->transport]);

        $asUser = $proxy->asUser(24);

        self::assertSame(24, $asUser->readAsUserId());
        self::assertSame(24, $asUser->writeAsUserId());
        self::assertNull($proxy->readAsUserId());
    }

    public function testProxyModeSendsNoActingUserHeadersByDefault(): void
    {
        $headers = self::preparedHeaders(new Config(['accessToken' => 'token-apki']));

        self::assertContains('Authorization: Bearer token-apki', $headers);
        self::assertSame([], array_filter($headers, static fn (string $h): bool => str_contains($h, '-As-User-Id')));
    }

    public function testNoActingUserHeadersByDefault(): void
    {
        $headers = self::preparedHeaders(new Config($this->config()));

        self::assertSame([], array_filter($headers, static fn (string $h): bool => str_contains($h, '-As-User-Id')));
    }

    public function testActingUserIdMustBePositiveInt(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('readAsUserId');

        new Config(['readAsUserId' => '24'] + $this->config());
    }

    public function testAsUserReturnsNewClientAndKeepsBaseUntouched(): void
    {
        $base = $this->client();
        $asUser = $base->asUser(24);

        self::assertNotSame($base, $asUser);
        self::assertNull($base->readAsUserId());
        self::assertNull($base->writeAsUserId());
        self::assertSame(24, $asUser->readAsUserId());
        self::assertSame(24, $asUser->writeAsUserId());
    }

    public function testAsUserWithDifferentWriterAndPartialVariants(): void
    {
        $base = $this->client();

        $report = $base->asUser(24, 7);
        self::assertSame(24, $report->readAsUserId());
        self::assertSame(7, $report->writeAsUserId());

        $readOnly = $base->asUser(24, null);
        self::assertSame(24, $readOnly->readAsUserId());
        self::assertNull($readOnly->writeAsUserId());

        self::assertSame(24, $base->readAs(24)->readAsUserId());
        self::assertNull($base->readAs(24)->writeAsUserId());
        self::assertSame(7, $base->writeAs(7)->writeAsUserId());
        self::assertNull($base->writeAs(7)->readAsUserId());

        // Powrót do pełnego odczytu klucza z klienta użytkownika.
        self::assertNull($report->asUser(null)->readAsUserId());
        self::assertNull($report->asUser(null)->writeAsUserId());
    }

    public function testDerivedClientUsesSameTransportAndSharesRateLimiter(): void
    {
        $base = new TillioClient(['rateLimits' => [60 => 100]] + $this->config());
        $asUser = $base->asUser(24);

        $this->transport->queueJson(200, '{"data":[],"pagination":{"page":1,"limit":50,"total":0,"pages":0}}', ['x-read-as-applied' => 'true']);
        $page = $asUser->get('v2/contractors', ['limit' => 50]);

        self::assertTrue($page->readAsApplied());
        // Limit API jest per klucz - żądanie kopii liczy się też klientowi bazowemu.
        self::assertSame(1, $base->requestsInWindow(60));
        self::assertSame(1, $asUser->requestsInWindow(60));
    }

    public function testReadAsAppliedIsFalseWithoutHeader(): void
    {
        $this->transport->queueJson(200, '{"data":[]}');

        self::assertFalse($this->client()->get('v2/contractor/types')->readAsApplied());
    }

    public function testReadAsErrorsKeepTheirCodes(): void
    {
        $this->transport->queueJson(400, '{"_error":{"code":400,"message":"validation.error","errors":[{"field":"X-Read-As-User-Id","code":"readAs.notSupported","message":"Te dane..."}]}}');
        try {
            $this->client()->asUser(24)->get('v2/calendars');
            self::fail('Oczekiwano ValidationException.');
        } catch (ValidationException $e) {
            self::assertTrue($e->hasErrorCode('readAs.notSupported'));
            self::assertCount(1, $e->errorsForField('X-Read-As-User-Id'));
        }

        $this->transport->queueJson(403, '{"_error":{"code":403,"message":"readAs.moduleDenied","errors":[{"field":"X-Read-As-User-Id","code":"readAs.moduleDenied","message":"Brak modułu"}]}}');
        try {
            $this->client()->asUser(21)->get('v2/contractors');
            self::fail('Oczekiwano AccessDeniedException.');
        } catch (AccessDeniedException $e) {
            self::assertSame('readAs.moduleDenied', $e->errorCode);
        }
    }

    public function testGeneratedDocumentCarriesDocxUrl(): void
    {
        $withDocx = GeneratedDocument::fromArray(['id' => 363, 'documentStatusId' => 4, 'docxUrl' => '/v2/documents/363/docx']);
        $without = GeneratedDocument::fromArray(['id' => 343, 'documentStatusId' => 4, 'docxUrl' => null]);
        $olderApi = GeneratedDocument::fromArray(['id' => 1]);

        self::assertSame('/v2/documents/363/docx', $withDocx->docxUrl);
        self::assertNull($without->docxUrl);
        self::assertNull($olderApi->docxUrl);
    }

    public function testDocxStates(): void
    {
        $this->transport->queueJson(202, '{"data":{"status":"pending","fileName":"Umowa.docx","downloadUrl":null,"expiresAt":null,"retryAfterSeconds":5,"error":null}}');
        $pending = $this->client()->generatedDocuments()->docx(363);

        self::assertSame('v2/documents/363/docx', $this->transport->lastRequest()->path);
        self::assertSame('GET', $this->transport->lastRequest()->method);
        self::assertTrue($pending->isPending());
        self::assertSame(5.0, $pending->retryAfterSeconds);
        self::assertNull($pending->downloadUrl);

        $this->transport->queueJson(200, '{"data":{"status":"failed","fileName":"Umowa.docx","downloadUrl":null,"expiresAt":null,"retryAfterSeconds":null,"error":"document.docxFailed"}}');
        $failed = $this->client()->generatedDocuments()->docx(363);

        self::assertTrue($failed->isFailed());
        self::assertSame('document.docxFailed', $failed->error);
    }

    public function testWaitForDocxPollsUntilReady(): void
    {
        $pending = '{"data":{"status":"pending","fileName":"Umowa.docx","downloadUrl":null,"expiresAt":null,"retryAfterSeconds":5,"error":null}}';
        $this->transport->queueJson(202, $pending);
        $this->transport->queueJson(202, $pending);
        $this->transport->queueJson(200, '{"data":{"status":"ready","fileName":"Umowa.docx","downloadUrl":"https://storage.example.test/umowa.docx?sig=1","expiresAt":"2026-11-30T23:08:27+01:00","retryAfterSeconds":null,"error":null}}');

        $state = $this->client()->generatedDocuments()->waitForDocx(363);

        self::assertInstanceOf(DocumentDocx::class, $state);
        self::assertTrue($state->isReady());
        self::assertSame('https://storage.example.test/umowa.docx?sig=1', $state->downloadUrl);
        self::assertSame('2026-11-30T23:08:27+01:00', $state->expiresAt);
        self::assertCount(3, $this->transport->requests);
        self::assertSame([5.0, 5.0], $this->clock->sleeps);
    }

    public function testWaitForDocxGivesUpAfterTimeout(): void
    {
        $pending = '{"data":{"status":"pending","fileName":"Umowa.docx","downloadUrl":null,"expiresAt":null,"retryAfterSeconds":5,"error":null}}';
        for ($i = 0; $i < 4; $i++) {
            $this->transport->queueJson(202, $pending);
        }

        $state = $this->client()->generatedDocuments()->waitForDocx(363, timeoutSeconds: 12.0);

        self::assertTrue($state->isPending());
        // 5 s + 5 s + reszta do terminu (2 s), potem ostatnie zapytanie i koniec.
        self::assertSame([5.0, 5.0, 2.0], $this->clock->sleeps);
        self::assertNull($this->client()->asUser(null)->readAsUserId());
    }

    public function testCreateAsyncSendsFlagAndReturnsPendingState(): void
    {
        $this->transport->queueJson(202, '{"data":{"status":"pending","externalId":"umowa-42:v1","statusUrl":"/v2/contractors/949533/documents/generation/umowa-42%3Av1","retryAfterSeconds":10,"document":null,"error":null}}');

        $state = $this->client()->generatedDocuments()->createAsync(
            949533,
            new GeneratedDocumentInput(documentTypeId: 517, data: ['numer_umowy' => 'BIZ/1'], externalId: 'umowa-42:v1'),
        );

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/contractors/949533/documents', $request->path);
        self::assertSame(
            ['async' => true, 'documentTypeId' => 517, 'data' => ['numer_umowy' => 'BIZ/1'], 'externalId' => 'umowa-42:v1'],
            $request->body,
        );
        self::assertTrue($state->isPending());
        self::assertSame('umowa-42:v1', $state->externalId);
        self::assertSame(10.0, $state->retryAfterSeconds);
        self::assertNull($state->document);
    }

    public function testCreateAsyncWithExistingDocumentIsReadyAtOnce(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":364,"documentStatusId":4,"externalId":"umowa-42:v1","downloadUrl":"https://storage.example.test/364.pdf"}}', ['idempotent-replayed' => 'true']);

        $state = $this->client()->generatedDocuments()->createAsync(949533, ['documentTypeId' => 517, 'externalId' => 'umowa-42:v1']);

        self::assertTrue($state->isReady());
        self::assertNotNull($state->document);
        self::assertSame(364, $state->document->id);
        self::assertSame('umowa-42:v1', $state->externalId);
    }

    public function testGenerationStatusReadyAndFailed(): void
    {
        $this->transport->queueJson(200, '{"data":{"status":"ready","externalId":"umowa-42:v1","statusUrl":"/v2/contractors/949533/documents/generation/umowa-42%3Av1","retryAfterSeconds":null,"document":{"id":364,"documentStatusId":4,"externalId":"umowa-42:v1","docxUrl":"/v2/documents/364/docx"},"error":null}}');
        $ready = $this->client()->generatedDocuments()->generationStatus(949533, 'umowa-42:v1');

        self::assertSame('v2/contractors/949533/documents/generation/umowa-42%3Av1', $this->transport->lastRequest()->path);
        self::assertInstanceOf(DocumentGeneration::class, $ready);
        self::assertTrue($ready->isReady());
        self::assertNotNull($ready->document);
        self::assertSame(364, $ready->document->id);
        self::assertSame('/v2/documents/364/docx', $ready->document->docxUrl);

        $this->transport->queueJson(200, '{"data":{"status":"failed","externalId":"umowa-43:v1","statusUrl":"/x","retryAfterSeconds":null,"document":null,"error":{"code":"validation.error","errors":[{"field":"data.numer_umowy","code":"body.invalidValue","message":"Wymagane"}]}}}');
        $failed = $this->client()->generatedDocuments()->generationStatus(949533, 'umowa-43:v1');

        self::assertTrue($failed->isFailed());
        self::assertSame('validation.error', $failed->errorCode);
        self::assertSame('data.numer_umowy', $failed->errors[0]['field']);
        self::assertNull($failed->document);
    }

    public function testWaitForGenerationPollsUntilReady(): void
    {
        $this->transport->queueJson(202, '{"data":{"status":"pending","externalId":"u1","statusUrl":"/x","retryAfterSeconds":10,"document":null,"error":null}}');
        $this->transport->queueJson(200, '{"data":{"status":"ready","externalId":"u1","statusUrl":"/x","retryAfterSeconds":null,"document":{"id":366,"documentStatusId":4},"error":null}}');

        $state = $this->client()->generatedDocuments()->waitForGeneration(949533, 'u1');

        self::assertTrue($state->isReady());
        self::assertSame(366, $state->document?->id);
        self::assertSame([10.0], $this->clock->sleeps);
    }
}
