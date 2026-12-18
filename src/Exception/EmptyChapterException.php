<?php

declare(strict_types=1);

namespace BKuhl\BibleCSB\Exception;

use BKuhl\BibleCSB\BookInterface;

class EmptyChapterException extends \RuntimeException
{
    public function __construct(int $chapterNumber, BookInterface $book)
    {
        parent::__construct(sprintf('%s %d has no verses', $book->name(), $chapterNumber));
    }
}
