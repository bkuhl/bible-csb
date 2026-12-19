<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB;

use BKuhl\ScriptureRanges\ScriptureRange;

/**
 * Reads arrays that ScriptureRange::toArray() saved before bible-csb 1.3, whatever scripture-ranges
 * version saved them. Those left out an end verse equal to the chapter's verse count, which
 * ScriptureRange::fromArray() now reads as the last verse: a saved Acts 15:1-40 would load as 15:1-41.
 *
 * Arrays saved since can't be told apart, so only load arrays saved before upgrading. Saving one again
 * with toArray() keeps an end verse that isn't the last, so loading it here a second time changes nothing.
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

    private static function withVerses(array $span, Book $book): array
    {
        $span['start']['verse'] ??= 1;
        $span['end']['verse'] ??= self::lastVerseWithin($book, $span['end']['chapter'], $book->chapterVerseCount($span['end']['chapter']));

        return $span;
    }

    /**
     * Luke 17's verse count, 36, is a number the CSB skips, so the old end steps back to verse 35.
     */
    private static function lastVerseWithin(Book $book, int $chapter, int $verse): int
    {
        while (!$book->hasVerse($chapter, $verse)) {
            $verse--;
        }

        return $verse;
    }
}
