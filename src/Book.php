<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB;

use BKuhl\BibleCSB\Exception\ChapterNotFoundException;
use BKuhl\BibleCSB\Exception\EmptyChapterException;
use BKuhl\ScriptureRanges\Interfaces\BookInterface as ScriptureRangesBookInterface;
use BKuhl\ScriptureRanges\Interfaces\VerseNumberingInterface;

abstract class Book implements BookInterface, ScriptureRangesBookInterface, VerseNumberingInterface
{
    private ?array $chapterCache = null;

    /** @var array<int, array{int, int}> First and last verse number by chapter */
    private array $verseBounds = [];

    abstract public function testament(): Testament;
    abstract public function name(): string;
    abstract public function position(): int;
    abstract public function abbreviation(): string;

    /**
     * @return array<int, Chapter>
     */
    public function chapters(): array
    {
        if ($this->chapterCache === null) {
            $this->chapterCache = $this->buildChapters();
        }

        return $this->chapterCache;
    }

    public function chapterCount(): int
    {
        return count($this->getChapterData());
    }

    /**
     * How many verses the chapter has, not its last verse number: use lastVerse() for that.
     */
    public function chapterVerseCount(int $chapter): int
    {
        return count($this->chapterVerses($chapter));
    }

    public function firstVerse(int $chapter): int
    {
        return $this->verseBounds($chapter)[0];
    }

    /**
     * The last verse number, which is more than the verse count where the CSB skips a number (Acts 15 ends at 41).
     */
    public function lastVerse(int $chapter): int
    {
        return $this->verseBounds($chapter)[1];
    }

    /**
     * False for a number the CSB skips (Acts 15:34), though it falls between firstVerse() and lastVerse().
     */
    public function hasVerse(int $chapter, int $verse): bool
    {
        return isset($this->chapterVerses($chapter)[$verse]);
    }

    /**
     * Cached because scripture-ranges asks for a chapter's bounds many times per range.
     *
     * @return array{int, int}
     */
    private function verseBounds(int $chapter): array
    {
        if (!isset($this->verseBounds[$chapter])) {
            $numbers = array_keys($this->chapterVerses($chapter));
            if ($numbers === []) {
                throw new EmptyChapterException($chapter, $this);
            }

            $this->verseBounds[$chapter] = [min($numbers), max($numbers)];
        }

        return $this->verseBounds[$chapter];
    }

    /**
     * @return array<int, string>
     */
    private function chapterVerses(int $chapter): array
    {
        $chapterData = $this->getChapterData();
        if (!isset($chapterData[$chapter])) {
            throw new ChapterNotFoundException($chapter, $this);
        }

        return $chapterData[$chapter]['verses'];
    }

    public function chapter(int $number): Chapter
    {
        $chapters = $this->chapters();
        if (!isset($chapters[$number])) {
            throw new ChapterNotFoundException($number, $this);
        }
        return $chapters[$number];
    }

    /**
     * @return array<int, Chapter>
     */
    protected function buildChapters(): array
    {
        $chapterFactory = new ChapterFactory();
        $chapters = [];
        foreach ($this->getChapterData() as $number => $chapterData) {
            $chapters[$number] = $chapterFactory->create($number, $this, $chapterData['verses']);
        }

        return $chapters;
    }

    /**
     * @return array<int, array{sections: array<int, string>, verses: array<int, string>, versesToSections: array<int, int>}>
     */
    abstract protected function getChapterData(): array;

    /**
     * Serialize the book to store only the book ID
     *
     * @return array{bookId: int}
     */
    public function __serialize(): array
    {
        return [
            'bookId' => $this->position(),
        ];
    }

    /**
     * Unserialize the book from stored book ID
     *
     * @param array{bookId: int} $data
     */
    public function __unserialize(array $data): void
    {
        // Verify the book ID matches this instance's position
        // (the concrete class already has the correct book ID via position())
        if ($this->position() !== $data['bookId']) {
            throw new \RuntimeException(
                sprintf(
                    'Book ID mismatch during unserialization: expected %d, got %d',
                    $this->position(),
                    $data['bookId']
                )
            );
        }

        // Clear chapter cache so it rebuilds when needed
        $this->chapterCache = null;
    }
} 