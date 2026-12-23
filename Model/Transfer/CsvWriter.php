<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\Transfer;

/**
 * Turns rows into CSV text that Excel opens as UTF-8.
 */
class CsvWriter
{
    /**
     * Columns of the exchange file, in order.
     *
     * One row per entry and store view: the entry's own fields (product,
     * categories, position, published) repeat on each of its rows.
     */
    public const COLUMNS = [
        'entry_id', 'store_id', 'question', 'answer', 'product_id', 'category_ids', 'position', 'is_active',
    ];

    /**
     * Separator inside a list cell.
     */
    public const LIST_SEPARATOR = '|';

    /**
     * Build the CSV text for the given rows, header first.
     *
     * @param array $rows Each row is a list of cell values in COLUMNS order
     * @return string
     */
    public function format(array $rows): string
    {
        // The header is not quoted: a quoted first cell after the byte order mark is read with its quotes.
        $lines = [implode(',', self::COLUMNS)];
        foreach ($rows as $row) {
            $lines[] = $this->line(array_values($row));
        }

        // The byte order mark makes Excel read the file as UTF-8.
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    /**
     * One CSV line, every cell quoted.
     *
     * @param array $cells
     * @return string
     */
    private function line(array $cells): string
    {
        return implode(',', array_map(
            fn ($cell): string => '"' . str_replace('"', '""', $this->neutralise((string) $cell)) . '"',
            $cells
        ));
    }

    /**
     * Prefix an apostrophe to text a spreadsheet would run as a formula (CSV injection guard).
     *
     * Text that already starts with an apostrophe and a formula character gets one more, so it restores exactly.
     *
     * @param string $text
     * @return string
     */
    public function neutralise(string $text): string
    {
        $start = ($text !== '' && $text[0] === "'") ? substr($text, 1, 1) : substr($text, 0, 1);

        return ($start !== '' && strpbrk($start, "=+-@\t\r") !== false) ? "'" . $text : $text;
    }

    /**
     * Remove the apostrophe that neutralise() added, so an export imports back unchanged.
     *
     * @param string $text
     * @return string
     */
    public function restore(string $text): string
    {
        if (strlen($text) < 2 || $text[0] !== "'") {
            return $text;
        }
        $rest = substr($text, 1);
        $start = $rest[0] === "'" ? substr($rest, 1, 1) : $rest[0];

        return ($start !== '' && strpbrk($start, "=+-@\t\r") !== false) ? $rest : $text;
    }
}
