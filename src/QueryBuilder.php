<?php

declare(strict_types=1);

namespace TillioCrm\Api;

use TillioCrm\Api\Exception\InvalidFilterException;

/**
 * Normalizacja parametrów zapytania do postaci, której oczekuje v2.
 *
 * DLACZEGO w ogóle: v2 odrzuca nieznany parametr błędem 400 (literówka w filtrze
 * nie może cicho zwrócić całej bazy), więc do query stringa ma trafić dokładnie to,
 * co wołający podał - bez śmieci po `null`-ach z opcjonalnych argumentów. A daty
 * i booleany muszą wyjść w JEDNYM formacie, bo `updatedAfter` z `DateTime::__toString`
 * to gwarantowany 400. Od API 2.14.0 daty są sprawdzane ściśle: pusty string
 * albo nieistniejący dzień też daje 400 `query.invalidDate` zamiast cichej
 * zamiany na "teraz".
 *
 * STRAŻNIK `customField[...]`: pusty string jest odrzucany wyjątkiem (w kontrakcie
 * v2 znaczy "pole nieustawione" i przypadkowo sklejałby rekordy - patrz
 * `CustomFieldFilter`), a zamierzone filtrowanie po braku wartości wyraża się
 * enumem `CustomFieldFilter::NotSet`.
 *
 * FILTRY-LISTY - rekord pasuje, gdy ma DOWOLNĄ z wartości. Zapis zależy od typu elementów:
 *  - same liczby całkowite (`['id' => [12, 15, 18]]`) wychodzą jako `id=12,15,18`
 *    (API >= 2.17.0, filtry dokładne po liczbie: `id`, `contractorId`, `leadId`,
 *    `ownerUserId` i pozostałe `*Id`), tak samo `include` (wiele wartości po przecinku),
 *  - lista z tekstem (`['taxId' => ['5260250995', '1234567890']]`, także `['id' => ['12']]`)
 *    wychodzi zapisem tablicowym `taxId[0]=...&taxId[1]=...` (API >= 2.30.0, każdy filtr
 *    dokładny po tekście albo liczbie: `taxId`, `sku`, `externalId`, `ean`...). Tekst może
 *    zawierać przecinek (SKU), bo nic nie jest sklejane. Starsza instancja odrzuci taki
 *    zapis błędem 400 `query.invalidValue` - przy niej id podawaj jako liczby,
 *  - lista w `customField` (`['customField' => ['erp_id' => ['OPT-1', 'OPT-2']]]`) wychodzi
 *    zawsze zapisem tablicowym (API >= 2.30.0); przy polu wielowartościowym rekord pasuje,
 *    gdy ma którąkolwiek z wartości.
 * WARTOŚCI TEKSTOWE PODAWAJ JAKO STRINGI: NIP czy SKU jako liczby wyszłyby po przecinku,
 * a v2 szukałoby wtedy jednego tekstu `a,b` - zero trafień bez błędu. Duplikaty wypadają
 * (API i tak je pomija), a PRZED wysłaniem odrzucamy: więcej niż {@see MAX_LIST_VALUES}
 * różnych wartości (limit API), pustą listę (bez filtra zapytanie zwróciłoby WSZYSTKIE
 * rekordy), element pusty albo inny niż liczba całkowita i tekst, a w zapisie po przecinku
 * także tekst z przecinkiem.
 *
 * NIE ESCAPUJEMY `%` ANI `_` - decyzja, nie przeoczenie. Filtry częściowe v2
 * escapują znaki wieloznaczne po swojej stronie, zanim opakują wartość w `%…%`.
 * Dołożenie escapowania tutaj dałoby podwójne escapowanie: wartość zawierająca `%`
 * przestałaby się znajdować. Wstrzyknięcia to nie dotyczy - wartości są bindowane.
 */
final class QueryBuilder
{
    /**
     * Najwięcej wartości w jednym filtrze-liście (`?id=1,2,3`) - limit API v2.
     * Większy zbiór dziel na paczki: `array_chunk($ids, QueryBuilder::MAX_LIST_VALUES)`.
     */
    public const int MAX_LIST_VALUES = 100;

    /**
     * Normalizuje tablicę parametrów: wycina `null`-e, formatuje daty i booleany,
     * zapisuje listy wartości (przecinek albo zapis tablicowy - patrz opis klasy),
     * waliduje wartości filtrów `customField[...]`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     *
     * @throws InvalidFilterException gdy filtr `customField[...]` niesie pusty string albo
     *                                filtr-lista jest pusta, za długa lub ma niedozwolony element
     */
    public static function build(array $params): array
    {
        return self::normalize($params, false);
    }

    /**
     * Data w ISO 8601 z offsetem strefy - format przyjmowany przez wszystkie filtry dat v2.
     */
    public static function date(\DateTimeInterface $date): string
    {
        return $date->format(\DateTimeInterface::ATOM);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private static function normalize(array $params, bool $inCustomField): array
    {
        $query = [];

        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_array($value) && array_is_list($value) && $inCustomField) {
                $query[$key] = self::valueList(sprintf('customField[%s]', $key), $value);
                continue;
            }

            if (is_array($value) && array_is_list($value) && $key !== 'customField') {
                $query[$key] = $key === 'include' || self::onlyIntegers($value)
                    ? self::csv((string) $key, $value)
                    : self::valueList((string) $key, $value);
                continue;
            }

            if (is_array($value)) {
                $nested = self::normalize($value, $inCustomField || $key === 'customField');
                if ($nested !== []) {
                    $query[$key] = $nested;
                }
                continue;
            }

            $query[$key] = self::scalar($key, $value, $inCustomField || $key === 'customField');
        }

        return $query;
    }

    /**
     * Filtr-lista sklejony przecinkiem (`id=12,15,18`), bez duplikatów.
     *
     * @param list<mixed> $values
     *
     * @throws InvalidFilterException
     */
    private static function csv(string $key, array $values): string
    {
        if ($values === []) {
            throw new InvalidFilterException(sprintf(
                'Pusta lista w filtrze %s - zapytanie bez tego filtra zwróciłoby WSZYSTKIE rekordy. '
                . 'Przy pustym zbiorze pomiń zapytanie albo sam filtr.',
                $key,
            ));
        }

        $items = [];
        foreach ($values as $item) {
            if (!is_int($item) && !(is_string($item) && $item !== '' && !str_contains($item, ','))) {
                throw new InvalidFilterException(sprintf(
                    'Element listy w filtrze %s musi być liczbą całkowitą albo niepustym tekstem bez przecinka (%s).',
                    $key,
                    get_debug_type($item),
                ));
            }
            $items[(string) $item] = true;
        }

        if (count($items) > self::MAX_LIST_VALUES) {
            throw new InvalidFilterException(sprintf(
                'Filtr %s przyjmuje najwyżej %d wartości na raz (podano %d różnych). '
                . 'Podziel zbiór: array_chunk($ids, QueryBuilder::MAX_LIST_VALUES).',
                $key,
                self::MAX_LIST_VALUES,
                count($items),
            ));
        }

        return implode(',', array_keys($items));
    }

    /**
     * @param list<mixed> $values
     */
    private static function onlyIntegers(array $values): bool
    {
        foreach ($values as $item) {
            if (!is_int($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Filtr-lista zapisem tablicowym (`taxId[0]=a&taxId[1]=b`, API >= 2.30.0): wartości
     * jako stringi, bez duplikatów, w kolejności wejścia.
     *
     * @param list<mixed> $values
     *
     * @return list<string>
     *
     * @throws InvalidFilterException
     */
    private static function valueList(string $key, array $values): array
    {
        if ($values === []) {
            throw new InvalidFilterException(sprintf(
                'Pusta lista w filtrze %s - zapytanie bez tego filtra zwróciłoby WSZYSTKIE rekordy. '
                . 'Przy pustym zbiorze pomiń zapytanie albo sam filtr.',
                $key,
            ));
        }

        $items = [];
        foreach ($values as $item) {
            if (!is_int($item) && !(is_string($item) && trim($item) !== '')) {
                throw new InvalidFilterException(sprintf(
                    'Element listy w filtrze %s musi być liczbą całkowitą albo niepustym tekstem (%s). '
                    . 'Brak wartości (CustomFieldFilter::NotSet) wyraża się osobnym zapytaniem, nie elementem listy.',
                    $key,
                    get_debug_type($item),
                ));
            }
            $items[(string) $item] = true;
        }

        if (count($items) > self::MAX_LIST_VALUES) {
            throw new InvalidFilterException(sprintf(
                'Filtr %s przyjmuje najwyżej %d wartości na raz (podano %d różnych). '
                . 'Podziel zbiór: array_chunk($values, QueryBuilder::MAX_LIST_VALUES).',
                $key,
                self::MAX_LIST_VALUES,
                count($items),
            ));
        }

        return array_map(strval(...), array_keys($items));
    }

    private static function scalar(string|int $key, mixed $value, bool $inCustomField): string
    {
        if ($value instanceof CustomFieldFilter) {
            // Jedyna legalna droga do pustej wartości filtra - jawna, nie przypadkowa.
            return '';
        }

        if ($inCustomField && $value === '') {
            throw new InvalidFilterException(sprintf(
                'Pusty string w filtrze customField[%s] - w kontrakcie v2 znaczy "pole nieustawione" '
                . 'i zwróciłby WSZYSTKIE rekordy bez wartości. Jeżeli o to chodzi, użyj CustomFieldFilter::NotSet.',
                $key,
            ));
        }

        if ($value instanceof \DateTimeInterface) {
            return self::date($value);
        }

        if (is_bool($value)) {
            // `1`/`0`, a nie `true`/`false`: v2 przyjmuje oba zapisy na filtrach typu
            // bool, ale `1`/`0` przechodzi też tam, gdzie pole bywało typu int.
            return $value ? '1' : '0';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        throw new InvalidFilterException(sprintf(
            'Wartości filtra %s nie da się zapisać w query stringu (%s).',
            $key,
            get_debug_type($value),
        ));
    }
}
