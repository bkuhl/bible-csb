<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB;

use BKuhl\ScriptureRanges\ScriptureRange;

/**
 * Reads arrays that ScriptureRange::toArray() saved before bible-csb 1.3, whatever scripture-ranges
 * version saved them. Those left out an end verse equal to the chapter's verse count, which
 * ScriptureRange::fromArray() now reads as the last verse: a saved Acts 15:1-40 would load as 15:1-41.
 *
 * Arrays saved since look the same, and toArray() leaves out an end verse that is the last, so run each
 * array through here exactly once, before saving new ranges: a second pass cuts Mark 9:30-50 to 9:30-48.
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
        $span['end']['verse'] ??= self::oldLastVerse($book, $span['start'], $span['end']['chapter']);

        return $span;
    }

    /**
     * The verse count, stepped back to a verse that exists: Luke 17's count, 36, is a number the CSB
     * skips. A span that starts on that number keeps it, as it did before, rather than ending before it starts.
     *
     * @param array{chapter: int, verse: int} $start
     */
    private static function oldLastVerse(Book $book, array $start, int $chapter): int
    {
        $count = $book->chapterVerseCount($chapter);
        $firstVerse = $book->firstVerse($chapter);

        $verse = $count;
        while ($verse > $firstVerse && !$book->hasVerse($chapter, $verse)) {
            $verse--;
        }

        return $start['chapter'] === $chapter && $verse < $start['verse'] ? $count : $verse;
    }
}
