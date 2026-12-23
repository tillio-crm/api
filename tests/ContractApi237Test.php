<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Exception\ValidationException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.37.0: usuwanie rozmów i SMS-ów zapisanych przez API razem z notatkami.
 */
final class ContractApi237Test extends TestCase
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

    public function testDeletePhoneCallReportsRemovedNotes(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":2869,"deleted":true,"alreadyDeleted":false,"deletedAt":"2026-12-23T13:50:00+01:00","restorableUntil":"2026-12-30T13:50:00+01:00","attachments":0,"notes":1},"info":{"warnings":{}}}');

        $deleted = $this->client()->phoneCalls()->delete(2869);

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request->method);
        self::assertSame('v2/phone-calls/2869', $request->path);
        self::assertTrue($deleted->deleted);
        self::assertFalse($deleted->alreadyDeleted);
        self::assertSame(1, $deleted->notes);
        self::assertNull($deleted->subtasks);
        self::assertSame('2026-12-30T13:50:00+01:00', $deleted->restorableUntil);
    }

    public function testDeleteTextMessageHitsItsRoute(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":445,"deleted":true,"alreadyDeleted":true,"deletedAt":"2026-12-23T13:50:11+01:00","restorableUntil":"2026-12-30T13:50:11+01:00","attachments":0},"info":{"warnings":{}}}');

        $deleted = $this->client()->textMessages()->delete(445);

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request->method);
        self::assertSame('v2/text-messages/445', $request->path);
        self::assertTrue($deleted->alreadyDeleted);
        self::assertNull($deleted->notes);
    }

    public function testForeignProviderCallIsNotDeletable(): void
    {
        $this->transport->queueJson(422, '{"_error":{"code":422,"message":"validation.error","errors":[{"field":"","code":"phoneCall.notDeletable","message":"Przez API można usunąć tylko rozmowę zapisaną przez API."}],"requestId":"abc"}}');

        try {
            $this->client()->phoneCalls()->delete(2756);
            self::fail('Oczekiwano ValidationException.');
        } catch (ValidationException $e) {
            self::assertTrue($e->hasErrorCode('phoneCall.notDeletable'));
        }
    }
}
