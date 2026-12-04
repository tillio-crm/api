<?php

declare(strict_types=1);

namespace TillioCrm\Api\Resources;

use TillioCrm\Api\Dto\Address;
use TillioCrm\Api\Dto\AddressInput;
use TillioCrm\Api\Dto\Contractor;
use TillioCrm\Api\Dto\ContractorInput;
use TillioCrm\Api\Dto\UpsertResult;
use TillioCrm\Api\Dto\WriteOptions;
use TillioCrm\Api\Dto\WriteResult;
use TillioCrm\Api\Page;

/**
 * Kontrahenci - kartoteki firm/osób + ich adresy.
 *
 * Zapis dedupuje się przez `WriteOptions::duplicateCheck` (taxId, email,
 * `custom:<klucz>`...) - POST z trafieniem w duplikat zwraca 200 z ISTNIEJĄCYM
 * rekordem (patrz {@see WriteResult}). Przy tworzeniu wymagany niepusty `alias`.
 */
final readonly class Contractors extends Resource
{
    /**
     * `GET /v2/contractors` - strona listy.
     *
     *     $page = $client->contractors()->list(['taxId' => '0000000000', 'limit' => 25]);
     *
     * Filtry (komplet wg kontraktu): `name`, `taxId` (porównanie po wartości
     * znormalizowanej), `phone`, `id`, `alias`, `fullName`, `regon`, `pesel`,
     * `email`, `domain`, `country`, `externalId`, `note`, `contractorTypeId`
     * (`dictionaries()->contractorTypes()`), `contractorStatusId`
     * (`dictionaries()->contractorStatuses()`), `industryId`
     * (`dictionaries()->contractorIndustries()`), `contractorSourceId`
     * (`dictionaries()->contractorSources()`), `contractorPriorityId`
     * (`dictionaries()->contractorPriorities()`), `paymentTypeId`
     * (`dictionaries()->contractorPaymentTypes()`), `legalFormId`
     * (`dictionaries()->contractorLegalForms()`), `ownerUserId`, `parentId`,
     * `employeesCount`, `revenueCurrency`, `updatedAfter`/`updatedBefore`,
     * `createdAfter`/`createdBefore`, `customField[klucz]`, `include=address`
     * (dokleja adresy do rekordów), `hasActiveOpportunities` (`true` = z otwartą
     * szansą sprzedaży, `false` = bez żadnej otwartej; liczone na bieżąco, w odróżnieniu
     * od `activeOpportunitiesCount` z hurtowni; API >= 2.24.0), `sort`/`sortDir`,
     * `page`/`limit`.
     *
     * Paczka kluczy jednym zapytaniem (API >= 2.30.0): filtry dokładne i `customField`
     * przyjmują listę do 100 wartości, rekord pasuje, gdy ma którąkolwiek z nich -
     * `['taxId' => ['5260250995', '1234567890']]`,
     * `['customField' => ['contractor_str_1' => ['OPT-1', 'OPT-2']]]`. NIP podawaj jako
     * string (patrz {@see \TillioCrm\Api\QueryBuilder}).
     *
     * @param array<string, mixed> $filters
     *
     * @return Page<Contractor>
     */
    public function list(array $filters = []): Page
    {
        return self::mapPage($this->client->get('v2/contractors', $filters), Contractor::fromArray(...));
    }

    /**
     * Pełny przebieg wszystkich stron (generator, wymuszone `sort=id` -
     * patrz {@see \TillioCrm\Api\TillioClient::iterateAll()}).
     *
     * @param array<string, mixed> $filters
     *
     * @return \Generator<int, Contractor>
     */
    public function iterate(array $filters = [], int $pageSize = 1000): \Generator
    {
        return $this->iterateMapped('v2/contractors', Contractor::fromArray(...), $filters, $pageSize);
    }

    /**
     * `GET /v2/contractors/{id}` - pojedyncza kartoteka (trasa nie przyjmuje
     * parametrów; adresy pobiera się przez {@see addresses()}).
     */
    public function get(int $id): Contractor
    {
        return Contractor::fromArray(self::single($this->client->get('v2/contractors/' . $id)));
    }

    /**
     * `POST /v2/contractors` - założenie kartoteki (201) albo trafienie
     * w duplikat (200 z istniejącym rekordem, bez zmiany danych).
     *
     *     $result = $client->contractors()->create(
     *         new ContractorInput(name: 'Acme', alias: 'acme', contractorTypeId: 1, taxId: '0000000000'),
     *         new WriteOptions(duplicateCheck: ['taxId']),
     *     );
     *     $result->created; $result->id; $result->matchedBy();
     *
     * @param ContractorInput|array<string, mixed> $input
     * @param WriteOptions|array<string, mixed>    $options
     *
     * @throws \TillioCrm\Api\Exception\IncompleteDuplicateCheckException zanim żądanie
     *                                                                    wyjdzie - pole z duplicateCheck bez wartości w payloadzie
     */
    public function create(ContractorInput|array $input, WriteOptions|array $options = []): WriteResult
    {
        $payload = self::payload($input) + self::payload($options);
        self::assertDuplicateCheckUsable($payload);

        return WriteResult::fromResponse($this->client->post('v2/contractors', $payload), 'contractorId');
    }

    /**
     * `PUT /v2/contractors/{id}` - aktualizacja pól podanych w input
     * (pola pominięte zostają bez zmian). Jawny null (czyszczenie pola,
     * np. `externalId`) wymaga fallbacku tablicowego.
     *
     * Typ kontrahenta (`contractorTypeId`) zmienia się od API 2.32.0 (wcześniej 422
     * `body.fieldNotUpdatable`). Ten sam NIP i typ co inny kontrahent = `ValidationException`
     * z kodem `contractor.taxIdTypeNotUnique` (gdy w CRM włączona unikalność NIP-u).
     * `upsert()` typu nie zmienia.
     *
     *     // Odświeżenie kartoteki danymi z GUS (API >= 2.27.0) - NIP z kartoteki.
     *     $result = $client->contractors()->update(949533, [], new WriteOptions(taxIdLookup: 'validateAndUpdate'));
     *     $result->warnings; // np. registryAddressShared - firma współdzielona przez kilku kontrahentów
     *
     * Opcje (API >= 2.27.0; z `WriteOptions` PUT przyjmuje tylko te dwie, resztę
     * API odrzuci): `taxIdLookup` - `validateOnly` sprawdza NIP w GUS, a
     * `validateAndUpdate` dodatkowo nadpisuje nazwę, pełną nazwę, REGON, formę
     * prawną i adres Podstawowy (aktualizuje istniejący, gdy go nie ma - dodaje).
     * NIP bierze z `taxId` w input, a gdy go nie ma - z kartoteki; kontrahent bez
     * NIP-u = 422 `body.taxIdRequired`. `failOnInvalidTaxId` - nieprawidłowy NIP
     * to 422 zamiast ostrzeżenia. Adres firmy jest wspólny dla kontrahentów z tym
     * samym NIP-em - zmiana obejmie wszystkich (ostrzeżenie `registryAddressShared`).
     *
     * Adresy w input (`address`): od API 2.27.0 adres typu UNIKALNEGO (np. Podstawowy,
     * korespondencyjny - `dictionaries()->addressTypes()`, `isUnique`), który kontrahent
     * już ma, ZASTĘPUJE istniejący (pola nieprzesłane są czyszczone, także kraj);
     * typy nieunikalne dalej się dokładają. Pojedynczy adres zmienisz
     * {@see updateAddress()}, a jedynego Podstawowego nie usuniesz
     * ({@see deleteAddress()} = 422 `address.primaryRequired`).
     *
     * @param ContractorInput|array<string, mixed> $input
     * @param WriteOptions|array<string, mixed>    $options `taxIdLookup`, `failOnInvalidTaxId` (API >= 2.27.0)
     */
    public function update(int $id, ContractorInput|array $input, WriteOptions|array $options = []): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->put('v2/contractors/' . $id, self::payload($input) + self::payload($options)),
            'contractorId',
        );
    }

    /**
     * `POST /v2/contractors/upsert` - paczka "utwórz albo zaktualizuj".
     *
     * HTTP jest ZAWSZE 200 - wynik per item siedzi w {@see UpsertResult}
     * (`created|updated|failed`); sprawdzaj `hasFailures()`.
     *
     * Od API 2.27.0 item `updated` zachowuje się jak {@see update()}: z
     * `taxIdLookup: validateAndUpdate` odświeża z GUS także adres Podstawowy (adres
     * Podstawowy z itemu przegrywa z GUS), a adres typu unikalnego z itemu zastępuje
     * istniejący zamiast dokładać drugi.
     *
     * @param list<ContractorInput|array<string, mixed>> $items
     * @param WriteOptions|array<string, mixed>          $options `duplicateCheck` obowiązuje
     *                                                            KAŻDY item - SDK pilnuje, żeby
     *                                                            wskazane pola miały wartości
     *
     * @throws \TillioCrm\Api\Exception\IncompleteDuplicateCheckException zanim żądanie
     *                                                                    wyjdzie - item z polem duplicateCheck bez wartości
     */
    public function upsert(array $items, WriteOptions|array $options = []): UpsertResult
    {
        $opts = self::payload($options);
        $rows = [];
        foreach ($items as $item) {
            $row = self::payload($item);
            self::assertDuplicateCheckUsable($row + $opts);
            $rows[] = $row;
        }

        return UpsertResult::fromResponse($this->client->post('v2/contractors/upsert', ['items' => $rows] + $opts));
    }

    /**
     * `GET /v2/contractors/{id}/addresses` - wszystkie adresy kartoteki
     * (lista bez stronicowania).
     *
     * @return list<Address>
     */
    public function addresses(int $contractorId): array
    {
        return self::mapList(
            $this->client->get(sprintf('v2/contractors/%d/addresses', $contractorId)),
            Address::fromArray(...),
        );
    }

    /**
     * `POST /v2/contractors/{id}/addresses` - dodanie adresu. Wymagane
     * `addressTypeId` (typy z `GET /v2/address/types`).
     *
     * @param AddressInput|array<string, mixed> $input
     */
    public function addAddress(int $contractorId, AddressInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->post(sprintf('v2/contractors/%d/addresses', $contractorId), self::payload($input)),
            'addressId',
        );
    }

    /**
     * `PUT /v2/addresses/{id}` - aktualizacja adresu (id z listy adresów).
     *
     * @param AddressInput|array<string, mixed> $input
     */
    public function updateAddress(int $addressId, AddressInput|array $input): WriteResult
    {
        return WriteResult::fromResponse(
            $this->client->put('v2/addresses/' . $addressId, self::payload($input)),
            'addressId',
        );
    }

    /**
     * `DELETE /v2/addresses/{id}` - usunięcie adresu.
     *
     * Jedynego adresu Podstawowego kontrahenta nie da się usunąć (od API 2.27.0):
     * 422 `address.primaryRequired` (ValidationException). Popraw go przez
     * {@see updateAddress()} albo najpierw dodaj inny adres Podstawowy.
     */
    public function deleteAddress(int $addressId): void
    {
        $this->client->delete('v2/addresses/' . $addressId);
    }
}
