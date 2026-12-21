<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\Attachment;
use TillioCrm\Api\Dto\TicketMessageInput;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;
use TillioCrm\Api\Transport\FileUpload;

/**
 * Kontrakt API 2.35.0: widoczność wiadomości zgłoszenia (publiczna w panelu klienta,
 * komentarz wewnętrzny) i załączniki zgłoszeń.
 */
final class ContractApi235Test extends TestCase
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

    public function testInternalMessageSendsVisibilityAndReturnsIt(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":2763,"visibility":"internal"},"info":{"created":true,"ids":{"messageId":2763},"warnings":{}}}');

        $result = $this->client()->tickets()->addMessage(299, new TicketMessageInput(text: 'Tylko dla zespołu', visibility: 'internal'));

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/tickets/299/messages', $request->path);
        self::assertSame(['text' => 'Tylko dla zespołu', 'visibility' => 'internal'], $request->body);
        self::assertSame(2763, $result->id);
        self::assertSame('internal', $result->data['visibility'] ?? null);
        self::assertSame([], $result->warnings);
    }

    public function testPublicMessageExposesClientPanelWarning(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":2764,"visibility":"public"},"info":{"created":true,"ids":{"messageId":2764},"warnings":{"clientPanel":{"valid":false,"input":"Wiadomość zapisana w CRM, ale panel klienta jej nie przyjął."}}}}');

        $result = $this->client()->tickets()->addMessage(330, new TicketMessageInput(
            text: 'Dosyłam zrzut ekranu',
            fromName: 'Jan Kowalski',
            fromEmail: 'jan.kowalski@przyklad.example',
        ));

        self::assertSame(
            ['text' => 'Dosyłam zrzut ekranu', 'fromName' => 'Jan Kowalski', 'fromEmail' => 'jan.kowalski@przyklad.example'],
            $this->transport->lastRequest()->body,
        );
        self::assertTrue($result->created);
        self::assertArrayHasKey('clientPanel', $result->warnings);
    }

    public function testMessagesCarryRealVisibility(): void
    {
        $this->transport->queueJson(200, '{"data":[{"id":1,"visibility":"public","text":"a","toEmails":[]},{"id":2,"visibility":"internal","text":"b","toEmails":[]}]}');

        $messages = $this->client()->tickets()->messages(299);

        self::assertSame(['public', 'internal'], array_map(static fn ($message) => $message->visibility, $messages));
    }

    public function testAddAttachmentUnderMessageSendsMessageIdField(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":805,"fileName":"zrzut.png","mimeType":"image/png","sizeBytes":33,"creatorUserId":7,"messageId":2764,"createdAt":"2026-12-21T21:39:49+01:00","storagePath":"tickets/attachments/330/1f2b5f.png","downloadUrl":"https://storage.example.test/x"}}');

        $result = $this->client()->tickets()->addAttachment(
            330,
            FileUpload::fromString('PNG', 'zrzut.png', 'image/png'),
            messageId: 2764,
        );

        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request->method);
        self::assertSame('v2/tickets/330/attachments', $request->path);
        self::assertSame(2764, $request->body['messageId'] ?? null);
        self::assertSame('zrzut.png', $request->files['file']->fileName);
        self::assertSame(805, $result->id);

        $attachment = Attachment::fromArray($result->data);
        self::assertSame(2764, $attachment->messageId);
        self::assertSame('tickets/attachments/330/1f2b5f.png', $attachment->storagePath);
    }

    public function testAddAttachmentWithoutMessageSendsOnlyFile(): void
    {
        $this->transport->queueJson(201, '{"data":{"id":806,"fileName":"umowa.pdf","messageId":null}}');

        $this->client()->tickets()->addAttachment(299, FileUpload::fromString('%PDF', 'umowa.pdf', 'application/pdf'));

        $request = $this->transport->lastRequest();
        self::assertArrayNotHasKey('messageId', (array) $request->body);
        self::assertArrayHasKey('file', $request->files);
    }

    public function testAttachmentsListMapsMessageId(): void
    {
        $this->transport->queueJson(200, '{"data":[{"id":805,"fileName":"zrzut.png","messageId":2764},{"id":806,"fileName":"umowa.pdf","messageId":null}]}');

        $attachments = $this->client()->tickets()->attachments(330);

        self::assertSame('GET', $this->transport->lastRequest()->method);
        self::assertSame('v2/tickets/330/attachments', $this->transport->lastRequest()->path);
        self::assertCount(2, $attachments);
        self::assertSame(2764, $attachments[0]->messageId);
        self::assertNull($attachments[1]->messageId);
    }
}
