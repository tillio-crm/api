<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\DeletedRecord;
use TillioCrm\Api\Dto\PhoneCall;
use TillioCrm\Api\Dto\PhoneCallInput;
use TillioCrm\Api\Page;

/**
 * Połączenia telefoniczne - rekordy rozmów z integracji VoIP, każde z notatką
 * na kartotece. Wymaga API >= 2.10.0.
 */
final readonly class PhoneCalls extends Resource
{
    /**
     * `GET /v2/phone-calls` - strona listy.
     *
     * Filtry (komplet wg kontraktu): `contractorId`, `contactId`,
     * `startedAfter`/`startedBefore`, `id`, `provider`, `source`, `sourceId`,
     * `direction`, `status`, `ownNumber`, `remoteNumber`, `userId`,
     * `recordingCallId`, `sentiment` (API >= 2.18.0), `sort`/`sortDir`, `page`/`limit`.
     *
     * Rekordy listy NIE niosą transkrypcji (`PhoneCall::$transcription` = null) -
     * po nią sięga {@see get()}.
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<PhoneCall>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/phone-calls', $filters), PhoneCall::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id`).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, PhoneCall>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/phone-calls', PhoneCall::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/phone-calls/{id}` - pojedyncze połączenie.
     */
    public function get(int $id): PhoneCall
    {
        return PhoneCall::fromArray(self::single($this->client->get('v2/phone-calls/' . $id)));
    }

    /**
     * `POST /v2/phone-calls` - nowe połączenie. Wymagane source, sourceId,
     * direction, status, remoteNumber, startedAt.
     *
     * @param PhoneCallInput|array<string, mixed> $input
     */
    public function create(PhoneCallInput|array $input): PhoneCall
    {
        return PhoneCall::fromArray(self::single($this->client->post('v2/phone-calls', self::payload($input))));
    }

    /**
     * `PUT /v2/phone-calls/{id}` - aktualizacja pól podanych w input.
     *
     * Typowe drugie doręczenie po analizie AI (API >= 2.18.0):
     *
     *     $client->phoneCalls()->update($id, new PhoneCallInput(
     *         summary: $html,
     *         sentiment: PhoneCallInput::sentimentFromLevel($level),
     *         transcription: [
     *             new PhoneCallTranscriptSegment(PhoneCallTranscriptSegment::SPEAKER_AGENT, 0, 'Dzień dobry...'),
     *             new PhoneCallTranscriptSegment(PhoneCallTranscriptSegment::SPEAKER_CLIENT, 4.2, 'Dzień dobry.'),
     *         ],
     *     ));
     *
     * Sentyment trafia też na notatki „Telefon" rozmowy, transkrypcja zastępuje
     * poprzednią. Wyczyszczenie: `update($id, ['sentiment' => null, 'transcription' => null])`.
     *
     * @param PhoneCallInput|array<string, mixed> $input
     */
    public function update(int $id, PhoneCallInput|array $input): PhoneCall
    {
        return PhoneCall::fromArray(self::single($this->client->put('v2/phone-calls/' . $id, self::payload($input))));
    }

    /**
     * `DELETE /v2/phone-calls/{id}` - usuwa rozmowę w całości: rekord w module Telefonia
     * (z podsumowaniem, transkrypcją i sentymentem), powiązania z kontrahentami i notatki
     * „Telefon" na osi czasu (`DeletedRecord::$notes` mówi, ile). Wymaga API >= 2.37.0.
     *
     * Tylko rozmowy zapisane przez API ({@see self::create()}); rozmowa z centrali
     * telefonicznej = `ValidationException` z kodem `phoneCall.notDeletable`.
     * Kopia trafia do kosza API na 7 dni (`$restorableUntil`), przywracania rozmów przez
     * API nie ma. Nagranie leży w systemie źródłowym i tam trzeba je usunąć osobno.
     * Powtórzone wywołanie na usuniętej rozmowie wraca z `alreadyDeleted = true`.
     */
    public function delete(int $id): DeletedRecord
    {
        return DeletedRecord::fromResponse($this->client->delete('v2/phone-calls/' . $id));
    }
}
