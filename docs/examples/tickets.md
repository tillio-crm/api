# Zgłoszenia

```php
use TillioCrm\Api\Dto\TicketInput;
use TillioCrm\Api\Dto\TicketMessageInput;

// Odczyt (flagi open/archived są boolami od API 2.0.4; SDK czyta też
// stringi "0"/"1" ze starszych instancji)
$page = $client->tickets()->list(['open' => true, 'contractorId' => 12345]);
foreach ($client->tickets()->iterate(['updatedAfter' => '2026-08-01T00:00:00+00:00']) as $ticket) {
    $ticket->title;
    $ticket->ticketStageId;    // etap w procesie obsługi (dictionaries()->ticketProcesses())
    $ticket->clientPanelUrl;   // link do panelu klienta, gdy założony
}
$ticket = $client->tickets()->get(31);

// Tworzenie (title wymagane; email wiąże zgłoszenie z nadawcą spoza CRM)
$result = $client->tickets()->create(new TicketInput(
    title: 'Awaria drukarki',
    description: 'Nie drukuje od rana.',
    email: 'zglaszajacy@przyklad.example',
    contractorId: 12345,
    createClientPanel: true,
));

// Aktualizacja: status/etap zgłoszenia zmienia PROCES obsługi, nie goły zapis -
// PUT przyjmuje tylko pola robocze (patrz PHPDoc TicketInput)
$client->tickets()->update($result->id ?? 0, new TicketInput(priority: 2, ownerUserId: 7));

// Wątek wiadomości ($message->visibility: 'public' albo 'internal', prawdziwe od API 2.35.0)
$ticketId = $result->id ?? 0;
$messages = $client->tickets()->messages($ticketId);

// Odpowiedź zespołu widoczna dla klienta: w CRM publiczna, a gdy zgłoszenie ma panel
// klienta (clientPanelUrl), klient widzi ją także w panelu. API nie wysyła maila.
$reply = $client->tickets()->addMessage($ticketId, new TicketMessageInput(
    text: 'Przyjęliśmy zgłoszenie, odezwiemy się w ciągu 24 h.',
    creatorUserId: 7,
));
if (isset($reply->warnings['clientPanel'])) {
    // zapis w CRM się udał, ale panel klienta wiadomości nie przyjął
}

// Wiadomość OD KLIENTA (np. z własnego portalu): nadawca zamiast creatorUserId
$fromClient = $client->tickets()->addMessage($ticketId, new TicketMessageInput(
    text: 'Dosyłam zrzut ekranu z błędem.',
    fromName: 'Jan Kowalski',
    fromEmail: 'jan.kowalski@przyklad.example',
));

// Komentarz wewnętrzny - tylko w CRM, klient go nie zobaczy (od API 2.35.0)
$client->tickets()->addMessage($ticketId, new TicketMessageInput(
    text: 'Klient dzwonił drugi raz, sprawa pilna.',
    visibility: 'internal',
));
```

## Załączniki (od API 2.35.0)

```php
use TillioCrm\Api\Dto\Attachment;
use TillioCrm\Api\Transport\FileUpload;

// Plik pod wiadomością: przy wiadomości publicznej w zgłoszeniu z panelem klienta
// klient widzi go także w panelu. Limit CRM: 25 MB.
$upload = $client->tickets()->addAttachment(
    $ticketId,
    FileUpload::fromPath('/sciezka/zrzut-ekranu.png'),
    messageId: $fromClient->id,
);
$attachment = Attachment::fromArray($upload->data);

// Bez messageId plik ląduje wprost na zgłoszeniu (tylko w CRM)
$client->tickets()->addAttachment($ticketId, FileUpload::fromPath('/sciezka/umowa.pdf'));

// Wszystkie pliki zgłoszenia, także z maili i z panelu klienta
foreach ($client->tickets()->attachments($ticketId) as $file) {
    $file->fileName;
    $file->messageId;      // null = plik dodany wprost do zgłoszenia
    $file->downloadUrl;    // podpisany link ważny ok. minuty
}
```
