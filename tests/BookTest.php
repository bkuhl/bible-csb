<?php

declare(strict_types=1);

namespace tests;

use BKuhl\BibleCSB\Book\Acts;
use BKuhl\BibleCSB\Book\Daniel;
use BKuhl\BibleCSB\Book\Genesis;
use BKuhl\BibleCSB\Book\Mark;
use BKuhl\BibleCSB\BookFactory;
use BKuhl\BibleCSB\BookResolver;
use BKuhl\ScriptureRanges\ScriptureRangeBuilder;
use BKuhl\BibleCSB\Exception\ChapterNotFoundException;
use PHPUnit\Framework\TestCase;

class BookTest extends TestCase
{
    private Genesis $book;

    protected function setUp(): void
    {
        $this->book = new Genesis();
    }

    public function testChapterVerseCountReturnsCorrectCount(): void
    {
        $count = $this->book->chapterVerseCount(1);
        $this->assertEquals(31, $count);
    }

    public function testChapterVerseCountThrowsExceptionForInvalidChapter(): void
    {
        $this->expectException(ChapterNotFoundException::class);
        $this->expectExceptionMessage('Chapter 999 not found in Genesis');

        $this->book->chapterVerseCount(999);
    }

    public function testChaptersReportTheirFirstAndLastVerseNumbers(): void
    {
        $this->assertSame(1, $this->book->firstVerse(1));
        $this->assertSame(31, $this->book->lastVerse(1));
    }

    public function testLastVerseIsTheLastNumberWhenTheCsbSkipsOne(): void
    {
        $acts = new Acts();

        $this->assertSame(40, $acts->chapterVerseCount(15));
        $this->assertSame(41, $acts->lastVerse(15));
    }

    public function testLastVerseAccountsForEverySkippedNumber(): void
    {
        $mark = new Mark();

        $this->assertSame(48, $mark->chapterVerseCount(9));
        $this->assertSame(50, $mark->lastVerse(9));
    }

    /**
     * firstVerse() and lastVerse() read the ends of each chapter's verse keys, so the data must keep them sorted.
     */
    public function testEveryChapterReportsItsLowestAndHighestVerseNumbers(): void
    {
        foreach ((new BookFactory())->makeAll() as $book) {
            foreach ($book->chapters() as $number => $chapter) {
                $verseNumbers = array_keys($chapter->verses());

                $this->assertSame(min($verseNumbers), $book->firstVerse($number), "{$book->name()} $number");
                $this->assertSame(max($verseNumbers), $book->lastVerse($number), "{$book->name()} $number");
            }
        }
    }

    public function testLastVerseThrowsForAnInvalidChapter(): void
    {
        $this->expectException(ChapterNotFoundException::class);

        $this->book->lastVerse(999);
    }

    public function testAWholeChapterThatSkipsAVerseIsNamedAsTheChapter(): void
    {
        $collection = (new ScriptureRangeBuilder([new BookResolver()]))->with(new Acts(), 15)->build();

        $this->assertSame('Acts 15', $collection->reference());
        $this->assertSame(41, $collection->getRanges()[0]->endVerse());
    }

    public function testARangeAcrossBooksCoversTheBooksBetween(): void
    {
        $collection = (new ScriptureRangeBuilder([new BookResolver()]))
            ->with(new Daniel(), 6, 2, toBook: 32)
            ->build();

        $this->assertSame('Daniel 6-Jonah 2', $collection->reference());
        $this->assertCount(6, $collection->getRanges());
    }
}
