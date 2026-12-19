# PHP Bible Translation CSB Library

A PHP library for working with the Christian Standard Bible (CSB) translation. This library provides a clean, object-oriented interface for accessing Bible text, chapters, and verses.

# Licensing

This PHP library enables interaction with the Christian Standard Bible (CSB) text.

> [!IMPORTANT]
> The CSB text is copyrighted by Holman Bible Publishers. Users must obtain permission from Holman Bible Publishers for any CSB text used with this library. See [csbible.com](https://csbible.com) for permission details.

## Installation

```bash
composer require bkuhl/bible-csb
```

## Usage

### Creating a Book

The library provides a `BookFactory` to create book instances:

```php
use BKuhl\BibleCSB\BookFactory;

$bookFactory = new BookFactory();

$genesis = $bookFactory->make(BookEnum::GENESIS);

$oldTestamentBooks = $bookFactory->makeByTestament(Testament::OLD);
$newTestamentBooks = $bookFactory->makeByTestament(Testament::NEW);

$allBooks = $bookFactory->makeAll();
```

### Working with Books

Each book provides basic information and access to its chapters:

```php
$name = $genesis->name(); // Returns "Genesis"
$position = $genesis->position(); // Returns 1
$abbreviation = $genesis->abbreviation(); // Returns "Gen"
$testament = $genesis->testament(); // Returns Testament::OLD

$chapterCount = $genesis->chapterCount(); // Returns 50

$chapters = $genesis->chapters(); // Returns array of Chapter objects

$chapter1 = $genesis->chapter(1); // Returns Chapter object for Genesis 1

// The CSB skips some verse numbers, so a chapter's verse count isn't always its last verse
$acts = $bookFactory->make(BookEnum::ACTS);
$acts->chapterVerseCount(15); // Returns 40
$acts->firstVerse(15); // Returns 1
$acts->lastVerse(15); // Returns 41
$acts->hasVerse(15, 34); // Returns false
```

### Working with Chapters

Chapters provide access to verses and chapter information:

```php
$number = $chapter1->number(); // Returns 1

$book = $chapter1->book(); // Returns the Book object

$verseCount = $chapter1->verseCount(); // Returns number of verses in chapter

$first = $chapter1->firstVerseNumber(); // Returns 1
$last = $chapter1->lastVerseNumber(); // Returns 31; can exceed verseCount() where the CSB skips a number (Acts 15 has 40 verses and ends at 41)

$verses = $chapter1->verses(); // Returns array of Verse objects

$verse = $chapter1->verse(1); // Returns Verse object for verse 1

$hasVerse = $chapter1->hasVerse(1); // Returns true if verse exists
```

### Working with Verses

Verses provide access to the text and verse information:

```php
$text = $verse1->text(); // Returns the verse text

$number = $verse1->number(); // Returns 1

$chapter = $verse1->chapter(); // Returns the Chapter object
```

## Example: Reading Genesis 1:1

```php
use BKuhl\BibleCSB\BookFactory;
use BKuhl\BibleCSB\BookEnum;

$bookFactory = new BookFactory();
$genesis = $bookFactory->make(BookEnum::GENESIS);
$chapter1 = $genesis->chapter(1);
$verse1 = $chapter1->verse(1);

echo $verse1->text(); // Outputs: "In the beginning God created the heavens and the earth."
```

## Example: Reading an Entire Chapter

```php
use BKuhl\BibleCSB\BookFactory;
use BKuhl\BibleCSB\BookEnum;

$bookFactory = new BookFactory();
$genesis = $bookFactory->make(BookEnum::GENESIS);
$chapter1 = $genesis->chapter(1);

foreach ($chapter1->verses() as $verse) {
    echo "Verse {$verse->number()}: {$verse->text()}\n";
}
```

## Example: Finding a Verse by Number Across All Chapters

```php
use BKuhl\BibleCSB\BookFactory;
use BKuhl\BibleCSB\BookEnum;

$bookFactory = new BookFactory();
$genesis = $bookFactory->make(BookEnum::GENESIS);

$verseText = $genesis->verse(1); // Returns the text of verse 1 from any chapter
```

## Scripture Ranges

Books work with [bkuhl/scripture-ranges](https://github.com/bkuhl/scripture-ranges). Pass a `BookResolver` to its builder to name books by `BookEnum`, position or abbreviation. In Laravel, the service provider binds a builder that already has one.

Books tell the library which verse numbers the CSB skips. Whole chapters end on their real last verse, and excluding a skipped number removes nothing. Ranges can also run across books:

```php
use BKuhl\BibleCSB\BookEnum;
use BKuhl\BibleCSB\BookResolver;
use BKuhl\ScriptureRanges\ScriptureRangeBuilder;

(new ScriptureRangeBuilder([new BookResolver()]))
    ->with(BookEnum::ACTS, 15)
    ->build()
    ->reference(); // "Acts 15", covering 15:1-41

(new ScriptureRangeBuilder([new BookResolver()]))
    ->with(BookEnum::DANIEL, 6, 2, toBook: BookEnum::JONAH)
    ->build()
    ->reference(); // "Daniel 6-Jonah 2"
```

A builder adds every `with()` to the same collection, so start a new one for each collection.

See its README for exclusions, reference styles and consecutive chapters.

### Upgrading to bible-csb 1.3

Before bible-csb 1.3, whatever scripture-ranges version you used, books didn't tell scripture-ranges which verse numbers the CSB skips, so it took a chapter's verse count as its last verse. In the chapters below, a whole chapter stopped short of its last verse. 1.3 fixes that, but it changes how saved ranges load.

`ScriptureRange::toArray()` leaves out an end verse that ends its chapter. Arrays saved before 1.3 left out an end verse equal to the verse count. `ScriptureRange::fromArray()` now reads a missing end verse as the last verse, so in these chapters a saved range or exclusion that ended on the verse count now runs to the last verse:

| Chapter | Verse count | Last verse | Skipped |
|---|---|---|---|
| Matthew 17 | 26 | 27 | 21 |
| Matthew 18 | 34 | 35 | 11 |
| Matthew 23 | 38 | 39 | 14 |
| Mark 7 | 36 | 37 | 16 |
| Mark 9 | 48 | 50 | 44, 46 |
| Mark 11 | 32 | 33 | 26 |
| Mark 15 | 46 | 47 | 28 |
| Luke 17 | 36 | 37 | 36 |
| Luke 23 | 55 | 56 | 17 |
| John 5 | 46 | 47 | 4 |
| Acts 8 | 39 | 40 | 37 |
| Acts 15 | 40 | 41 | 34 |
| Acts 24 | 26 | 27 | 7 |
| Acts 28 | 30 | 31 | 29 |
| Romans 16 | 26 | 27 | 24 |

For a range saved as a whole chapter, this restores the verse it was missing. To keep exactly what was saved instead, load old arrays with `LegacyRangeLoader` and save them again. `toArray()` then keeps the end verse wherever it isn't the last:

```php
use BKuhl\BibleCSB\LegacyRangeLoader;

$range = LegacyRangeLoader::fromArray($saved, $acts); // Acts 15:1-40, as saved before 1.3
$range->toArray(); // ['end' => ['chapter' => 15, 'verse' => 40, ...], ...]
```

In Luke 17 the verse count, 36, is the number the CSB skips, so `LegacyRangeLoader` ends those ranges at 35, the last verse that exists before it.

An old array can't be told apart from one saved by 1.3 or later, so load only arrays saved before you upgraded, and run each through `LegacyRangeLoader` exactly once, before saving any new ranges. `toArray()` leaves out an end verse that is the chapter's last, so a second pass would cut it back to the verse count: Mark 9:30-50 would become 9:30-48. Load arrays saved by 1.3 or later with `ScriptureRange::fromArray()`.
