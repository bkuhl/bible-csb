<?php

declare(strict_types=1);

namespace tests;

use BKuhl\BibleCSB\Book;
use BKuhl\BibleCSB\Book\Acts;
use BKuhl\BibleCSB\Book\Genesis;
use BKuhl\BibleCSB\Book\Luke;
use BKuhl\BibleCSB\Book\Mark;
use BKuhl\BibleCSB\Exception\EmptyChapterException;
use BKuhl\BibleCSB\LegacyRangeLoader;
use BKuhl\BibleCSB\Testament;
use BKuhl\ScriptureRanges\ScriptureRange;
use PHPUnit\Framework\TestCase;

class LegacyRangeLoaderTest extends TestCase
{
    public function testAnOmittedEndVerseMeantTheChaptersVerseCount(): void
    {
        $acts = new Acts();
        $saved = ['start' => ['book' => 44, 'chapter' => 15], 'end' => ['book' => 44, 'chapter' => 15]];

        $this->assertSame(41, ScriptureRange::fromArray($saved, $acts)->endVerse());
        $this->assertSame(40, LegacyRangeLoader::fromArray($saved, $acts)->endVerse());
    }

    public function testSavingAgainKeepsTheEndVerseExplicit(): void
    {
        $acts = new Acts();
        $saved = ['start' => ['book' => 44, 'chapter' => 15, 'verse' => 30], 'end' => ['book' => 44, 'chapter' => 15]];

        $resaved = LegacyRangeLoader::fromArray($saved, $acts)->toArray();

        $this->assertSame(40, $resaved['end']['verse']);
        $this->assertSame(40, ScriptureRange::fromArray($resaved, $acts)->endVerse());
    }

    public function testExclusionsKeepTheirOldEndVerse(): void
    {
        $mark = new Mark();
        $saved = [
            'start' => ['book' => 41, 'chapter' => 9],
            'end' => ['book' => 41, 'chapter' => 9, 'verse' => 50],
            'exclude' => [['start' => ['chapter' => 9, 'verse' => 45], 'end' => ['chapter' => 9]]],
        ];

        $range = LegacyRangeLoader::fromArray($saved, $mark);

        $this->assertSame(1, $range->startVerse());
        $this->assertSame(['startChapter' => 9, 'endChapter' => 9, 'startVerse' => 45, 'endVerse' => 48], $range->exclusions()[0]);
    }

    public function testChaptersWithoutSkippedNumbersLoadAsBefore(): void
    {
        $genesis = new Genesis();
        $saved = ['start' => ['book' => 1, 'chapter' => 1, 'verse' => 5], 'end' => ['book' => 1, 'chapter' => 2]];

        $this->assertEquals(ScriptureRange::fromArray($saved, $genesis), LegacyRangeLoader::fromArray($saved, $genesis));
    }

    public function testAVerseCountTheCsbSkipsStepsBackToTheVerseBefore(): void
    {
        $luke = new Luke();
        $saved = [
            'start' => ['book' => 42, 'chapter' => 17],
            'end' => ['book' => 42, 'chapter' => 17],
            'exclude' => [['start' => ['chapter' => 17, 'verse' => 30], 'end' => ['chapter' => 17]]],
        ];

        $range = LegacyRangeLoader::fromArray($saved, $luke);

        $this->assertSame(35, $range->endVerse());
        $this->assertSame(35, $range->exclusions()[0]['endVerse']);
        $this->assertSame('Luke 17:1-35', $range->reference());
    }

    public function testAnExplicitEndVerseIsKept(): void
    {
        $mark = new Mark();
        $saved = ['start' => ['book' => 41, 'chapter' => 9, 'verse' => 30], 'end' => ['book' => 41, 'chapter' => 9, 'verse' => 50]];

        $this->assertSame(50, LegacyRangeLoader::fromArray($saved, $mark)->endVerse());
    }

    public function testASpanStartingOnLuke17sVerseCountKeepsIt(): void
    {
        $luke = new Luke();
        $saved = [
            'start' => ['book' => 42, 'chapter' => 17, 'verse' => 36],
            'end' => ['book' => 42, 'chapter' => 17],
        ];

        $this->assertSame(36, LegacyRangeLoader::fromArray($saved, $luke)->endVerse());

        $saved = [
            'start' => ['book' => 42, 'chapter' => 17],
            'end' => ['book' => 42, 'chapter' => 17, 'verse' => 37],
            'exclude' => [['start' => ['chapter' => 17, 'verse' => 36], 'end' => ['chapter' => 17]]],
        ];

        $this->assertSame(36, LegacyRangeLoader::fromArray($saved, $luke)->exclusions()[0]['endVerse']);
    }

    public function testAChapterWithNoVersesThrows(): void
    {
        $book = new class extends Book {
            public function testament(): Testament
            {
                return Testament::OLD;
            }

            public function name(): string
            {
                return 'Test';
            }

            public function position(): int
            {
                return 0;
            }

            public function abbreviation(): string
            {
                return 'Tst';
            }

            protected function getChapterData(): array
            {
                return [1 => ['sections' => [], 'verses' => [], 'versesToSections' => []]];
            }
        };

        $this->expectException(EmptyChapterException::class);

        LegacyRangeLoader::fromArray(['start' => ['chapter' => 1], 'end' => ['chapter' => 1]], $book);
    }
}
