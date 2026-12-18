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
