<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB\Book;

use BKuhl\BibleCSB\Book;
use BKuhl\BibleCSB\Testament;

class {{CLASS_NAME}} extends Book
{
    public const ABBREVIATION = '{{ABBREVIATION}}';
    public const ID = {{POSITION}};

    public function testament(): Testament
    {
        return Testament::{{TESTAMENT}};
    }

    public function name(): string
    {
        return '{{BOOK_NAME}}';
    }

    public function position(): int
    {
        return self::ID;
    }

    public function abbreviation(): string
    {
        return self::ABBREVIATION;
    }

    /**
     * @return array<int, array{sections: array<int, string>, verses: array<int, string>, versesToSections: array<int, int>}>
     */
    protected function getChapterData(): array
    {
        return {{CHAPTERS}};
    }
} 