<?php

declare(strict_types=1);

namespace tests;

use BKuhl\BibleCSB\BookEnum;
use BKuhl\BibleCSB\BookFactory;
use BKuhl\BibleCSB\BookResolver;
use BKuhl\ScriptureRanges\ScriptureRange;
use BKuhl\ScriptureRanges\ScriptureRangeBuilder;
use PHPUnit\Framework\TestCase;

class ScriptureRangesTest extends TestCase
{
    private ScriptureRangeBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new ScriptureRangeBuilder([new BookResolver()]);
    }

    public function testAWholeChapterThatSkipsAVerseIsNamedAsTheChapter(): void
    {
        $collection = $this->builder->with(BookEnum::ACTS, 15)->build();

        $this->assertSame('Acts 15', $collection->reference());
        $this->assertSame(41, $collection->getRanges()[0]->endVerse());
    }

    public function testExcludingANumberTheCsbSkipsRemovesNothing(): void
    {
        $collection = $this->builder
            ->with(BookEnum::ACTS, 15)
            ->without(BookEnum::ACTS, 15, verse: 34)
            ->build();

        $this->assertSame('Acts 15', $collection->reference());
        $this->assertTrue($collection->hasConsecutiveChapters(1));
    }

    public function testExclusionsAroundASkippedNumberShowTheVersesLeft(): void
    {
        $collection = $this->builder
            ->with(BookEnum::ACTS, 15)
            ->without(BookEnum::ACTS, 15, verse: 33, toVerse: 35)
            ->build();

        $this->assertSame('Acts (15:1-32, 15:36-41)', $collection->reference());
    }

    public function testARangeAcrossBooksCoversTheBooksBetween(): void
    {
        $collection = $this->builder
            ->with(BookEnum::DANIEL, 6, 2, toBook: BookEnum::JONAH)
            ->build();

        $this->assertSame('Daniel 6-Jonah 2', $collection->reference());
        $this->assertCount(6, $collection->getRanges());
    }

    public function testConsecutiveChaptersCountOnIntoTheNextBook(): void
    {
        $collection = $this->builder
            ->with(BookEnum::AMOS, 9, 1, toBook: BookEnum::JONAH)
            ->build();

        $this->assertTrue($collection->hasConsecutiveChapters(3));
        $this->assertFalse($collection->hasConsecutiveChapters(4));
    }

    public function testAWholeChapterRoundTripsThroughAnArrayToItsLastVerse(): void
    {
        $acts = (new BookFactory())->make(BookEnum::ACTS);
        $range = $this->builder->with($acts, 15)->build()->getRanges()[0];

        $this->assertArrayNotHasKey('verse', $range->toArray()['end']);
        $this->assertSame(41, ScriptureRange::fromArray($range->toArray(), $acts)->endVerse());
    }
}
