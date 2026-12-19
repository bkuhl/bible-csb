<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB;

use BKuhl\ScriptureRanges\ScriptureRange;

/**
 * Reads arrays that ScriptureRange::toArray() saved before 1.3.0. Those left out an end verse equal to
 * the chapter's verse count, which ScriptureRange::fromArray() now reads as the chapter's last verse:
 * a saved Acts 15:1-40 would load as 15:1-41. Load old arrays here and save them again with toArray(),
 * which then keeps the end verse wherever it isn't the last.
 */
final class LegacyRangeLoader
{
    /**
     * @param array{start: array{chapter: int, verse?: int}, end: array{chapter: int, verse?: int}, exclude?: list<array{start: array{chapter: int, verse?: int}, end: array{chapter: int, verse?: int}}>} $data
     */
    public static function fromArray(array $data, Book $book): ScriptureRange
    {
        $data = self::withVerses($data, $book);

        foreach ($data['exclude'] ?? [] as $index => $exclusion) {
            $data['exclude'][$index] = self::withVerses($exclusion, $book);
        }

        return ScriptureRange::fromArray($data, $book);
    }

    /**
     * Fills in the verses the old toArray() left out: verse 1 and the chapter's verse count.
     */
    private static function withVerses(array $span, Book $book): array
    {
        $span['start']['verse'] ??= 1;
        $span['end']['verse'] ??= $book->chapterVerseCount($span['end']['chapter']);

        return $span;
    }
}
