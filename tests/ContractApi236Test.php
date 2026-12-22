<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Exception\ApiException;
use TillioCrm\Api\Exception\NotFoundException;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.36.0: usuwanie notatek i zadań z kopią w koszu API, przywracanie notatek.
 */
final class ContractApi236Test extends TestCase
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

    public function testDeleteNoteReturnsDeletedRecord(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":19960,"deleted":true,"alreadyDeleted":false,"deletedAt":"2026-12-22T15:37:44+01:00","restorableUntil":"2026-12-29T15:37:44+01:00","attachments":2},"info":{"warnings":{"attachments":{"valid":false,"input":"Notatka usunięta, ale CRM nie usunął plików: skan.pdf."}}}}');

        $deleted = $this->client()->notes()->delete(19960);

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request->method);
        self::assertSame('v2/notes/19960', $request->path);
        self::assertSame(19960, $deleted->id);
        self::assertTrue($deleted->deleted);
        self::assertFalse($deleted->alreadyDeleted);
        self::assertSame('2026-12-29T15:37:44+01:00', $deleted->restorableUntil);
        self::assertSame(2, $deleted->attachments);
        self::assertNull($deleted->subtasks);
        self::assertArrayHasKey('attachments', $deleted->warnings);
    }

    public function testRepeatedDeleteIsNotAnError(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":19960,"deleted":true,"alreadyDeleted":true,"deletedAt":"2026-12-22T15:37:44+01:00","restorableUntil":"2026-12-29T15:37:44+01:00","attachments":2},"info":{"warnings":{}}}');

        self::assertTrue($this->client()->notes()->delete(19960)->alreadyDeleted);
    }

    public function testDeleteUnknownNoteThrowsNotFound(): void
    {
        $this->transport->queueJson(404, '{"_error":{"code":404,"message":"note.notFound","requestId":"abc"}}');

        $this->expectException(NotFoundException::class);
        $this->client()->notes()->delete(999999999);
    }

    public function testRestoreNoteReturnsNewId(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":19961,"restoredFromId":19960},"info":{"created":true,"ids":{"noteId":19961},"warnings":{"contactIds":{"valid":false,"input":"Pominięto przy przywracaniu: kontakt odpięty."}}}}');

        $restored = $this->client()->notes()->restore(19960);

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/notes/19960/restore', $request->path);
        self::assertTrue($restored->created);
        self::assertSame(19961, $restored->id);
        self::assertSame(19960, $restored->data['restoredFromId'] ?? null);
        self::assertArrayHasKey('contactIds', $restored->warnings);
    }

    public function testRestoreTwiceThrowsConflictWithRestoredId(): void
    {
        $this->transport->queueJson(409, '{"_error":{"code":409,"message":"trash.alreadyRestored","restoredId":19961,"requestId":"abc"}}');

        try {
            $this->client()->notes()->restore(19960);
            self::fail('Oczekiwano wyjątku 409.');
        } catch (ApiException $e) {
            self::assertSame(409, $e->status);
            self::assertSame(19961, $e->body['_error']['restoredId'] ?? null);
        }
    }

    public function testDeleteTaskReportsSubtasks(): void
    {
        $this->transport->queueJson(200, '{"data":{"id":271059,"deleted":true,"alreadyDeleted":false,"deletedAt":"2026-12-22T15:41:04+01:00","restorableUntil":"2026-12-29T15:41:04+01:00","attachments":1,"subtasks":3},"info":{"warnings":{}}}');

        $deleted = $this->client()->tasks()->delete(271059);

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request->method);
        self::assertSame('v2/tasks/271059', $request->path);
        self::assertSame(3, $deleted->subtasks);
        self::assertSame(1, $deleted->attachments);
        self::assertSame([], $deleted->warnings);
    }
}
