<?php

declare(strict_types=1);

namespace TillioCrm\Api\Dto;

/**
 * Pozycja paczki `POST /v2/notes/batch` (`notes()->createBatch()`, API >= 2.30.0):
 * treść notatki ({@see NoteInput}) i rekord, pod którym ma powstać. Rekord wskazuje
 * fabryka, więc nie da się wysłać pozycji bez wskazania:
 *
 *     NoteBatchItem::forContractor(950301, new NoteInput(noteTypeId: 1, title: 'Synchronizacja z Optima'))
 *     NoteBatchItem::forContact(3921, new NoteInput(noteTypeId: 1, title: 'Rozmowa'))
 *     NoteBatchItem::forLead(1509, new NoteInput(noteTypeId: 1, title: 'Pierwszy kontakt'))
 *     NoteBatchItem::forPipelineItem(77, new NoteInput(noteTypeId: 1, title: 'Oferta wysłana'))
 *
 * Każda pozycja idzie tą samą drogą co pojedyncza trasa: kontrahent jak
 * `notes()->create()` (`NoteInput::$pipelineItemId` przypina notatkę do szansy tego
 * kontrahenta), kontakt jak `contacts()->createNote()` (`NoteInput::$contractorId`
 * wybiera kontrahenta kontaktu), lead jak `leads()->createNote()`, szansa jak
 * `pipelineItems()->createNote()`.
 */
final readonly class NoteBatchItem implements Arrayable
{
    /**
     * Pola wskazania rekordu w kolejności, w jakiej czyta je API: pierwsze obecne
     * w pozycji wybiera rekord, kolejne są zwykłymi polami treści.
     */
    private const array TARGETS = ['contactId', 'leadId', 'contractorId', 'pipelineItemId'];

    /**
     * @param string                        $target pole wskazania (`contractorId`, `contactId`,
     *                                              `leadId`, `pipelineItemId`) - przez fabryki
     * @param int                           $id     id wskazanego rekordu
     * @param NoteInput|array<string, mixed> $note  treść notatki
     */
    private function __construct(
        public string $target,
        public int $id,
        public NoteInput|array $note,
    ) {
    }

    /**
     * Notatka kontrahenta (jak `notes()->create()`).
     *
     * @param NoteInput|array<string, mixed> $note
     */
    public static function forContractor(int $contractorId, NoteInput|array $note): self
    {
        return new self('contractorId', $contractorId, $note);
    }

    /**
     * Notatka osoby kontaktowej (jak `contacts()->createNote()`).
     *
     * @param NoteInput|array<string, mixed> $note
     */
    public static function forContact(int $contactId, NoteInput|array $note): self
    {
        return new self('contactId', $contactId, $note);
    }

    /**
     * Notatka leada (jak `leads()->createNote()`).
     *
     * @param NoteInput|array<string, mixed> $note
     */
    public static function forLead(int $leadId, NoteInput|array $note): self
    {
        return new self('leadId', $leadId, $note);
    }

    /**
     * Notatka szansy sprzedaży (jak `pipelineItems()->createNote()`).
     *
     * @param NoteInput|array<string, mixed> $note
     */
    public static function forPipelineItem(int $pipelineItemId, NoteInput|array $note): self
    {
        return new self('pipelineItemId', $pipelineItemId, $note);
    }

    /**
     * @throws \LogicException gdy treść notatki niesie pole, które API przeczytałoby jako
     *                         wskazanie ważniejsze od wybranego (np. `contractorId` przy
     *                         notatce szansy) - notatka trafiłaby pod inny rekord
     */
    public function toArray(): array
    {
        $note = $this->note instanceof NoteInput ? $this->note->toArray() : $this->note;

        if (isset($note[$this->target]) && $note[$this->target] !== $this->id) {
            throw new \LogicException(sprintf(
                'Pozycja paczki notatek wskazuje %s=%d, a jej treść niesie inną wartość %s - podaj rekord tylko w fabryce.',
                $this->target,
                $this->id,
                $this->target,
            ));
        }

        foreach (self::TARGETS as $field) {
            if ($field === $this->target) {
                break;
            }
            if (isset($note[$field])) {
                throw new \LogicException(sprintf(
                    'Pozycja paczki notatek ma wskazanie %s, ale jej treść niesie %s - API wzięłoby %s '
                    . 'za rekord notatki. Usuń %s z treści albo wybierz odpowiednią fabrykę NoteBatchItem.',
                    $this->target,
                    $field,
                    $field,
                    $field,
                ));
            }
        }

        return [$this->target => $this->id] + $note;
    }
}
