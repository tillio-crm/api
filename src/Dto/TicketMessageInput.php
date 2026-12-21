<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Wiadomość do zgłoszenia (`POST /v2/tickets/{id}/messages`). Wymagane `text`.
 *
 * `visibility` (od API 2.35.0):
 *  - `public` (domyślnie) - korespondencja z klientem. Wiadomość jest publiczna w CRM,
 *    a gdy zgłoszenie ma panel klienta (`Ticket::$clientPanelUrl`), klient widzi ją
 *    w panelu. Gdy panel jej nie przyjmie, zapis w CRM zostaje, a powód wraca
 *    w `WriteResult::$warnings['clientPanel']`.
 *  - `internal` - komentarz wewnętrzny, widoczny tylko w CRM.
 *
 * Wiadomość od klienta: podaj `fromName`/`fromEmail` albo `contactId` i NIE podawaj
 * `creatorUserId` - w CRM i w panelu będzie podpisana nadawcą. Z `creatorUserId`
 * (albo bez żadnego z tych pól) to odpowiedź użytkownika. API nie wysyła maila.
 *
 * API 2.14.0 - 2.34.0: `internal` kończyło się 422 `ticket.internalMessagesUnavailable`,
 * a `public` zapisywało się w CRM jak komentarz wewnętrzny i nie trafiało do panelu.
 */
final readonly class TicketMessageInput implements Arrayable
{
    /**
     * @param 'public'|'internal'|null $visibility    widoczność wiadomości
     * @param string|null              $date          data wiadomości przy imporcie historycznym
     * @param int|null                 $creatorUserId autor (domyślnie użytkownik klucza API)
     */
    public function __construct(
        public ?string $text = null,
        public ?string $visibility = null,
        public ?string $date = null,
        public ?int $creatorUserId = null,
        public ?string $subject = null,
        public ?string $fromName = null,
        public ?string $fromEmail = null,
        public ?int $contactId = null,
        public ?int $replyToMessageId = null,
    ) {
    }

    public function toArray(): array
    {
        return Cast::withoutNulls([
            'text' => $this->text,
            'visibility' => $this->visibility,
            'date' => $this->date,
            'creatorUserId' => $this->creatorUserId,
            'subject' => $this->subject,
            'fromName' => $this->fromName,
            'fromEmail' => $this->fromEmail,
            'contactId' => $this->contactId,
            'replyToMessageId' => $this->replyToMessageId,
        ]);
    }
}
