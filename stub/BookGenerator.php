<?php

declare(strict_types=1);

class BookGenerator
{
    private string $stubPath;
    private string $outputPath;
    private array $bookData;
    private string $xmlPath;

    public function __construct()
    {
        $this->stubPath = __DIR__ . '/BookStub.php';
        $this->outputPath = dirname(__DIR__) . '/src/Book';
        $this->bookData = require __DIR__ . '/BookData.php';
        $this->xmlPath = dirname(__DIR__) . '/books-xml';
    }

    public function generate(): void
    {
        $stub = file_get_contents($this->stubPath);
        if ($stub === false) {
            throw new \RuntimeException('Could not read stub file');
        }

        $successCount = 0;
        $skippedCount = 0;

        foreach ($this->bookData as $book) {
            $xmlFile = $this->xmlPath . '/' . $book['xml_file'];
            if (!file_exists($xmlFile)) {
                echo "Skipping {$book['name']} - XML file not found: {$book['xml_file']}\n";
                $skippedCount++;
                continue;
            }

            try {
                $content = $this->replacePlaceholders($stub, $book);
                $filename = $this->outputPath . '/' . $book['class'] . '.php';
                file_put_contents($filename, $content);
                echo "Generated: {$book['name']}\n";
                $successCount++;
            } catch (\Exception $e) {
                echo "Error generating {$book['name']}: " . $e->getMessage() . "\n";
                $skippedCount++;
            }
        }

        echo "\nGeneration complete! Generated: $successCount, Skipped: $skippedCount\n";
    }

    private function normalizeText(string $text): string
    {
        // Preserve smallcaps spans and otquote tags by temporarily replacing them with placeholders
        $preservedTags = [];
        
        // Preserve smallcaps spans
        $text = preg_replace_callback('/<span class="smallcaps"[^>]*>(.*?)<\/span>/is', function($matches) use (&$preservedTags) {
            $placeholder = "SMALLCAPS_PLACEHOLDER_" . count($preservedTags);
            $preservedTags[$placeholder] = '<span class="smallcaps">' . trim($matches[1]) . '</span>';
            return $placeholder;
        }, $text);
        
        // Preserve otquote tags (Old Testament quotations)
        $text = preg_replace_callback('/<otquote[^>]*>(.*?)<\/otquote>/is', function($matches) use (&$preservedTags) {
            $placeholder = "OTQUOTE_PLACEHOLDER_" . count($preservedTags);
            $preservedTags[$placeholder] = '<otquote>' . trim($matches[1]) . '</otquote>';
            return $placeholder;
        }, $text);
        
        // Remove all remaining HTML tags
        $text = preg_replace('/<[^>]*>/', '', $text);
        
        // Restore preserved tags
        foreach ($preservedTags as $placeholder => $tag) {
            $text = str_replace($placeholder, $tag, $text);
        }
        
        // Decode HTML entities to proper characters
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Replace smart quotes with standard quotes (in case any remain after entity decoding)
        $text = str_replace(["\xE2\x80\x9C", "\xE2\x80\x9D"], '"', $text); // double quotes
        $text = str_replace(["\xE2\x80\x98", "\xE2\x80\x99"], "'", $text); // single quotes
        // Replace weird Unicode whitespace with a normal space
        $text = preg_replace('/[\x{202F}\x{00A0}\x{2000}-\x{200B}\x{205F}\x{3000}]/u', ' ', $text);
        // Clean up whitespace
        $text = trim(preg_replace('/\s+/', ' ', $text));
        return $this->renderTableBreaks($text);
    }

    private string $pendingPrefix = '';

    private function isInsideVerse(\DOMNode $node): bool
    {
        return $this->closestVerse($node) !== null;
    }

    private function closestVerse(\DOMNode $node): ?\DOMNode
    {
        for ($parent = $node->parentNode; $parent !== null; $parent = $parent->parentNode) {
            if ($parent->nodeName === 'verse') {
                return $parent;
            }
        }
        return null;
    }

    private function ownVerseRef(\DOMElement $verse): ?\DOMElement
    {
        foreach ($verse->getElementsByTagName('sup') as $sup) {
            if (str_contains($sup->getAttribute('class'), 'verse-ref') && $this->closestVerse($sup)?->isSameNode($verse)) {
                return $sup;
            }
        }
        return null;
    }

    private function hasOwnVerseRef(\DOMElement $verse): bool
    {
        return $this->ownVerseRef($verse) !== null;
    }

    /**
     * The reader displays the verse's own <sup class="verse-ref"> number. A few elements carry a stale
     * display-number (1 Chr 29:22 is labelled 10) or other attribute names, so that number wins.
     */
    private function verseNumber(\DOMElement $verse): int
    {
        $verseRef = $this->ownVerseRef($verse);
        if ($verseRef !== null) {
            return (int)trim($verseRef->textContent);
        }
        foreach (['display-number', 'display'] as $attribute) {
            if ($verse->hasAttribute($attribute)) {
                return (int)$verse->getAttribute($attribute);
            }
        }
        $reference = $verse->getAttribute('reference') ?: $verse->getAttribute('id');
        return (int)substr((string)strrchr($reference, '.'), 1);
    }

    /**
     * @param array<int, string> $verses
     * @param array<int, int> $verseToSection
     */
    private function startVerse(int $number, ?int &$currentVerse, array &$verses, array &$verseToSection, int $sectionIndex): void
    {
        $currentVerse = $number;
        if (isset($verses[$number])) {
            $verses[$number] .= ' ';
        } else {
            $verses[$number] = '';
            $verseToSection[$number] = $sectionIndex;
        }
    }

    // Placeholders survive whitespace normalisation. Table rows become "\n" to match read.csbible.com,
    // which shows each row on its own line with a plain space between cells.
    private const ROW_BREAK = "\x01";
    private const CELL_BREAK = "\x02";

    private function renderTableBreaks(string $text): string
    {
        $text = preg_replace('/ *([\x01\x02]) */', '$1', $text);
        // A row whose first cell is empty continues the line before it (1 Chr 25:9).
        $text = str_replace("\x01\x02\x02", "\x02", $text);
        $text = preg_replace('/\x01[\x01\x02]*/', "\x01", $text);
        $text = preg_replace('/\x02+/', "\x02", $text);
        $text = trim($text, "\x01\x02 ");
        return strtr($text, [self::ROW_BREAK => "\n", self::CELL_BREAK => ' ']);
    }

    private const SKIPPED_ELEMENTS = ['sup', 'psalm', 'speaker', 'supertitle', 'note', 'notereference', 'hr'];

    private const BLOCK_ELEMENTS = [
        'p', 'poem', 'poemright', 'item', 'cell', 'row', 'list', 'listtable', 'listblockindent',
        'listtenwords', 'blockindent', 'poetryblock', 'dynprose', 'otdynprose',
    ];

    /**
     * <verse> elements are markers, not containers: a verse can be split across several
     * <verse> fragments, and some of its text (table cells, list items, closing punctuation)
     * sits outside any <verse>. Text therefore belongs to the most recent marker in document order.
     *
     * @param array<int, string> $verses
     * @param array<int, int> $verseToSection
     */
    private function collectVerseText(\DOMNode $node, ?int &$currentVerse, array &$verses, array &$verseToSection, int $sectionIndex): void
    {
        if ($node instanceof \DOMText) {
            $text = htmlspecialchars($node->data, ENT_NOQUOTES);
            if (!$this->isInsideVerse($node)) {
                // An opening bracket/quote before a marker (e.g. "[" before Mark 16:9) opens the next verse.
                if (preg_match('/^\s*[\[“‘(]+\s*$/u', $node->data)) {
                    $this->pendingPrefix .= trim($text);
                    return;
                }
                if ($currentVerse !== null && preg_match('/^\s*[?!.,;:)\]”’]/u', $node->data)) {
                    $verses[$currentVerse] = rtrim($verses[$currentVerse]);
                    $text = ltrim($text);
                }
            }
            if ($currentVerse !== null && $this->pendingPrefix !== '') {
                if (trim($text) === '') {
                    return;
                }
                $text = $this->pendingPrefix . ltrim($text);
                $this->pendingPrefix = '';
            }
            if ($currentVerse !== null) {
                $verses[$currentVerse] .= $text;
            }
            return;
        }
        if (!$node instanceof \DOMElement) {
            return;
        }

        $name = $node->nodeName;
        // A verse number can start mid-element (Gen 9:16 sits inside the 9:15 <verse>).
        if ($name === 'sup' && str_contains($node->getAttribute('class'), 'verse-ref')) {
            $number = (int)trim($node->textContent);
            if ($number >= 1 && $number !== $currentVerse) {
                $this->startVerse($number, $currentVerse, $verses, $verseToSection, $sectionIndex);
            }
            return;
        }
        if (in_array($name, self::SKIPPED_ELEMENTS, true)
            || str_starts_with($name, 'head')
            // Editorial notes such as "[The earliest mss do not include 7:53–8:11.]"
            || ($name === 'p' && $node->getAttribute('type') === 'center')
        ) {
            return;
        }

        if ($name === 'verse' && $this->verseNumber($node) >= 1) {
            $number = $this->verseNumber($node);
            // Verses never run backwards; a lower-labelled fragment without its own number continues the
            // current verse (e.g. Num 12:8's last sentence is labelled 7).
            if ($currentVerse !== null && $number < $currentVerse && !$this->hasOwnVerseRef($node)) {
                $number = $currentVerse;
            }
            $this->startVerse($number, $currentVerse, $verses, $verseToSection, $sectionIndex);
        }

        [$open, $close] = match (true) {
            $name === 'span' && $node->getAttribute('class') === 'smallcaps' => ['<span class="smallcaps">', '</span>'],
            $name === 'otquote' => ['<otquote>', '</otquote>'],
            $name === 'listtable' => [self::ROW_BREAK, self::ROW_BREAK],
            $name === 'row' => [self::ROW_BREAK, ''],
            $name === 'cell' => [self::CELL_BREAK, ''],
            in_array($name, self::BLOCK_ELEMENTS, true) => [' ', ' '],
            default => ['', ''],
        };

        if ($currentVerse !== null) {
            $verses[$currentVerse] .= $open;
        }
        foreach ($node->childNodes as $child) {
            $this->collectVerseText($child, $currentVerse, $verses, $verseToSection, $sectionIndex);
        }
        if ($currentVerse !== null) {
            $verses[$currentVerse] .= $close;
        }
    }

    private function replacePlaceholders(string $stub, array $book): string
    {
        $xmlFile = $this->xmlPath . '/' . $book['xml_file'];

        $xml = simplexml_load_file($xmlFile);
        if ($xml === false) {
            throw new \RuntimeException("Could not parse XML file: $xmlFile");
        }

        // Extract global sections (for the whole book)
        $sections = [];
        $sectionIndex = 1;
        foreach ($xml->xpath('//head1') as $section) {
            $sections[$sectionIndex++] = $this->normalizeText(dom_import_simplexml($section)->textContent);
        }

        // Build chapters array
        $chapters = [];
        foreach ($xml->chapter as $chapter) {
            $chapterNumber = (int)$chapter['display'];
            if ($chapterNumber < 1) {
                continue; // skip chapter 0 or invalid
            }
            $chapterSections = [];
            $chapterVerses = [];
            $chapterVerseToSection = [];
            $sectionIdx = 1;
            $currentVerse = null;
            $this->pendingPrefix = '';
            foreach (dom_import_simplexml($chapter)->childNodes as $node) {
                if ($node->nodeName === 'head1') {
                    $chapterSections[(string)$sectionIdx] = $this->normalizeText($node->textContent);
                    $sectionIdx++;
                } else {
                    $this->collectVerseText($node, $currentVerse, $chapterVerses, $chapterVerseToSection, $sectionIdx - 1);
                }
            }
            $chapterVerses = array_map(fn (string $text) => $this->normalizeText($text), $chapterVerses);
            ksort($chapterVerses);
            ksort($chapterVerseToSection);
            // Only add chapters with number >= 1
            if ($chapterNumber >= 1) {
                $chapters[$chapterNumber] = [
                    'sections' => $chapterSections,
                    'verses' => $chapterVerses,
                    'versesToSections' => $chapterVerseToSection,
                ];
            }
        }
        ksort($chapters); // ensure chapters are sequential and start at 1

        $replacements = [
            '{{CLASS_NAME}}' => $book['class'],
            '{{BOOK_NAME}}' => $book['name'],
            '{{ABBREVIATION}}' => $book['abbreviation'],
            '{{POSITION}}' => (string) $book['position'],
            '{{TESTAMENT}}' => $book['testament']->name,
            '{{SECTIONS}}' => $this->arrayToPhpCode($sections, false),
            '{{CHAPTERS}}' => $this->arrayToPhpCodeNested($chapters, true),
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $stub
        );
    }

    private function escapeString(string $value): string
    {
        // Replace all weird Unicode spaces with a normal space
        $value = preg_replace('/[\\x{202F}\\x{00A0}\\x{2000}-\\x{200B}\\x{205F}\\x{3000}]/u', ' ', $value);

        $value = str_replace('​—', '-', $value);
        if (str_contains($value, "\n")) {
            return '"' . addcslashes($value, "\\\"\$\n") . '"';
        }
        return "'" . str_replace("'", "\\'", $value) . "'";
    }

    private function arrayToPhpCode(array $array, bool $quoteKeys = false, int $indent = 2): string
    {
        $indentStr = str_repeat('    ', $indent);
        $code = "[\n";
        foreach ($array as $key => $value) {
            // Always quote keys for 'sections', 'verses', 'versesToSections' at the chapter level
            if (in_array($key, ['sections', 'verses', 'versesToSections'], true)) {
                $quotedKey = "'$key'";
            } else {
                $quotedKey = ($quoteKeys && !is_numeric($key)) ? "'$key'" : $key;
            }
            if (is_array($value)) {
                // For sections, verses, versesToSections, pass quoteKeys=false so keys are integers
                $value = $this->arrayToPhpCode($value, false, $indent + 1);
            } else {
                $value = is_string($value) ? $this->escapeString($value) : $value;
            }
            $code .= $indentStr . "$quotedKey => $value,\n";
        }
        $code .= str_repeat('    ', $indent - 1) . "]";
        return $code;
    }

    private function arrayToPhpCodeNested(array $array, bool $topLevelIntKeys = false): string
    {
        // Only quote keys for inner arrays if they are not numeric
        return $this->arrayToPhpCode($array, false, 3);
    }
} 