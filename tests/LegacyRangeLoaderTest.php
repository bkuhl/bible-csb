<?php

declare(strict_types=1);

namespace tests;

use BKuhl\BibleCSB\Book\Acts;
use BKuhl\BibleCSB\Book\Genesis;
use BKuhl\BibleCSB\Book\Mark;
use BKuhl\BibleCSB\LegacyRangeLoader;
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
}
